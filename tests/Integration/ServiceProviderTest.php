<?php

namespace YasserElgammal\PureText\Tests\Integration;

use Illuminate\Support\ServiceProvider;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Middleware\PureTextMiddleware;
use YasserElgammal\PureText\PureTextServiceProvider;
use YasserElgammal\PureText\Services\PureTextFilterService;
use YasserElgammal\PureText\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_it_registers_the_contract_class_alias_and_middleware(): void
    {
        $contract = app(TextFilterInterface::class);

        $this->assertInstanceOf(PureTextFilterService::class, $contract);
        $this->assertSame($contract, app(PureTextFilterService::class));
        $this->assertSame(PureTextMiddleware::class, app('router')->getMiddleware()['pure-text']);
    }

    public function test_it_exposes_the_publishable_configuration_file(): void
    {
        $paths = ServiceProvider::pathsToPublish(PureTextServiceProvider::class, 'pure-text-config');

        $this->assertCount(1, $paths);
        $this->assertSame('badwords.php', basename((string) array_key_first($paths)));
        $this->assertSame('badwords.php', basename((string) reset($paths)));
    }
}
