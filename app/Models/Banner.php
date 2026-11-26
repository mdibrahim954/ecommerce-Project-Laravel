<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['position', 'title', 'subtitle', 'image', 'link', 'button_text', 'sort_order', 'is_active'])]
class Banner extends Model
{
    /** Where a banner can appear on the home page. */
    public const array POSITIONS = [
        'hero' => 'Home slider',
        'promo' => 'Promo pair',
        'look' => 'Styled by you gallery',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function imageUrl(int $width = 1800): string
    {
        return Media::url($this->image, $width);
    }

    public function srcset(int $maxWidth = 1920): ?string
    {
        return Media::srcset($this->image, $maxWidth);
    }

    /** @param Builder<Banner> $query */
    public function scopeAt(Builder $query, string $position): void
    {
        $query->where('position', $position)->where('is_active', true)->orderBy('sort_order');
    }
}
