
# PureText

[![Tests](https://github.com/YasserElgammal/pure-text/actions/workflows/tests.yml/badge.svg)](https://github.com/YasserElgammal/pure-text/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/yasser-elgammal/pure-text.svg)](https://packagist.org/packages/yasser-elgammal/pure-text)
[![License](https://img.shields.io/packagist/l/yasser-elgammal/pure-text.svg)](https://packagist.org/packages/yasser-elgammal/pure-text)
[![PHP Version](https://img.shields.io/packagist/php-v/yasser-elgammal/pure-text.svg)](https://packagist.org/packages/yasser-elgammal/pure-text)

**PureText** is a Laravel package for filtering and replacing inappropriate or unwanted words within model attributes automatically. Designed to be customizable and efficient, PureText allows developers to specify filterable attributes for each model and handle multiple languages seamlessly — including **Arabic and other Unicode languages**, with built-in diacritics normalization, leetspeak detection, and whitelisting.

---

## ✨ Features

- **Automatic Model Filtering** — Apply the `PureTextFilterable` trait and bad words are filtered on save.
- **Whitelist / Allowed Words** — Prevent false positives (the Scunthorpe problem) via global config or runtime whitelist.
- **Arabic & Unicode Normalization** — Automatically handles *tashkeel* (diacritics), *tatweel* (kashida), and letter variants (`أ/إ/آ -> ا`, `ة -> ه`, `ى -> ي`).
- **Leetspeak & Homoglyph Evasion** — Detects number and symbol substitutions such as `b4d`, `@ss`, `sh!t`, `p0rn`, `1337`.
- **Multiple Replacement Strategies** — Choose between `fixed`, `character`, or `length_match` replacements.
- **Facade** — `PureText::filter()`, `PureText::containsBadWords()`, `PureText::getBadWords()`, `PureText::withWhitelist()`.
- **Blade Directive** — `@pureText($text)` for templates.
- **Middleware** — Filter request fields automatically via route middleware.
- **Validation Rule** — `pure_text` rule for Laravel Validator with field-level whitelist support.
- **Helper Functions** — `pure_text()` and `has_bad_words()` global helpers.
- **Events** — `TextFiltered` event dispatched on model attribute filtering.
- **Customizable** — Bring your own implementation via `TextFilterInterface`.

---

## 📋 Requirements

- PHP 8.1+
- Laravel 10, 11, 12, or 13

---

## 📦 Installation

Install via Composer:

```bash
composer require yasser-elgammal/pure-text
```

Publish the configuration file:

```bash
php artisan vendor:publish --tag=pure-text-config
```

Configure your word list in `config/badwords.php`.

---

## 🚀 Usage

### 1. Automatic Model Filtering (Trait)

Add the `PureTextFilterable` trait to any model and define `$filterable` attributes:

```php
use YasserElgammal\PureText\Traits\PureTextFilterable;

class Post extends Model
{
    use PureTextFilterable;

    protected $filterable = ['title', 'content'];
}
```

Now, bad words are automatically replaced when saving:

```php
$post = new Post();
$post->title = "This is a badword example";
$post->save();

echo $post->title; // "This is a *** example"
```

### 2. Facade

```php
use YasserElgammal\PureText\Facades\PureText;

// Filter text
$clean = PureText::filter('Some bad text');

// Check if text contains bad words
if (PureText::containsBadWords($text)) {
    // Handle inappropriate content
}

// Get all bad words found
$words = PureText::getBadWords($text); // ['bad', 'ugly']

// Whitelist specific words on-the-fly
$clean = PureText::withWhitelist(['cocktail'])
    ->filter('Order a cocktail, not a badword');

// Output: "Order a cocktail, not a ***"
```

### 3. Whitelist / Allowed Words (Preventing False Positives)

Avoid the classic Scunthorpe problem (e.g. flagging `"cocktail"` because of `"cock"`).

PureText supports both global and runtime whitelisting:

```php
// In config/badwords.php:
'whitelist' => ['cocktail', 'document', 'classic'],

// Or dynamically in code:
PureText::withWhitelist(['badlands'])
    ->containsBadWords('Exploring the badlands'); // false
```

### 4. Arabic & Unicode Normalization

PureText automatically handles Arabic diacritics (*tashkeel*), stretching (*tatweel*), and letter variants:

```php
// With 'سيء' and 'احمق' in your bad words list:

PureText::filter('هذا سَيِّءٌ جداً');
// Output: "هذا *** جداً" (tashkeel stripped)

PureText::filter('هذا ســــيء جداً');
// Output: "هذا *** جداً" (tatweel stripped)

PureText::filter('هذا أحمق');
// Output: "هذا ***" (matches 'احمق' without hamza)
```

### 5. Leetspeak & Homoglyph Evasion

Catches evasion attempts that use numbers or symbols:

```php
// With 'bad', 'ass', and 'shit' in your bad words list:

PureText::filter('This is b4d');
// Output: "This is ***"

PureText::filter('You are an @ss');
// Output: "You are an ***"

PureText::filter('Holy sh!t');
// Output: "Holy ***"
```

### 6. Blade Directive

```blade
<p>@pureText($post->content)</p>
```

### 7. Validation Rule

Use in form requests or validators. You can also pass field-level whitelisted words directly:

```php
$request->validate([
    'title'   => 'required|pure_text',
    'content' => 'required|pure_text',

    // Allow specific words for this field:
    'recipe'  => 'required|pure_text:cocktail,classic',
]);
```

### 8. Middleware

Register in your route:

```php
// Filter all string fields
Route::post('/comment', [CommentController::class, 'store'])
    ->middleware('pure-text');

// Filter specific fields only
Route::post('/comment', [CommentController::class, 'store'])
    ->middleware('pure-text:title,content');

// Dot notation and wildcards are supported for nested payloads
Route::post('/post', [PostController::class, 'store'])
    ->middleware('pure-text:author.bio,comments.*.body');
```

When no fields are specified, every string in the request payload is filtered recursively.

### 9. Helper Functions

```php
// Filter text
$clean = pure_text('Some bad text');

// Check for bad words
if (has_bad_words($text)) {
    // Handle inappropriate content
}
```

---

## ⚙️ Configuration

After publishing, edit `config/badwords.php`:

```php
return [
    // List of bad words to filter
    'words' => ['badword1', 'badword2'],

    // Whitelist words/phrases that should never be flagged
    'whitelist' => ['cocktail', 'classic', 'document'],

    // Normalize Arabic diacritics (tashkeel), tatweel, and letter forms
    'normalize_arabic' => true,

    // Detect leetspeak (b4d, @ss, sh!t, p0rn)
    'detect_leetspeak' => true,

    // Regex safety limits
    'max_separators' => 8,
    'max_repeated_characters' => 8,
    'pattern_chunk_size' => 250,
    'max_word_length' => 100,
    'max_words' => 10000,

    // Block text if PCRE cannot complete instead of returning it unfiltered
    'fail_closed' => true,

    // Replacement text (used with 'fixed' strategy)
    'replacement' => '***',

    // Strategy: 'fixed', 'character', or 'length_match'
    'strategy' => 'fixed',

    // Character used with 'character' strategy
    'character' => '*',
];
```

Word and whitelist entries are trimmed, deduplicated case-insensitively, and
empty or non-string values are ignored. Entries that exceed the configured
limits are treated as configuration errors. With `fail_closed` enabled, regex
or configuration failures return the configured replacement from `filter()`
and cause `containsBadWords()` to return `true`.

### Replacement Strategies

| Strategy | Input | Output | Description |
|----------|-------|--------|-------------|
| `fixed` | `badword` | `***` | Replaces with the `replacement` value |
| `character` | `badword` | `*******` | Each character replaced with `character` |
| `length_match` | `badword` | `*******` | First char of `replacement` repeated to match length |

---

## 🔌 Advanced: Custom Implementation

You can swap the filter service with your own by binding `TextFilterInterface`:

```php
use YasserElgammal\PureText\Contracts\TextFilterInterface;

$this->app->singleton(TextFilterInterface::class, function () {
    return new MyCustomFilterService();
});
```

---

## 📡 Events

When a model attribute is filtered via the `PureTextFilterable` trait, a `TextFiltered` event is dispatched:

```php
use YasserElgammal\PureText\Events\TextFiltered;

class TextFilteredListener
{
    public function handle(TextFiltered $event): void
    {
        logger('Filtered text on model', [
            'original'  => $event->originalText,
            'filtered'  => $event->filteredText,
            'model'     => $event->model?->getTable(),
            'attribute' => $event->attribute,
        ]);
    }
}
```

---

## 🧪 Testing

```bash
composer test
composer analyse
composer format:test
composer security
composer coverage
php artisan pure-text:validate
```

`composer coverage` requires PCOV or Xdebug and enforces at least 90% statement coverage.

### Performance and input safety

Run `composer benchmark` for the full 100/1,000/10,000 word matrix at 1KB, 10KB and 1MB in English and Arabic, using clean and adversarial text. `php tools/benchmark.php --quick` runs a smaller local smoke test. Cold results include pattern compilation; warm results reuse patterns. The 1MB cases are rejected by the default 64KB input limit, so their timings measure the rejection path, not filtering throughput. The `peak_delta_mib` column is the increase in PHP's reported peak allocated memory; it does not include PCRE's native allocations.

For a real Octane worker measurement in a local Laravel application, temporarily add `require base_path('vendor/yasser-elgammal/pure-text/tools/octane-benchmark-route.php');` to `routes/web.php`, start Octane, then request `/_pure-text/benchmark` twice. Use the second response for warm-worker figures and remove the route afterward. The route is available only in the `local` environment.

Reference results on PHP 8.5.13 / Windows x64 (December 2026; `containsBadWords`, warm, 10KB clean text): 1,000 English words 47.7ms, 10,000 English words 455.8ms; Arabic 90.0ms and 225.6ms respectively. These are measurements, not cross-machine guarantees. Working budgets for this environment are 100ms at 1,000 words and 750ms at 10,000 words for 10KB inputs, with less than 32MiB additional reported PHP peak memory. The originally proposed 20ms and 100ms targets are **not met** by the current regex engine.

`max_text_bytes` defaults to 65,536 bytes. Inputs above it follow `fail_closed`: `filter()` returns the replacement, `containsBadWords()` returns `true`, and `getBadWords()` returns an empty array because it cannot report matches that were not scanned. The process-local compiled-pattern cache holds at most 16 entries by default; set `pattern_cache_entries` to `0` to disable it. Events omit the original text by default (`originalText` is `null`), but still contain `filteredText` and the model; set `privacy.include_original_in_events` to `true` only when needed. Regex error logs contain a pattern hash. `privacy.log_matches` is disabled by default; enabling it logs matched substrings and may disclose sensitive content.

---

## 📄 Changelog

Please see [CHANGELOG.md](CHANGELOG.md) for recent changes.

## 🤝 Contributing

Contributions are welcome! Please fork this repository and submit a pull request for any improvements.

## 📜 License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
