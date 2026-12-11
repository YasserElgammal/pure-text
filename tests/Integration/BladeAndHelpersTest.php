<?php

namespace YasserElgammal\PureText\Tests\Integration;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Tests\TestCase;

class BladeAndHelpersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('badwords.words', ['bad']);
        Config::set('badwords.replacement', '<blocked>');
        app(TextFilterInterface::class)->resetPattern();
    }

    public function test_blade_directive_filters_and_escapes_its_output(): void
    {
        $rendered = Blade::render('@pureText($text)', ['text' => 'A bad value']);

        $this->assertSame('A &lt;blocked&gt; value', $rendered);
    }

    public function test_global_helpers_resolve_the_registered_filter(): void
    {
        $this->assertSame('A <blocked> value', pure_text('A bad value'));
        $this->assertTrue(has_bad_words('A bad value'));
        $this->assertFalse(has_bad_words('A clean value'));
    }
}
