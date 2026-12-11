# Eloquent and events

The trait filters configured string attributes during the Eloquent `saving` event.

```php
use Illuminate\Database\Eloquent\Model;
use YasserElgammal\PureText\Traits\PureTextFilterable;

class Comment extends Model
{
    use PureTextFilterable;

    protected $fillable = ['body'];
    protected $filterable = ['body'];
}
```

When filtering changes an attribute, `TextFiltered` is dispatched with `filteredText`, `model`, and `attribute`. Its `originalText` is `null` by default. Set `badwords.privacy.include_original_in_events` to `true` only when listeners need it. Query builder updates that bypass model events do not run the trait.
