<?php

namespace YasserElgammal\PureText\Services;

use Illuminate\Support\Facades\Config;
use YasserElgammal\PureText\Contracts\WordProviderInterface;

class WordProvider implements WordProviderInterface
{
    public function words(): array
    {
        return $this->sanitize(Config::get('badwords.words', []), 'words');
    }

    public function whitelist(array $additional = []): array
    {
        $configured = Config::get('badwords.whitelist', []);
        if (! is_array($configured)) {
            throw new \InvalidArgumentException('PureText: The whitelist configuration must be an array.');
        }

        return $this->sanitize(array_merge($configured, $additional), 'whitelist');
    }

    /** @return array<int, string> */
    private function sanitize(mixed $words, string $name): array
    {
        if (! is_array($words)) {
            throw new \InvalidArgumentException("PureText: The {$name} configuration must be an array.");
        }
        $length = $this->limit('max_word_length', 100, 1, 1000);
        $limit = $this->limit('max_words', 10000, 1, 100000);
        $result = [];
        $seen = [];
        foreach ($words as $word) {
            if (! is_string($word)) {
                continue;
            }
            $word = preg_replace('/^\s+|\s+$/u', '', $word) ?? trim($word);
            if ($word === '') {
                continue;
            }
            if (mb_strlen($word) > $length) {
                throw new \InvalidArgumentException("PureText: An entry in {$name} exceeds max_word_length ({$length}).");
            }
            $key = mb_strtolower($word);
            if (isset($seen[$key])) {
                continue;
            }
            if (count($result) >= $limit) {
                throw new \InvalidArgumentException("PureText: The {$name} configuration exceeds max_words ({$limit}).");
            }
            $seen[$key] = true;
            $result[] = $word;
        }

        return $result;
    }

    private function limit(string $name, int $default, int $min, int $max): int
    {
        $value = filter_var(Config::get('badwords.'.$name, $default), FILTER_VALIDATE_INT);

        return $value === false ? $default : max($min, min($max, $value));
    }
}
