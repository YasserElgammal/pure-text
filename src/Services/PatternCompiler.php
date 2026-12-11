<?php

namespace YasserElgammal\PureText\Services;

use YasserElgammal\PureText\Contracts\NormalizerInterface;
use YasserElgammal\PureText\Contracts\PatternCompilerInterface;

class PatternCompiler implements PatternCompilerInterface
{
    public function __construct(private NormalizerInterface $normalizer) {}

    public function compile(array $words, bool $arabic, bool $leetspeak, int $separators, int $repetitions, int $chunkSize): array
    {
        usort($words, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $separator = '[\W_\x{0640}\p{M}]{0,'.$separators.'}';
        $alternatives = [];
        foreach ($words as $word) {
            $characters = preg_split('//u', $arabic ? $this->normalizer->normalize($word) : $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($characters === []) {
                continue;
            }
            $pieces = array_map(fn (string $character): string => '(?:'.$this->normalizer->characterPattern($character, $arabic, $leetspeak, $separators).'){1,'.$repetitions.'}', $characters);
            $alternatives[] = '(?<![^\P{L}\x{0640}])\x{0640}{0,'.$separators.'}'.implode($separator, $pieces).'\x{0640}{0,'.$separators.'}(?![^\P{L}\x{0640}])';
        }

        return $this->chunkPatterns($alternatives, $chunkSize);
    }

    public function compileWhitelist(array $words, int $chunkSize): array
    {
        usort($words, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $alternatives = array_map(static fn (string $word): string => '(?<![^\P{L}\x{0640}])'.preg_quote($word, '/').'(?![^\P{L}\x{0640}])', $words);

        return $this->chunkPatterns($alternatives, $chunkSize);
    }

    /** @param array<int, string> $alternatives
     * @return array<int, string>
     */
    private function chunkPatterns(array $alternatives, int $chunkSize): array
    {
        $patterns = [];
        $chunk = [];
        $bytes = 0;
        foreach ($alternatives as $alternative) {
            $length = strlen($alternative) + 1;
            if ($chunk !== [] && (count($chunk) >= $chunkSize || $bytes + $length > 3000)) {
                $patterns[] = '/'.implode('|', $chunk).'/iu';
                $chunk = [];
                $bytes = 0;
            }
            $chunk[] = $alternative;
            $bytes += $length;
        }
        if ($chunk !== []) {
            $patterns[] = '/'.implode('|', $chunk).'/iu';
        }

        return $patterns;
    }
}
