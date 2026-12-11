<?php

namespace YasserElgammal\PureText\Console;

use Illuminate\Console\Command;
use YasserElgammal\PureText\Services\ConfigurationValidator;

class ValidateCommand extends Command
{
    protected $signature = 'pure-text:validate';

    protected $description = 'Validate the PureText configuration';

    public function handle(ConfigurationValidator $validator): int
    {
        try {
            $validator->validate();
        } catch (\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        $this->info('PureText configuration is valid.');

        return self::SUCCESS;
    }
}
