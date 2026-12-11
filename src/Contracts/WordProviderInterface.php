<?php

namespace YasserElgammal\PureText\Contracts;

interface WordProviderInterface
{
    /** @return array<int, string> */
    public function words(): array;

    /** @param array<int, string> $additional
     * @return array<int, string>
     */
    public function whitelist(array $additional = []): array;
}
