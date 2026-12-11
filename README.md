# PureText

[![Tests](https://github.com/YasserElgammal/pure-text/actions/workflows/tests.yml/badge.svg)](https://github.com/YasserElgammal/pure-text/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/yasser-elgammal/pure-text.svg)](https://packagist.org/packages/yasser-elgammal/pure-text)
[![License](https://img.shields.io/packagist/l/yasser-elgammal/pure-text.svg)](https://packagist.org/packages/yasser-elgammal/pure-text)

PureText filters configured words in Laravel applications. It supports Arabic normalization, leetspeak detection, whitelists, Eloquent models, request middleware, validation, and Blade.

## Quick start

```bash
composer require yasser-elgammal/pure-text
php artisan vendor:publish --tag=pure-text-config
```

Add `bad` to the `words` array in `config/badwords.php`.

```php
use YasserElgammal\PureText\Facades\PureText;

PureText::filter('This is b4d'); // "This is ***"
PureText::containsBadWords('This is b4d'); // true
PureText::getBadWords('This is b4d'); // ['b4d']
```

Run `php artisan pure-text:validate` after editing configuration.

## Features

- Filter model attributes on save with `PureTextFilterable` and receive `TextFiltered` events.
- Filter nested request input through the `pure-text` middleware, including wildcard paths such as `comments.*.body`.
- Reject prohibited text with the `pure_text` validation rule.
- Filter HTML-escaped output with `@pureText($text)` or use the `pure_text()` and `has_bad_words()` helpers.
- Configure Arabic normalization, leetspeak detection, whitelists, and replacement strategies.
- Replace the filter through `TextFilterInterface` when an application needs its own implementation.

## Compatibility

| PHP | Laravel |
| --- | --- |
| 8.1+ | 10, 11, 12, 13 |

Individual Laravel releases may require a newer PHP version. Composer resolves a compatible combination.

## Documentation

| Topic | Guide |
| --- | --- |
| Matching, Arabic, leetspeak, and whitelists | [Filtering](docs/filtering.md) |
| Model attributes and events | [Eloquent](docs/eloquent.md) |
| Request fields and nested input | [Middleware](docs/middleware.md) |
| Rejecting text | [Validation](docs/validation.md) |
| Templates and functions | [Blade and helpers](docs/blade-and-helpers.md) |
| Settings and custom implementations | [Configuration](docs/configuration.md) |
| Controller and route examples | [Application examples](docs/examples.md) |
| Limits, privacy, and failure behavior | [Security model](docs/security-model.md) |

## Development

```bash
composer test
composer analyse
composer format:test
composer security
composer coverage
composer benchmark
```

`composer coverage` requires PCOV or Xdebug. `composer benchmark` measures cold and warm runs with word lists from 100 to 10,000 entries. The 1MB cases exercise the default 64KB input limit rather than filtering throughput. Run `php tools/benchmark.php --quick` for a smaller local check. See the [security model](docs/security-model.md) for input and privacy limits.

## Project information

- [Upgrade guide](UPGRADE.md)
- [Changelog](CHANGELOG.md)
- [Contributing](CONTRIBUTING.md)
- [Security reporting](SECURITY.md)
- [Code of conduct](CODE_OF_CONDUCT.md)
- [MIT license](LICENSE)
