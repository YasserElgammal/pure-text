<?php

namespace YasserElgammal\PureText\Contracts;

interface PatternCompilerInterface
{
    /** @param array<int, string> $words
     * @return array<int, string>
     */
    public function compile(array $words, bool $arabic, bool $leetspeak, int $separators, int $repetitions, int $chunkSize): array;

    /** @param array<int, string> $words
     * @return array<int, string>
     */
    public function compileWhitelist(array $words, int $chunkSize): array;
}
