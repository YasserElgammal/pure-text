<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Psr\Log\NullLogger;
use YasserElgammal\PureText\Contracts\NormalizerInterface;
use YasserElgammal\PureText\Contracts\PatternCompilerInterface;
use YasserElgammal\PureText\Contracts\ReplacementStrategyInterface;
use YasserElgammal\PureText\Contracts\WordProviderInterface;
use YasserElgammal\PureText\Services\PatternCompiler;
use YasserElgammal\PureText\Services\PureTextFilterService;
use YasserElgammal\PureText\Services\ReplacementResolver;
use YasserElgammal\PureText\Services\TextNormalizer;
use YasserElgammal\PureText\Services\WordProvider;

$app = new Container;
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('config', new Repository(['badwords' => require dirname(__DIR__).'/config/badwords.php']));
$app->instance('log', new NullLogger);
$app->bind(NormalizerInterface::class, TextNormalizer::class);
$app->bind(PatternCompilerInterface::class, PatternCompiler::class);
$app->bind(WordProviderInterface::class, WordProvider::class);
$app->bind(ReplacementStrategyInterface::class, ReplacementResolver::class);

$quick = in_array('--quick', $argv, true);
$sizes = $quick ? [1024, 10240] : [1024, 10240, 1048576];
$counts = $quick ? [100, 1000] : [100, 1000, 10000];
$languages = $quick ? ['en'] : ['en', 'ar'];
$cases = $quick ? ['clean'] : ['clean', 'adversarial'];

echo "words,bytes,language,case,cold_ms,warm_ms,peak_delta_mib\n";
foreach ($counts as $count) {
    foreach ($languages as $language) {
        $prefix = $language === 'ar' ? 'كلمة' : 'term';
        $words = array_map(static fn (int $i): string => $prefix.$i, range(1, $count));
        $app['config']->set('badwords.words', $words);
        foreach ($sizes as $size) {
            foreach ($cases as $case) {
                $unit = $case === 'clean' ? ($language === 'ar' ? 'نص آمن ' : 'clean text ') : str_repeat('a-', 9).'X ';
                $text = substr(str_repeat($unit, (int) ceil($size / strlen($unit))), 0, $size);
                $filter = new PureTextFilterService;
                $before = memory_get_peak_usage(true);
                $start = hrtime(true);
                $filter->containsBadWords($text);
                $cold = (hrtime(true) - $start) / 1e6;
                $start = hrtime(true);
                $filter->containsBadWords($text);
                $warm = (hrtime(true) - $start) / 1e6;
                $memory = (memory_get_peak_usage(true) - $before) / 1048576;
                printf("%d,%d,%s,%s,%.3f,%.3f,%.2f\n", $count, $size, $language, $case, $cold, $warm, $memory);
            }
        }
    }
}
