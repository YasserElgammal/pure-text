<?php

namespace YasserElgammal\PureText\Services;

class WhitelistProtector
{
    /** @param array<int, string> $patterns
     * @param  array<string, string>  $placeholders
     */
    public function protect(string $text, array $patterns, array &$placeholders): ?string
    {
        $counter = 0;
        foreach ($patterns as $pattern) {
            $text = preg_replace_callback($pattern, static function (array $matches) use (&$placeholders, &$counter): string {
                $placeholder = self::placeholder($counter++, 0xF0000, "\u{E000}", "\u{E001}");
                $placeholders[$placeholder] = $matches[0];

                return $placeholder;
            }, $text);
            if ($text === null) {
                return null;
            }
        }

        return $text;
    }

    /** @param array<string, string> $placeholders */
    public function restore(string $text, array $placeholders): string
    {
        return strtr($text, $placeholders);
    }

    public static function placeholder(int $counter, int $base, string $left, string $right): string
    {
        return str_repeat($left, 33).mb_chr($base + ($counter % 0xFFFD), 'UTF-8').bin2hex(random_bytes(8)).str_repeat($right, 33);
    }
}
