<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductCatalog
{
    public const array SORTS = [
        'newest' => 'Newest',
        'best_selling' => 'Best selling',
        'price_asc' => 'Price, low to high',
        'price_desc' => 'Price, high to low',
        'name_asc' => 'Name, A to Z',
    ];

    /**
     * Read the supported filters from a request, dropping anything malformed.
     *
     * @return array{q: string, types: list<string>, attributes: array<string, list<string>>, min: ?int, max: ?int, in_stock: bool, sort: string}
     */
    public function filtersFrom(Request $request): array
    {
        $list = fn (string $key): array => collect((array) $request->query($key, []))
            ->filter(fn (mixed $value): bool => is_string($value) && $value !== '')
            ->values()
            ->all();
        $number = fn (string $key): ?int => is_numeric($request->query($key)) ? max(0, (int) $request->query($key)) : null;
        $sort = $request->query('sort');
        $search = $request->query('q');

        return [
            'q' => is_string($search) ? mb_substr(trim($search), 0, 80) : '',
            'types' => $list('type'),
            'attributes' => collect((array) $request->query('attr', []))
                ->map(fn (mixed $values): array => collect((array) $values)->filter(fn (mixed $value): bool => is_string($value) && $value !== '')->values()->all())
                ->filter(fn (array $values, string|int $slug): bool => is_string($slug) && $values !== [])
                ->take(10)
                ->all(),
            'min' => $number('min'),
            'max' => $number('max'),
            'in_stock' => $request->boolean('in_stock'),
            'sort' => is_string($sort) && array_key_exists($sort, self::SORTS) ? $sort : 'newest',
        ];
    }

    /**
     * Active products inside a category (and its children), a collection and a search.
     *
     * @return Builder<Product>
     */
    public function base(?Category $category, ?string $collection, string $search): Builder
    {
        return Product::query()
            ->active()
            ->when($category, fn (Builder $query) => $query->whereIn('category_id', $category->treeIds()))
            ->when($collection === 'sale', fn (Builder $query) => $query->onSale())
            ->when($collection === 'new', fn (Builder $query) => $query->where('is_new', true))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like)));
            });
    }

    /**
     * @param  Builder<Product>  $base
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(Builder $base, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = (clone $base)
            ->when($filters['types'], fn (Builder $query) => $query->whereHas('category', fn (Builder $category) => $category->whereIn('slug', $filters['types'])))
            ->when($filters['attributes'] || $filters['in_stock'], fn (Builder $query) => $this->matchAttributes($query, $filters['attributes'], $filters['in_stock']))
            ->when($filters['min'] !== null, fn (Builder $query) => $query->where('max_price', '>=', $filters['min']))
            ->when($filters['max'] !== null, fn (Builder $query) => $query->where('min_price', '<=', $filters['max']));

        match ($filters['sort']) {
            'best_selling' => $query->orderByDesc('sold_count'),
            'price_asc' => $query->orderBy('min_price'),
            'price_desc' => $query->orderByDesc('min_price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return $query->orderByDesc('id')->forCard()->paginate($perPage)->withQueryString();
    }

    /**
     * Filter choices available within the given products.
     *
     * @param  Builder<Product>  $base
     * @return array{types: Collection<int, Category>, attributes: Collection<int, array{attribute: ProductAttribute, values: Collection<int, ProductAttributeValue>}>, min: int, max: int}
     */
    public function facets(Builder $base): array
    {
        $ids = (clone $base)->toBase()->select('products.id');
        $counts = DB::table('attribute_value_product')
            ->whereIn('product_id', clone $ids)
            ->groupBy('product_attribute_value_id')
            ->selectRaw('product_attribute_value_id, COUNT(DISTINCT product_id) as total')
            ->pluck('total', 'product_attribute_value_id');

        $attributes = ProductAttribute::query()
            ->shared()
            ->where('is_filterable', true)
            ->with(['values' => fn ($values) => $values->whereIn('product_attribute_values.id', $counts->keys())])
            ->get()
            ->filter(fn (ProductAttribute $attribute): bool => $attribute->values->isNotEmpty())
            ->map(fn (ProductAttribute $attribute): array => [
                'attribute' => $attribute,
                'values' => $attribute->values->each(fn (ProductAttributeValue $value) => $value->setAttribute('total', (int) $counts[$value->id])),
            ])
            ->values();

        $prices = (clone $base)->toBase()->selectRaw('MIN(min_price) as low, MAX(max_price) as high')->first();

        return [
            'types' => Category::query()
                ->whereIn('id', (clone $base)->toBase()->select('category_id'))
                ->withCount(['products' => fn (Builder $product) => $product->whereIn('products.id', (clone $ids))])
                ->orderBy('name')
                ->get(),
            'attributes' => $attributes,
            'min' => (int) ($prices->low ?? 0),
            'max' => (int) ($prices->high ?? 0),
        ];
    }

    /**
     * Keep products that have one purchasable variation matching every chosen attribute.
     * A variation without a value for an attribute accepts any value the product offers.
     *
     * @param  Builder<Product>  $query
     * @param  array<string, list<string>>  $attributes
     */
    private function matchAttributes(Builder $query, array $attributes, bool $isInStockOnly): void
    {
        $chosen = ProductAttribute::query()
            ->whereNull('product_id')
            ->whereIn('slug', array_keys($attributes))
            ->with('values')
            ->get()
            ->map(fn (ProductAttribute $attribute): array => [
                'id' => $attribute->id,
                'values' => $attribute->values->whereIn('slug', $attributes[$attribute->slug])->pluck('id')->all(),
            ]);

        foreach ($chosen as $attribute) {
            $query->whereHas('attributeValues', fn (Builder $value) => $value->whereIn('product_attribute_values.id', $attribute['values']));
        }

        $query->whereHas('variants', function (Builder $variant) use ($chosen, $isInStockOnly): void {
            $variant->where('is_active', true);

            if ($isInStockOnly) {
                $variant->where(fn (Builder $stock) => $stock->where('stock', '>', 0)->orWhere('manage_stock', false));
            }

            foreach ($chosen as $attribute) {
                $variant->where(fn (Builder $match) => $match
                    ->whereHas('values', fn (Builder $value) => $value->whereIn('product_attribute_values.id', $attribute['values']))
                    ->orWhereDoesntHave('values', fn (Builder $value) => $value->where('product_attribute_values.product_attribute_id', $attribute['id'])));
            }
        });
    }
}
