<?php

namespace YasserElgammal\PureText;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use YasserElgammal\PureText\Console\ValidateCommand;
use YasserElgammal\PureText\Contracts\NormalizerInterface;
use YasserElgammal\PureText\Contracts\PatternCompilerInterface;
use YasserElgammal\PureText\Contracts\ReplacementStrategyInterface;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Contracts\WordProviderInterface;
use YasserElgammal\PureText\Middleware\PureTextMiddleware;
use YasserElgammal\PureText\Services\ConfigurationValidator;
use YasserElgammal\PureText\Services\PatternCompiler;
use YasserElgammal\PureText\Services\PureTextFilterService;
use YasserElgammal\PureText\Services\ReplacementResolver;
use YasserElgammal\PureText\Services\TextNormalizer;
use YasserElgammal\PureText\Services\WordProvider;

class PureTextServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ValidateCommand::class]);
        }
        $this->app->booted(function (): void {
            // Let the diagnostic command report errors with its own exit code.
            $arguments = $_SERVER['argv'] ?? [];
            if ($this->app->runningInConsole() && is_array($arguments) && in_array('pure-text:validate', $arguments, true)) {
                return;
            }
            app(ConfigurationValidator::class)->validate();
        });
        $this->publishes([
            __DIR__.'/../config/badwords.php' => config_path('badwords.php'),
        ], 'pure-text-config');

        // Register the validation rule: 'pure_text'
        Validator::extend('pure_text', function (string $attribute, mixed $value, array $parameters): bool {
            if (! is_string($value)) {
                return true;
            }

            $whitelist = array_values(array_filter($parameters, is_string(...)));
            $filter = app(TextFilterInterface::class);

            if ($whitelist !== []) {
                $filter = $filter->withWhitelist($whitelist);
            }

            return ! $filter->containsBadWords($value);
        });

        Validator::replacer('pure_text', function (string $message, string $attribute): string {
            return str_replace(':attribute', $attribute, 'The :attribute contains prohibited words.');
        });

        // Register the Blade directive: @pureText($text)
        Blade::directive('pureText', function (string $expression): string {
            return "<?php echo e(app(\YasserElgammal\PureText\Contracts\TextFilterInterface::class)->filter({$expression})); ?>";
        });

        // Register the middleware alias
        $router = $this->app->make('router');

        if ($router instanceof Router) {
            $router->aliasMiddleware('pure-text', PureTextMiddleware::class);
        }
    }

    public function register(): void
    {
        $this->app->bind(NormalizerInterface::class, TextNormalizer::class);
        $this->app->bind(PatternCompilerInterface::class, PatternCompiler::class);
        $this->app->bind(WordProviderInterface::class, WordProvider::class);
        $this->app->bind(ReplacementStrategyInterface::class, ReplacementResolver::class);
        $this->mergeConfigFrom(
            __DIR__.'/../config/badwords.php',
            'badwords'
        );

        $this->app->singleton(TextFilterInterface::class, function () {
            return new PureTextFilterService;
        });

        // Keep backward compatibility: resolve by class name too
        $this->app->alias(TextFilterInterface::class, PureTextFilterService::class);
    }
}
