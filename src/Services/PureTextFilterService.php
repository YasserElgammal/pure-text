<?php

namespace YasserElgammal\PureText\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use YasserElgammal\PureText\Contracts\PatternCompilerInterface;
use YasserElgammal\PureText\Contracts\ReplacementStrategyInterface;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Contracts\WordProviderInterface;

class PureTextFilterService implements TextFilterInterface
{
    private function compiler(): PatternCompilerInterface
    {
        return app(PatternCompilerInterface::class);
    }

    private function wordProvider(): WordProviderInterface
    {
        return app(WordProviderInterface::class);
    }

    private function replacements(): ReplacementStrategyInterface
    {
        return app(ReplacementStrategyInterface::class);
    }

    private function protector(): WhitelistProtector
    {
        return app(WhitelistProtector::class);
    }

    private function analyzer(): MatchAnalyzer
    {
        return app(MatchAnalyzer::class);
    }

    /**
     * Cached compiled regex pattern for bad words.
     */
    /** @var array<int, string>|null */
    protected ?array $compiledPatterns = null;

    /**
     * Cached compiled regex pattern for whitelist.
     */
    /** @var array<int, string>|null */
    protected ?array $compiledWhitelistPatterns = null;

    /**
     * Custom runtime whitelist words.
     *
     * @var array<int, string>
     */
    protected array $customWhitelist = [];

    /**
     * Build the regex pattern for matching bad words.
     *
     * Supports Unicode (Arabic, etc.) using Unicode-aware boundaries,
     * optional tatweel/kashida evasion, diacritics, and leetspeak.
     *
     * @return array<int, string>
     */
    protected function buildPatterns(): array
    {
        if ($this->compiledPatterns !== null) {
            return $this->compiledPatterns;
        }

        $words = $this->wordProvider()->words();

        return $this->compiledPatterns = $this->compiler()->compile($words, (bool) Config::get('badwords.normalize_arabic', true), (bool) Config::get('badwords.detect_leetspeak', true), $this->integerConfig('max_separators', 8, 0, 32), $this->integerConfig('max_repeated_characters', 8, 1, 32), max(1, $this->integerConfig('pattern_chunk_size', 250, 1, 1000)));
    }

    /**
     * Build the regex pattern for matching whitelisted words.
     *
     * @return array<int, string>
     */
    protected function buildWhitelistPatterns(): array
    {
        if ($this->compiledWhitelistPatterns !== null) {
            return $this->compiledWhitelistPatterns;
        }

        return $this->compiledWhitelistPatterns = $this->compiler()->compileWhitelist($this->getWhitelist(), max(1, $this->integerConfig('pattern_chunk_size', 250, 1, 1000)));
    }

    /**
     * Protect whitelisted words in text by replacing them with unique placeholders.
     *
     * @param  array<string, string>  $placeholders
     */
    protected function protectWhitelisted(string $text, array &$placeholders): ?string
    {
        $result = $this->protector()->protect($text, $this->buildWhitelistPatterns(), $placeholders);
        if ($result === null) {
            $this->logRegexError('whitelist');
        }

        return $result;
    }

    /**
     * Build a Unicode private-use placeholder that filtering patterns cannot
     * consume or bridge across (padding exceeds the maximum separator limit).
     */
    protected function makePlaceholder(int $counter, int $baseCodePoint, string $leftPadding, string $rightPadding): string
    {
        return WhitelistProtector::placeholder($counter, $baseCodePoint, $leftPadding, $rightPadding);
    }

    protected function integerConfig(string $key, int $default, int $minimum, int $maximum): int
    {
        $value = filter_var(Config::get("badwords.{$key}", $default), FILTER_VALIDATE_INT);

        if ($value === false) {
            return $default;
        }

        return max($minimum, min($maximum, $value));
    }

    protected function failClosed(): bool
    {
        return (bool) Config::get('badwords.fail_closed', true);
    }

    protected function regexFailureReplacement(string $originalText): string
    {
        return $this->failClosed()
            ? $this->stringConfig('replacement', '***')
            : $originalText;
    }

    protected function stringConfig(string $key, string $default): string
    {
        $value = Config::get("badwords.{$key}", $default);

        return is_string($value) ? $value : $default;
    }

    protected function logRegexError(string $pattern): void
    {
        Log::warning('PureText: Regex error while filtering text.', [
            'error' => preg_last_error_msg(),
            'pattern_hash' => hash('sha256', $pattern),
        ]);
    }

    protected function logConfigurationError(\InvalidArgumentException $exception): void
    {
        Log::warning($exception->getMessage());
    }

    /**
     * Restore whitelisted placeholders back to their original text.
     *
     * @param  array<string, string>  $placeholders
     */
    protected function restoreWhitelisted(string $text, array $placeholders): string
    {
        return $this->protector()->restore($text, $placeholders);
    }

    /**
     * Get the replacement string based on configured strategy.
     */
    protected function getReplacement(string $match): string
    {
        return $this->replacements()->replace($match);
    }

    /**
     * Replace bad words in the given text with the configured replacement,
     * preserving any whitelisted words.
     */
    public function filter(string $text): string
    {
        $originalText = $text;
        $placeholders = [];

        try {
            $text = $this->protectWhitelisted($text, $placeholders);
            $patterns = $this->buildPatterns();
        } catch (\InvalidArgumentException $exception) {
            $this->logConfigurationError($exception);

            return $this->regexFailureReplacement($originalText);
        }

        if ($text === null) {
            return $this->regexFailureReplacement($originalText);
        }

        if (empty($patterns)) {
            return $this->restoreWhitelisted($text, $placeholders);
        }

        $replacementPlaceholders = [];
        $replacementCounter = 0;

        foreach ($patterns as $pattern) {
            $result = preg_replace_callback($pattern, function (array $matches) use (
                &$replacementPlaceholders,
                &$replacementCounter,
            ): string {
                $placeholder = $this->makePlaceholder(
                    $replacementCounter++,
                    0x100000,
                    "\u{E002}",
                    "\u{E003}",
                );
                $replacementPlaceholders[$placeholder] = $this->getReplacement($matches[0]);

                return $placeholder;
            }, $text);

            if ($result === null) {
                $this->logRegexError($pattern);

                return $this->regexFailureReplacement($originalText);
            }

            $text = $result;
        }

        $text = strtr($text, $replacementPlaceholders);

        return $this->restoreWhitelisted($text, $placeholders);
    }

    /**
     * Check if the given text contains any bad words (excluding whitelisted words).
     */
    public function containsBadWords(string $text): bool
    {
        $placeholders = [];

        try {
            $text = $this->protectWhitelisted($text, $placeholders);
            $patterns = $this->buildPatterns();
        } catch (\InvalidArgumentException $exception) {
            $this->logConfigurationError($exception);

            return $this->failClosed();
        }

        if ($text === null) {
            return $this->failClosed();
        }

        if (empty($patterns)) {
            return false;
        }

        foreach ($patterns as $pattern) {
            $result = preg_match($pattern, $text);

            if ($result === false) {
                $this->logRegexError($pattern);

                return $this->failClosed();
            }

            if ($result === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract all bad words found in the given text (excluding whitelisted words).
     *
     * @return array<int, string>
     */
    public function getBadWords(string $text): array
    {
        $placeholders = [];
        try {
            $text = $this->protectWhitelisted($text, $placeholders);
            $patterns = $this->buildPatterns();
        } catch (\InvalidArgumentException $exception) {
            $this->logConfigurationError($exception);

            return [];
        }
        if ($text === null) {
            return [];
        }
        $matches = $this->analyzer()->matches($text, $patterns);
        if ($matches === null) {
            $this->logRegexError('match');

            return [];
        }

        return $matches;
    }

    /**
     * Get the active whitelist of words (config + custom).
     *
     * @return array<int, string>
     */
    public function getWhitelist(): array
    {
        return $this->wordProvider()->whitelist($this->customWhitelist);
    }

    /**
     * Return a new filter instance with additional whitelisted words.
     *
     * @param  array<int, string>  $words
     */
    public function withWhitelist(array $words): self
    {
        $clone = clone $this;
        $clone->customWhitelist = array_values(array_merge($this->customWhitelist, $words));
        $clone->compiledWhitelistPatterns = null;

        return $clone;
    }

    /**
     * Alias for withWhitelist.
     *
     * @param  array<int, string>  $words
     */
    public function whitelist(array $words): self
    {
        return $this->withWhitelist($words);
    }

    /**
     * Reset cached patterns and custom state (useful between tests).
     */
    public function resetPattern(): void
    {
        $this->compiledPatterns = null;
        $this->compiledWhitelistPatterns = null;
        $this->customWhitelist = [];
    }
}
