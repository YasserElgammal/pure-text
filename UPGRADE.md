# Upgrade guide

Check the [changelog](CHANGELOG.md) for release details. Run `php artisan pure-text:validate` after upgrading and test representative application text.

## 1.x to 2.0

Use the `pure-text-config` publish tag. The current package supports PHP 8.1+ and Laravel 10 through 13, subject to each Laravel release's PHP requirements. Custom implementations bind `TextFilterInterface`.

## 2.0 to 2.1

Review Arabic normalization, leetspeak, and whitelist settings because they affect matching. Use `withWhitelist()` for a per-call allow list.

## 2.1 to 2.2

Replace `setWhitelist()` calls with `withWhitelist()`, which returns another instance. Review `fail_closed`, now enabled by default, and the separator and repetition limits.

## 2.2 to 2.3

Review `max_text_bytes`, whose default is 65,536 bytes. `TextFiltered` events omit original text by default. Enable `privacy.include_original_in_events` only if listeners require it. Invalid configuration is reported during boot and by `pure-text:validate`.
