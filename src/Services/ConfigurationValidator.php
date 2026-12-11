<?php

namespace YasserElgammal\PureText\Services;

use Illuminate\Support\Facades\Config;
use YasserElgammal\PureText\Contracts\WordProviderInterface;

class ConfigurationValidator
{
    public function __construct(private WordProviderInterface $words) {}

    public function validate(): void
    {
        foreach (['normalize_arabic', 'detect_leetspeak', 'fail_closed'] as $key) {
            if (! is_bool(Config::get('badwords.'.$key))) {
                throw new \InvalidArgumentException("PureText: badwords.{$key} must be a boolean.");
            }
        }
        foreach (['max_separators' => [0, 32], 'max_repeated_characters' => [1, 32], 'pattern_chunk_size' => [1, 1000], 'max_word_length' => [1, 1000], 'max_words' => [1, 100000], 'max_text_bytes' => [1, 16777216], 'pattern_cache_entries' => [0, 256]] as $key => [$min, $max]) {
            $value = Config::get('badwords.'.$key);
            if (! is_int($value) || $value < $min || $value > $max) {
                throw new \InvalidArgumentException("PureText: badwords.{$key} must be an integer between {$min} and {$max}.");
            }
        }
        $privacy = Config::get('badwords.privacy');
        if (! is_array($privacy) || ! is_bool($privacy['include_original_in_events'] ?? null) || ! is_bool($privacy['log_matches'] ?? null)) {
            throw new \InvalidArgumentException('PureText: badwords.privacy requires boolean include_original_in_events and log_matches.');
        }
        $strategy = Config::get('badwords.strategy');
        if (! in_array($strategy, ['fixed', 'character', 'length_match'], true)) {
            throw new \InvalidArgumentException('PureText: badwords.strategy must be fixed, character, or length_match.');
        }
        foreach (['replacement', 'character'] as $key) {
            $value = Config::get('badwords.'.$key);
            if (! is_string($value) || $value === '') {
                throw new \InvalidArgumentException("PureText: badwords.{$key} must be a non-empty string.");
            }
        }
        foreach (['words', 'whitelist'] as $key) {
            $entries = Config::get('badwords.'.$key);
            if (! is_array($entries)) {
                throw new \InvalidArgumentException("PureText: badwords.{$key} must be an array of strings.");
            }
            foreach ($entries as $entry) {
                if (! is_string($entry) || trim($entry) === '' || preg_match('//u', $entry) !== 1) {
                    throw new \InvalidArgumentException("PureText: badwords.{$key} must contain non-empty UTF-8 strings only.");
                }
            }
        }
        $this->words->words();
        $this->words->whitelist();
    }
}
