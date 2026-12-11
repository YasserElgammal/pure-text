# Application examples

## Store a filtered comment

```php
$data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
$data['body'] = \YasserElgammal\PureText\Facades\PureText::filter($data['body']);
return Comment::create($data);
```

## Reject a public display name

```php
$data = $request->validate([
    'display_name' => ['required', 'string', 'max:80', 'pure_text'],
]);
```

## Filter nested comment fields before a controller

```php
Route::post('/posts', [PostController::class, 'store'])
    ->middleware('pure-text:comments.*.body');
```
