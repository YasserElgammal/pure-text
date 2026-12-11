<?php

namespace YasserElgammal\PureText\Services;

use YasserElgammal\PureText\Contracts\NormalizerInterface;

class TextNormalizer implements NormalizerInterface
{
    /** @var array<string, string> */
    private array $leetspeak = [
        'a' => '[a@4]', 'b' => '[b8]', 'c' => '[c\(\<]', 'e' => '[e3]',
        'g' => '[g96]', 'i' => '[i1!|l]', 'l' => '[l1!|]', 'o' => '[o0]',
        's' => '[s5\$]', 't' => '[t7\+]', 'z' => '[z2]',
    ];

    public function normalize(string $word): string
    {
        $word = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $word) ?? $word;
        $word = preg_replace('/\x{0640}+/u', '', $word) ?? $word;
        $word = preg_replace('/[أإآٱ]/u', 'ا', $word) ?? $word;
        $word = preg_replace('/ة/u', 'ه', $word) ?? $word;
        $word = preg_replace('/[ىئ]/u', 'ي', $word) ?? $word;

        return preg_replace('/ؤ/u', 'و', $word) ?? $word;
    }

    public function characterPattern(string $character, bool $arabic, bool $leetspeak, int $maxSeparators): string
    {
        $marks = '[\p{M}]{0,'.$maxSeparators.'}';
        if ($arabic) {
            $variants = ['ا' => '[اأإآٱ]', 'ه' => '[هة]', 'ي' => '[يىئ]', 'و' => '[وؤ]'];
            if (isset($variants[$character])) {
                return '(?:'.$variants[$character].$marks.')';
            }
            if (preg_match('/\p{Arabic}/u', $character)) {
                return '(?:'.preg_quote($character, '/').$marks.')';
            }
        }
        if ($leetspeak && isset($this->leetspeak[mb_strtolower($character)])) {
            return $this->leetspeak[mb_strtolower($character)];
        }

        return preg_quote($character, '/');
    }
}
