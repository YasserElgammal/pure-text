# Middleware

The service provider registers the `pure-text` middleware alias. It filters all nonempty string values recursively when no field list is supplied.

```php
Route::post('/comments', [CommentController::class, 'store'])->middleware('pure-text');
Route::post('/posts', [PostController::class, 'store'])
    ->middleware('pure-text:title,comments.*.body');
```

Dot paths select nested fields and `*` selects array items. The middleware replaces request input before the controller runs.
