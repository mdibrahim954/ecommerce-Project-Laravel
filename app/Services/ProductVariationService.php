<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductVariant;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Stores a product's attributes and variations from the admin form or a seeder. */
class ProductVariationService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  list<array{key: string, id?: ?int, name?: ?string, type?: ?string, values: list<string>, is_variation?: bool, is_visible?: bool}>  $attributes
     * @param  list<array<string, mixed>>  $variants
     * @param  array<string, mixed>  $simple
     * @param  array<string, UploadedFile>  $files  photos keyed by variant key
     */
    public function save(Product $product, array $attributes, array $variants, array $simple, array $files = []): void
    {
        ProductVariant::withoutEvents(function () use ($product, $attributes, $variants, $simple, $files): void {
            $resolved = $this->saveAttributes($product, $attributes);

            if ($product->isVariable()) {
                $this->saveVariants($product, $resolved, $variants, $files);
            } else {
                $this->saveSimple($product, $simple);
            }

            $this->removeUnusedOwnAttributes($product);
        });

        $product->unsetRelations()->syncPricing();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array{attribute: ProductAttribute, values: Collection<string, ProductAttributeValue>, is_variation: bool}>
     */
    private function saveAttributes(Product $product, array $rows): array
    {
        $resolved = [];
        $links = [];
        $valueIds = [];

        foreach (array_values($rows) as $order => $row) {
            $attribute = $this->attributeFor($product, $row);

            if ($attribute === null || isset($links[$attribute->id])) {
                continue;
            }

            $values = collect($row['values'])
                ->map(fn (string $name): string => trim($name))
                ->filter()
                ->mapWithKeys(fn (string $name): array => [mb_strtolower($name) => $attribute->valueNamed($name)]);

            $links[$attribute->id] = ['is_variation' => $product->isVariable() && ($row['is_variation'] ?? false), 'is_visible' => $row['is_visible'] ?? true, 'sort_order' => $order];
            $valueIds = [...$valueIds, ...$values->pluck('id')->all()];
            $resolved[(string) $row['key']] = ['attribute' => $attribute, 'values' => $values, 'is_variation' => $links[$attribute->id]['is_variation']];
        }

        $product->productAttributes()->sync($links);
        $product->attributeValues()->sync($valueIds);

        return $resolved;
    }

    /** @param array<string, mixed> $row */
    private function attributeFor(Product $product, array $row): ?ProductAttribute
    {
        if (! empty($row['id'])) {
            $attribute = ProductAttribute::query()->whereKey($row['id'])->where(fn ($query) => $query->whereNull('product_id')->orWhere('product_id', $product->id))->first();

            if ($attribute !== null && ! $attribute->isShared() && filled($row['name'] ?? null)) {
                $attribute->update(['name' => $row['name'], 'type' => $row['type'] ?? $attribute->type]);
            }

            return $attribute;
        }

        return ProductAttribute::query()->create([
            'product_id' => $product->id,
            'name' => $row['name'],
            'slug' => Str::slug((string) $row['name']) ?: Str::lower(Str::random(6)),
            'type' => $row['type'] ?? 'button',
            'is_filterable' => false,
        ]);
    }

    /**
     * @param  array<string, array{attribute: ProductAttribute, values: Collection<string, ProductAttributeValue>, is_variation: bool}>  $resolved
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, UploadedFile>  $files
     */
    private function saveVariants(Product $product, array $resolved, array $rows, array $files): void
    {
        /** Free every SKU first so two variations can swap theirs without clashing. */
        $product->variants()->get()->each(fn (ProductVariant $variant) => $variant->forceFill(['sku' => 'tmp-'.$variant->id.'-'.Str::random(6)])->save());

        $keptIds = [];
        $hasDefault = false;

        foreach (array_values($rows) as $order => $row) {
            $variant = $product->variants()->findOrNew($row['id'] ?? 0);
            $before = $variant->exists ? $variant->stock : null;
            $options = $this->optionsOf($row, $resolved);
            $isDefault = ! $hasDefault && (bool) ($row['is_default'] ?? false);
            $hasDefault = $hasDefault || $isDefault;

            $variant->fill([
                'product_id' => $product->id,
                'sku' => $this->freeSku(filled($row['sku'] ?? null) ? $row['sku'] : $product->sku.'-'.$options->map(fn (ProductAttributeValue $value): string => Str::upper($value->slug))->implode('-'), $variant->id),
                'price' => $row['price'] ?? null,
                'sale_price' => $row['sale_price'] ?? null,
                'manage_stock' => $row['manage_stock'] ?? true,
                'stock' => $this->stockToKeep($row, $before),
                'is_active' => $row['is_active'] ?? true,
                'is_default' => $isDefault,
                'description' => $row['description'] ?? null,
                'weight' => $row['weight'] ?? null,
                'sort_order' => $order,
                'product_image_id' => $this->imageFor($product, $row, $files),
            ])->save();

            $this->logStock($variant, $before);
            $variant->values()->sync($options->mapWithKeys(fn (ProductAttributeValue $value): array => [$value->id => ['product_attribute_id' => $value->product_attribute_id]])->all());
            $keptIds[] = $variant->id;
        }

        $product->variants()->whereKeyNot($keptIds)->delete();
    }

    /** @param array<string, mixed> $simple */
    private function saveSimple(Product $product, array $simple): void
    {
        $variant = $product->variants()->first() ?? $product->variants()->make();
        $product->variants()->whereKeyNot($variant->id ?? 0)->delete();
        $before = $variant->exists ? $variant->stock : null;

        $variant->fill([
            'product_id' => $product->id,
            'sku' => $this->freeSku($product->sku, $variant->id),
            'price' => null,
            'sale_price' => null,
            'manage_stock' => $simple['manage_stock'] ?? true,
            'stock' => $this->stockToKeep($simple, $before),
            'weight' => $simple['weight'] ?? null,
            'is_active' => true,
            'is_default' => true,
            'description' => null,
            'product_image_id' => null,
            'sort_order' => 0,
        ])->save();

        $this->logStock($variant, $before);
        $variant->values()->detach();
    }

    /**
     * Orders may have come in while the form was open, so an untouched number keeps the live stock.
     *
     * @param  array<string, mixed>  $row
     */
    private function stockToKeep(array $row, ?int $current): int
    {
        $entered = (int) ($row['stock'] ?? 0);
        $isUntouched = $current !== null && isset($row['stock_was']) && (int) $row['stock_was'] === $entered;

        return $isUntouched ? $current : $entered;
    }

    private function logStock(ProductVariant $variant, ?int $before): void
    {
        if ($variant->manage_stock) {
            $this->stock->record($variant, $variant->stock - (int) $before, $before === null ? StockReason::Initial : StockReason::Edit);
        }
    }

    /**
     * Chosen values of one variation; an empty choice means any value.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, array{attribute: ProductAttribute, values: Collection<string, ProductAttributeValue>, is_variation: bool}>  $resolved
     * @return Collection<int, ProductAttributeValue>
     */
    private function optionsOf(array $row, array $resolved): Collection
    {
        return collect($row['options'] ?? [])
            ->map(function (?string $name, string|int $key) use ($resolved): ?ProductAttributeValue {
                $attribute = $resolved[(string) $key] ?? null;

                return $attribute === null || ! $attribute['is_variation'] || blank($name) ? null : $attribute['values']->get(mb_strtolower(trim($name)));
            })
            ->filter()
            ->values();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, UploadedFile>  $files
     */
    private function imageFor(Product $product, array $row, array $files): ?int
    {
        $file = $files[$row['key'] ?? ''] ?? null;

        if ($file instanceof UploadedFile) {
            return $product->images()->create(['path' => Media::store($file, 'products'), 'sort_order' => (int) $product->images()->max('sort_order') + 1])->id;
        }

        return empty($row['image_id']) ? null : $product->images()->whereKey($row['image_id'])->value('id');
    }

    private function freeSku(string $wanted, ?int $ignoreId): string
    {
        $base = Str::limit($wanted, 80, '');
        $sku = $base;
        $suffix = 2;

        while (ProductVariant::query()->where('sku', $sku)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $sku = $base.'-'.$suffix++;
        }

        return $sku;
    }

    private function removeUnusedOwnAttributes(Product $product): void
    {
        ProductAttribute::query()->where('product_id', $product->id)->whereNotIn('id', $product->productAttributes()->pluck('product_attributes.id'))->delete();
    }
}
