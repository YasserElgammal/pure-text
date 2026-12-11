<?php

namespace YasserElgammal\PureText\Facades;

use Illuminate\Support\Facades\Facade;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Services\PureTextFilterService;

/**
 * @method static string filter(string $text)
 * @method static bool containsBadWords(string $text)
 * @method static array<int, string> getBadWords(string $text)
 * @method static \YasserElgammal\PureText\Contracts\TextFilterInterface withWhitelist(array<int, string> $words)
 * @method static \YasserElgammal\PureText\Contracts\TextFilterInterface whitelist(array<int, string> $words)
 * @method static array<int, string> getWhitelist()
 *
 * @see PureTextFilterService
 */
class PureText extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TextFilterInterface::class;
    }
}
