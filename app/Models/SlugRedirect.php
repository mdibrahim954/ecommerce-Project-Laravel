<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['model_type', 'model_id', 'old_slug'])]
class SlugRedirect extends Model
{
    /**
     * The record that used to live at the given slug.
     *
     * @param  class-string<Model>  $model
     */
    public static function target(string $model, string $oldSlug): ?Model
    {
        $id = static::query()->where('model_type', class_basename($model))->where('old_slug', $oldSlug)->value('model_id');

        return $id === null ? null : $model::query()->find($id);
    }
}
