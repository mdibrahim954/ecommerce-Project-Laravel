<?php

namespace App\Models;

use App\Support\Media;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'label', 'type', 'url', 'category_id', 'page_id', 'layout', 'badge', 'badge_color', 'text_color', 'image', 'visibility', 'opens_new_tab', 'is_active', 'sort_order'])]
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    /** Top level, sub menu, and links inside a sub menu or mega menu column. */
    public const int MAX_DEPTH = 3;

    public const array TYPES = ['category' => 'Category', 'page' => 'Page', 'custom' => 'Custom link', 'heading' => 'Heading without a link'];

    public const array LAYOUTS = ['dropdown' => 'Sub menu', 'mega' => 'Mega menu'];

    public const array VISIBILITIES = ['all' => 'All devices', 'desktop' => 'Computers only', 'mobile' => 'Phones and tablets only'];

    public const array BADGE_COLORS = ['sale' => 'Red', 'brand' => 'Purple', 'accent' => 'Pink', 'success' => 'Green'];

    public const array TEXT_COLORS = ['default' => 'Normal', 'sale' => 'Red', 'brand' => 'Purple', 'accent' => 'Pink'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'type' => 'custom',
        'layout' => 'dropdown',
        'badge_color' => 'sale',
        'text_color' => 'default',
        'visibility' => 'all',
        'opens_new_tab' => false,
        'is_active' => true,
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['opens_new_tab' => 'boolean', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<MenuItem, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * The whole menu as a tree, every level loaded.
     *
     * @return Collection<int, MenuItem>
     */
    public static function tree(bool $onlyVisible = false): Collection
    {
        $items = static::query()->with(['category', 'page'])->orderBy('sort_order')->orderBy('id')->get();

        if ($onlyVisible) {
            $items = $items->filter(fn (self $item): bool => $item->isVisible())->values();
        }

        $byParent = $items->groupBy(fn (self $item): int => (int) $item->parent_id);
        $items->each(fn (self $item) => $item->setRelation('children', $byParent->get($item->id, new Collection)));

        return $byParent->get(0, new Collection);
    }

    /** Hidden when switched off, or when the category or page it points to is. */
    public function isVisible(): bool
    {
        return $this->is_active && match ($this->type) {
            'category' => (bool) $this->category?->is_active,
            'page' => (bool) $this->page?->is_active,
            default => true,
        };
    }

    public function href(): ?string
    {
        return match ($this->type) {
            'category' => $this->category ? route('category.show', $this->category) : null,
            'page' => $this->page ? route('page.show', $this->page) : null,
            'heading' => null,
            default => $this->url === null ? null : (str_starts_with($this->url, '/') ? url($this->url) : $this->url),
        };
    }

    public function isCurrent(): bool
    {
        return $this->href() !== null && rtrim($this->href(), '/') === rtrim(url()->current(), '/');
    }

    public function isMega(): bool
    {
        return $this->parent_id === null && $this->layout === 'mega';
    }

    public function imageUrl(int $width = 480): ?string
    {
        return $this->image ? Media::url($this->image, $width) : null;
    }

    /** 1 for a top-level item. */
    public function depth(): int
    {
        $depth = 1;
        $parentId = $this->parent_id;

        while ($parentId !== null && $depth < 10) {
            $depth++;
            $parentId = static::query()->whereKey($parentId)->value('parent_id');
        }

        return $depth;
    }

    /** How many levels this item spans, counting itself. */
    public function height(): int
    {
        $height = 1;
        $ids = [$this->id];

        while (($ids = static::query()->whereIn('parent_id', $ids)->pluck('id')->all()) !== [] && $height < 10) {
            $height++;
        }

        return $height;
    }

    /** Same as height(), read from a tree that is already loaded. */
    public function loadedHeight(): int
    {
        return 1 + (int) $this->children->max(fn (self $child): int => $child->loadedHeight());
    }

    /**
     * Ids of this item and everything below it.
     *
     * @return list<int>
     */
    public function branchIds(): array
    {
        $branch = [$this->id];
        $level = [$this->id];

        while (($level = static::query()->whereIn('parent_id', $level)->whereNotIn('id', $branch)->pluck('id')->all()) !== []) {
            $branch = [...$branch, ...$level];
        }

        return $branch;
    }

    /** Whether this item, with everything below it, fits under the given parent. */
    public function fitsUnder(?self $parent): bool
    {
        if ($parent === null) {
            return true;
        }

        return ! in_array($parent->id, $this->exists ? $this->branchIds() : [], true)
            && $parent->depth() + ($this->exists ? $this->height() : 1) <= self::MAX_DEPTH;
    }

    /** @param Builder<MenuItem> $query */
    public function scopeSiblings(Builder $query, ?int $parentId): void
    {
        $query->where('parent_id', $parentId)->orderBy('sort_order')->orderBy('id');
    }
}
