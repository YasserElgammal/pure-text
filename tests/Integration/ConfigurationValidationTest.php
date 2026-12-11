<?php

namespace YasserElgammal\PureText\Tests\Integration;

use Illuminate\Support\Facades\Config;
use YasserElgammal\PureText\Services\ConfigurationValidator;
use YasserElgammal\PureText\Tests\TestCase;

class ConfigurationValidationTest extends TestCase
{
    private bool $invalidAtBoot = false;

    protected function defineEnvironment($app): void
    {
        if ($this->invalidAtBoot) {
            $app['config']->set('badwords.strategy', 'unknown');
        }
    }

    public function test_invalid_configuration_aborts_application_boot(): void
    {
        $this->invalidAtBoot = true;
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('badwords.strategy');
        $this->refreshApplication();
    }

    public function test_the_command_succeeds_with_default_configuration(): void
    {
        $this->artisan('pure-text:validate')->assertExitCode(0);
    }

    public function test_an_unknown_strategy_fails_with_a_clear_error(): void
    {
        Config::set('badwords.strategy', 'unknown');
        $this->artisan('pure-text:validate')->expectsOutputToContain('badwords.strategy')->assertExitCode(1);
    }

    public function test_invalid_types_and_ranges_are_rejected(): void
    {
        Config::set('badwords.max_separators', 33);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('badwords.max_separators');
        app(ConfigurationValidator::class)->validate();
    }

    public function test_invalid_word_lists_are_rejected(): void
    {
        Config::set('badwords.words', 'bad');
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('badwords.words must be an array');
        app(ConfigurationValidator::class)->validate();
    }
}
