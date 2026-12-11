# Configuration and customization

Publish the file with `php artisan vendor:publish --tag=pure-text-config`. Run `php artisan pure-text:validate` after editing it. Laravel validates the configuration during boot.

| Setting | Purpose |
| --- | --- |
| `words`, `whitelist` | Prohibited and allowed lists |
| `normalize_arabic`, `detect_leetspeak` | Matching options |
| `max_separators`, `max_repeated_characters` | Evasion bounds |
| `pattern_chunk_size`, `pattern_cache_entries` | Compilation and process cache |
| `max_word_length`, `max_words`, `max_text_bytes` | Input limits |
| `fail_closed` | Error policy |
| `privacy.include_original_in_events`, `privacy.log_matches` | Content exposure controls |

Replacement `strategy` accepts `fixed`, `character`, or `length_match`. `fixed` uses `replacement`, `character` repeats the configured `character`, and `length_match` repeats the first character of `replacement` to the match length.

Applications can bind `YasserElgammal\PureText\Contracts\TextFilterInterface` to their own implementation in an application service provider. Implement `filter()`, `containsBadWords()`, `getBadWords()`, `withWhitelist()`, and `whitelist()`. The package also exposes `NormalizerInterface`, `PatternCompilerInterface`, `WordProviderInterface`, and `ReplacementStrategyInterface`.
