# Blade and helpers

The `@pureText` directive filters and HTML escapes its output.

```blade
<p>@pureText($comment->body)</p>
```

The package also autoloads `pure_text($text)`, which returns a filtered string, and `has_bad_words($text)`, which returns a boolean. Escape helper output for its destination.
