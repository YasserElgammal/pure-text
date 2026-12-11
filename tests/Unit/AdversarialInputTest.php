<?php

namespace YasserElgammal\PureText\Tests\Unit;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use YasserElgammal\PureText\Contracts\NormalizerInterface;
use YasserElgammal\PureText\Services\PatternCompiler;
use YasserElgammal\PureText\Services\PureTextFilterService;
use YasserElgammal\PureText\Services\TextNormalizer;
use YasserElgammal\PureText\Services\WhitelistProtector;
use YasserElgammal\PureText\Tests\TestCase;

class AdversarialInputTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('badwords.words', ['bad']);
        Config::set('badwords.replacement', '[blocked]');
    }

    public function test_oversized_input_obeys_failure_policy(): void
    {
        Config::set('badwords.max_text_bytes', 10);
        $text = str_repeat('x', 11);
        $filter = new PureTextFilterService;
        $this->assertSame('[blocked]', $filter->filter($text));
        $this->assertTrue($filter->containsBadWords($text));
        $this->assertSame([], $filter->getBadWords($text));
        Config::set('badwords.fail_closed', false);
        $this->assertSame($text, $filter->filter($text));
        $this->assertFalse($filter->containsBadWords($text));
    }

    public function test_invalid_unicode_and_dense_combining_marks_do_not_leak_text(): void
    {
        $filter = new PureTextFilterService;
        $this->assertSame('[blocked]', $filter->filter("bad\xFF"));
        $this->assertTrue($filter->containsBadWords("bad\xFF"));
        $dense = 'b'.str_repeat("\u{0301}", 10000).'ad';
        $this->assertIsString($filter->filter($dense));
    }

    public function test_repetitions_and_separators_are_bounded(): void
    {
        $filter = new PureTextFilterService;
        $this->assertSame(str_repeat('b', 100).'ad', $filter->filter(str_repeat('b', 100).'ad'));
        $this->assertSame('b'.str_repeat('-', 100).'ad', $filter->filter('b'.str_repeat('-', 100).'ad'));
    }

    public function test_cache_fingerprint_changes_with_word_list(): void
    {
        $first = new PureTextFilterService;
        $this->assertSame('[blocked]', $first->filter('bad'));
        Config::set('badwords.words', ['ugly']);
        $second = new PureTextFilterService;
        $this->assertSame('bad', $second->filter('bad'));
        $this->assertSame('[blocked]', $second->filter('ugly'));
    }

    public function test_large_word_list_compiles_without_exceeding_pcre_pattern_limit(): void
    {
        Config::set('badwords.words', array_map(static fn (int $i): string => 'term'.$i, range(1, 1000)));
        $filter = new PureTextFilterService;
        $this->assertTrue($filter->containsBadWords('term999'));
        $this->assertSame('[blocked]', $filter->filter('term999'));
    }

    public function test_candidate_guards_preserve_evasion_and_unanchored_words(): void
    {
        Config::set('badwords.words', ['bad', 'ass', 'term999']);
        Config::set('badwords.pattern_chunk_size', 1);
        $filter = new PureTextFilterService;

        $this->assertFalse($filter->containsBadWords('clean text'));
        $this->assertTrue($filter->containsBadWords('This is b4d'));
        $this->assertSame('[blocked] and [blocked]', $filter->filter('b-a-d and @ss'));
        $this->assertSame(['term999'], $filter->getBadWords('term999'));
    }

    public function test_candidate_guard_does_not_hide_invalid_unicode_errors(): void
    {
        Config::set('badwords.words', ['mud']);
        $filter = new PureTextFilterService;

        $this->assertSame('[blocked]', $filter->filter("clean\xFF"));
        $this->assertTrue($filter->containsBadWords("clean\xFF"));
    }

    public function test_custom_normalizer_is_not_restricted_by_builtin_candidate_guards(): void
    {
        Config::set('badwords.words', ['mud']);
        app()->bind(NormalizerInterface::class, static fn (): TextNormalizer => new class extends TextNormalizer
        {
            public function characterPattern(string $character, bool $arabic, bool $leetspeak, int $maxSeparators): string
            {
                return $character === 'd' ? '[dx]' : parent::characterPattern($character, $arabic, $leetspeak, $maxSeparators);
            }
        });

        $this->assertSame('[blocked]', (new PureTextFilterService)->filter('mux'));
    }

    public function test_arabic_candidate_guard_keeps_tatweel_and_diacritic_matches(): void
    {
        Config::set('badwords.words', ['سيء']);
        $compiled = (new PatternCompiler(new TextNormalizer))->compileWithCandidates(['سيء'], true, true, 8, 8, 1);

        $this->assertNotNull($compiled['guards'][$compiled['patterns'][0]]);
        $this->assertSame('[blocked]', (new PureTextFilterService)->filter('سـِيء'));
    }

    public function test_candidate_guards_follow_patterns_reordered_by_subclass(): void
    {
        Config::set('badwords.words', ['mud', 'pin']);
        Config::set('badwords.pattern_chunk_size', 1);
        $filter = new class extends PureTextFilterService
        {
            protected function buildPatterns(): array
            {
                return array_reverse(parent::buildPatterns());
            }
        };

        $this->assertTrue($filter->containsBadWords('mud'));
        $this->assertSame('[blocked]', $filter->filter('mud'));
        $this->assertSame(['mud'], $filter->getBadWords('mud'));
    }

    public function test_deterministic_fuzz_inputs_never_change_clean_text_or_throw(): void
    {
        $filter = new PureTextFilterService;
        for ($i = 0; $i < 80; $i++) {
            $text = str_repeat(['a-', "\u{0301}", 'ـ', '9_'][$i % 4], $i + 1).'clean';
            $this->assertSame($text, $filter->filter($text));
        }
    }

    public function test_replacement_and_placeholder_like_input_are_preserved(): void
    {
        Config::set('badwords.words', ['bad', 'ugly']);
        Config::set('badwords.replacement', 'ugly');
        Config::set('badwords.pattern_chunk_size', 1);
        Config::set('badwords.whitelist', ['good']);
        $text = WhitelistPlaceholderFixture::legacy().' good bad';
        $this->assertSame(WhitelistPlaceholderFixture::legacy().' good ugly', (new PureTextFilterService)->filter($text));
    }

    public function test_generated_placeholders_cannot_match_bad_word_patterns(): void
    {
        $pattern = (new PatternCompiler(new TextNormalizer))->compile(['bad'], true, true, 8, 8, 250)[0];

        foreach ([
            [0xF0000, "\u{E000}", "\u{E001}"],
            [0x100000, "\u{E002}", "\u{E003}"],
        ] as [$base, $left, $right]) {
            for ($counter = 0; $counter < 32; $counter++) {
                $placeholder = WhitelistProtector::placeholder($counter, $base, $left, $right);

                $this->assertSame(1, preg_match('/\A\p{Co}+\z/u', $placeholder));
                $this->assertSame(0, preg_match($pattern, $placeholder));
            }
        }
    }

    public function test_match_logging_requires_explicit_opt_in(): void
    {
        Log::spy();
        $filter = new PureTextFilterService;
        $filter->filter('bad');
        Log::shouldNotHaveReceived('info');

        Config::set('badwords.privacy.log_matches', true);
        $filter->filter('bad');
        Log::shouldHaveReceived('info')->once();
    }
}

class WhitelistPlaceholderFixture
{
    public static function legacy(): string
    {
        return str_repeat("\u{E000}", 33)."\u{F0000}".str_repeat("\u{E001}", 33);
    }
}
