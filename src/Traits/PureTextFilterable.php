<?php

namespace YasserElgammal\PureText\Traits;

use Illuminate\Support\Facades\Config;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Events\TextFiltered;

trait PureTextFilterable
{
    protected static function bootPureTextFilterable(): void
    {
        static::saving(function (self $model): void {
            /** @var TextFilterInterface $filterService */
            $filterService = app(TextFilterInterface::class);

            foreach ($model->filterableAttributes() as $attribute) {
                if (! isset($model->$attribute) || ! is_string($model->$attribute)) {
                    continue;
                }

                $original = $model->$attribute;
                $filtered = $filterService->filter($original);

                if ($filtered !== $original) {
                    $model->$attribute = $filtered;

                    TextFiltered::dispatch(
                        Config::get('badwords.privacy.include_original_in_events', false) === true ? $original : null,
                        $filtered,
                        $model,
                        $attribute,
                    );
                }
            }
        });
    }

    /**
     * Define the list of attributes that need to be filtered.
     *
     * @return array<int, string>
     */
    public function filterableAttributes(): array
    {
        $attributes = get_object_vars($this)['filterable'] ?? [];

        if (! is_array($attributes)) {
            return [];
        }

        return array_values(array_filter($attributes, is_string(...)));
    }
}
