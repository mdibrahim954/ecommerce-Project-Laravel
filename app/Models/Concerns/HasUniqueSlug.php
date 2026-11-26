<?php

namespace App\Models\Concerns;

use App\Models\SlugRedirect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasUniqueSlug
{
    /** Remember renamed addresses so old links and search results keep working. */
    protected static function bootHasUniqueSlug(): void
    {
        static::updated(function (Model $model): void {
            if ($model->wasChanged('slug')) {
                SlugRedirect::query()->updateOrCreate(
                    ['model_type' => class_basename($model), 'old_slug' => $model->getPrevious()['slug']],
                    ['model_id' => $model->getKey()],
                );
            }
        });

        static::saved(function (Model $model): void {
            SlugRedirect::query()->where('model_type', class_basename($model))->where('old_slug', $model->getAttribute('slug'))->delete();
        });
    }

    /** Build a slug from the given text that no other row of this model uses. */
    public static function uniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $base = Str::slug($text) ?: Str::lower(Str::random(8));
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
