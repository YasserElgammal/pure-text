# Limitations and security model

PureText uses an application supplied word list and rule based matching. Review false positives and evasions against representative input from the languages your application supports.

- `getBadWords()` returns matched input and may contain sensitive data.
- Matching covers configured Arabic variants, selected leetspeak substitutions, and bounded separators and repetition. Other confusables and semantic equivalents can pass through.
- Whitelist entries protect their matching span. Review additions carefully.
- The default `max_text_bytes` is 65,536. Longer input follows the `fail_closed` policy, enabled by default. Filtering then returns the configured replacement and boolean detection returns `true`.
- PCRE failures follow the same policy. Run `php artisan pure-text:validate` during deployment.
- Compiled patterns are cached within each process, not shared across workers.
- Model events omit original text by default. Enabling `privacy.include_original_in_events` or `privacy.log_matches` exposes content to listeners or logs. `filteredText` may also contain user content.
- The Blade directive HTML escapes output. Other destinations need context appropriate escaping.

Report vulnerabilities using [SECURITY.md](../SECURITY.md).
