# Filtering and whitelists

Configure prohibited words in `config/badwords.php` under `words`. `PureText::filter($text)` replaces matches, `containsBadWords($text)` returns a boolean, and `getBadWords($text)` returns matched input strings.

```php
use YasserElgammal\PureText\Facades\PureText;

PureText::filter('This is b4d'); // "This is ***" when "bad" is configured
PureText::getBadWords('This is b4d'); // ['b4d']
PureText::withWhitelist(['cocktail'])->filter('cocktail and bad');
```

Arabic matching supports configured normalization of diacritics, tatweel, and selected letter variants. Leetspeak matching supports selected digits and symbols. Set `normalize_arabic` and `detect_leetspeak` in configuration. `withWhitelist()` returns a separate filter instance. A whitelist entry protects its entire matching span.
