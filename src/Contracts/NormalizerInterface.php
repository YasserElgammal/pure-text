<?php

namespace YasserElgammal\PureText\Contracts;

interface NormalizerInterface
{
    public function normalize(string $word): string;

    public function characterPattern(string $character, bool $arabic, bool $leetspeak, int $maxSeparators): string;
}
