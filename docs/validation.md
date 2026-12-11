# Validation

The `pure_text` rule rejects strings containing configured words. Add whitelist entries as rule parameters for one field.

```php
$data = $request->validate([
    'title' => 'required|string|pure_text',
    'recipe' => 'required|string|pure_text:cocktail,classic',
]);
```

The rule calls `containsBadWords()`. For input exceeding `max_text_bytes`, `fail_closed` determines the result. Add a Laravel `max` rule when you need a specific length error.
