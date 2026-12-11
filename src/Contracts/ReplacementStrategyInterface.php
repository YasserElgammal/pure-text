<?php

namespace YasserElgammal\PureText\Contracts;

interface ReplacementStrategyInterface
{
    public function replace(string $match): string;
}
