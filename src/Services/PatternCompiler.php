<?php

namespace YasserElgammal\PureText\Services;

use YasserElgammal\PureText\Contracts\NormalizerInterface;
use YasserElgammal\PureText\Contracts\PatternCompilerInterface;

class PatternCompiler implements PatternCompilerInterface
{
    public function __construct(private NormalizerInterface $normalizer) {}

    public function usesBuiltInNormalizer(): bool
    {
        return get_class($this->normalizer) === TextNormalizer::class;
    }

    public function compile(array $words, bool $arabic, bool $leetspeak, int $separators, int $repetitions, int $chunkSize): array
    {
        return $this->compileWithCandidates($words, $arabic, $leetspeak, $separators, $repetitions, $chunkSize)['patterns'];
    }

    /**
     * @param  array<int, string>  $words
     * @return array{patterns: array<int, string>, guards: array<string, string|null>}
     */
    public function compileWithCandidates(array $words, bool $arabic, bool $leetspeak, int $separators, int $repetitions, int $chunkSize): array
    {
        usort($words, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $separator = '[\W_\x{0640}\p{M}]{0,'.$separators.'}';
        $alternatives = [];
        $anchors = [];
        $builtInNormalizer = $this->usesBuiltInNormalizer();
        foreach ($words as $word) {
            $characters = preg_split('//u', $arabic ? $this->normalizer->normalize($word) : $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($characters === []) {
                continue;
            }
            $pieces = array_map(fn (string $character): string => '(?:'.$this->normalizer->characterPattern($character, $arabic, $leetspeak, $separators).'){1,'.$repetitions.'}', $characters);
            $alternatives[] = '(?<![^\P{L}\x{0640}])\x{0640}{0,'.$separators.'}'.implode($separator, $pieces).'\x{0640}{0,'.$separators.'}(?![^\P{L}\x{0640}])';
            $anchors[] = $builtInNormalizer
                ? $this->mandatoryCharacter($characters, $arabic, $leetspeak)
                : null;
        }

        return $this->chunkIndexedPatterns($alternatives, $anchors, $chunkSize);
    }

    /** @param array<int, string> $characters */
    private function mandatoryCharacter(array $characters, bool $arabic, bool $leetspeak): ?string
    {
        $plain = $leetspeak ? 'dfhjkmnpqruvwxy' : 'abcdefghijklmnopqrstuvwxyz';
        foreach ($characters as $character) {
            if (strlen($character) === 1 && str_contains('0123456789', $character)) {
                return $character;
            }
        }
        foreach ($characters as $character) {
            $lower = strtolower($character);
            if (strlen($lower) === 1 && str_contains($plain, $lower)) {
                return $lower;
            }
        }
        foreach ($characters as $character) {
            if (preg_match('/\p{Arabic}/u', $character) === 1
                && (! $arabic || ! in_array($character, ['ا', 'ه', 'ي', 'و'], true))) {
                return $character;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $alternatives
     * @param  array<int, string|null>  $anchors
     * @return array{patterns: array<int, string>, guards: array<string, string|null>}
     */
    private function chunkIndexedPatterns(array $alternatives, array $anchors, int $chunkSize): array
    {
        $patterns = [];
        $guards = [];
        $chunk = [];
        $chunkAnchors = [];
        $bytes = 0;
        foreach ($alternatives as $index => $alternative) {
            $length = strlen($alternative) + 1;
            if ($chunk !== [] && (count($chunk) >= $chunkSize || $bytes + $length > 3000)) {
                $pattern = '/'.implode('|', $chunk).'/iu';
                $patterns[] = $pattern;
                $guards[$pattern] = $this->guard($chunkAnchors);
                $chunk = [];
                $chunkAnchors = [];
                $bytes = 0;
            }
            $chunk[] = $alternative;
            $chunkAnchors[] = $anchors[$index];
            $bytes += $length;
        }
        if ($chunk !== []) {
            $pattern = '/'.implode('|', $chunk).'/iu';
            $patterns[] = $pattern;
            $guards[$pattern] = $this->guard($chunkAnchors);
        }

        return ['patterns' => $patterns, 'guards' => $guards];
    }

    /** @param array<int, string|null> $anchors */
    private function guard(array $anchors): ?string
    {
        if (in_array(null, $anchors, true)) {
            return null;
        }

        return '/['.implode('', array_map(static fn (string $anchor): string => preg_quote($anchor, '/'), array_unique($anchors))).']/iu';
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
