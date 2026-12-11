<?php

// Development-only example: require this file from routes/web.php while Octane runs locally.

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use YasserElgammal\PureText\Services\PureTextFilterService;

Route::get('/_pure-text/benchmark', function () {
    abort_unless(app()->environment('local'), 404);

    $previous = Config::get('badwords');
    $results = [];

    try {
        foreach ([100, 1000, 10000] as $count) {
            foreach (['en' => 'term', 'ar' => 'كلمة'] as $language => $prefix) {
                Config::set('badwords.words', array_map(static fn (int $i): string => $prefix.$i, range(1, $count)));
                foreach ([1024, 10240, 1048576] as $bytes) {
                    foreach (['clean', 'adversarial'] as $case) {
                        $unit = $case === 'clean' ? ($language === 'ar' ? 'نص آمن ' : 'clean text ') : str_repeat('a-', 9).'X ';
                        $text = substr(str_repeat($unit, (int) ceil($bytes / strlen($unit))), 0, $bytes);
                        $filter = new PureTextFilterService;
                        $before = memory_get_peak_usage(true);
                        $start = hrtime(true);
                        $filter->containsBadWords($text);
                        $cold = (hrtime(true) - $start) / 1e6;
                        $start = hrtime(true);
                        $filter->containsBadWords($text);
                        $results[] = [
                            'words' => $count,
                            'bytes' => $bytes,
                            'language' => $language,
                            'case' => $case,
                            'cold_ms' => round($cold, 3),
                            'warm_ms' => round((hrtime(true) - $start) / 1e6, 3),
                            'peak_delta_mib' => round((memory_get_peak_usage(true) - $before) / 1048576, 2),
                        ];
                    }
                }
            }
        }
    } finally {
        Config::set('badwords', $previous);
    }

    return response()->json($results);
});
