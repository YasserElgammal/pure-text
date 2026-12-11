<?php

namespace YasserElgammal\PureText\Services;

use Illuminate\Support\Facades\Config;
use YasserElgammal\PureText\Contracts\ReplacementStrategyInterface;

class ReplacementResolver implements ReplacementStrategyInterface
{
    public function replace(string $match): string
    {
        $replacement = Config::get('badwords.replacement', '***');
        $character = Config::get('badwords.character', '*');
        $strategy = Config::get('badwords.strategy', 'fixed');

        return match ($strategy) {
            'character' => str_repeat(is_string($character) ? $character : '*', mb_strlen($match)),
            'length_match' => str_repeat(mb_substr(is_string($replacement) ? $replacement : '***', 0, 1) ?: '*', mb_strlen($match)),
            default => is_string($replacement) ? $replacement : '***',
        };
    }
}
