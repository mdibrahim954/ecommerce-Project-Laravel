<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Vendor;
use App\Services\ProductVariationService;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Product list and form shared by the admin area and the seller panel. */
trait ManagesProducts
{
    /** Route name prefix: "admin" or "vendor". */
    abstract protected function area(): string;

    /** @return Builder<Product> */
    abstract protected function products(): Builder;

    /**
     * Columns only this area may set.
     *
     * @return array<string, mixed>
     */
    abstract protected function ownColumns(ProductRequest $request, Product $product): array;

    protected function listView(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        return view('admin.products.index', [
            'area' => $this->area(),
            'products' => $this->products()
                ->with(['images', 'category', 'variants', 'vendor'])
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhereHas('variants', fn (Builder $variant) => $variant->where('sku', 'like', "%{$search}%"))))
                ->when($request->filled('category'), fn (Builder $query) => $query->whereIn('category_id', Category::query()->find($request->integer('category'))?->treeIds() ?? []))
                ->when($request->query('status') === 'active', fn (Builder $query) => $query->where('is_active', true))
                ->when($request->query('status') === 'hidden', fn (Builder $query) => $query->where('is_active', false))
                ->when($request->query('status') === 'sale', fn (Builder $query) => $query->onSale())
                ->when(in_array($request->query('type'), ['simple', 'variable'], true), fn (Builder $query) => $query->where('type', $request->query('type')))
                ->when(in_array($request->query('approval'), ['pending', 'approved', 'rejected'], true), fn (Builder $query) => $query->where('approval', $request->query('approval')))
                ->when($this->area() === 'admin' && $request->filled('vendor'), fn (Builder $query) => $request->query('vendor') === 'own' ? $query->whereNull('vendor_id') : $query->where('vendor_id', $request->integer('vendor')))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'categories' => $this->categoryOptions(),
            'vendors' => $this->area() === 'admin' ? Vendor::query()->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    protected function formView(Product $product): View
    {
        $simple = $product->variants->first();

        return view('admin.products.form', [
            'area' => $this->area(),
            'product' => $product,
            'categories' => $this->categoryOptions(),
            'vendors' => $this->area() === 'admin' ? Vendor::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'editor' => [
                'type' => $product->type,
                'shared' => ProductAttribute::query()->shared()->with('values')->get()->map(fn (ProductAttribute $attribute): array => [
                    'id' => $attribute->id,
                    'name' => $attribute->name,
                    'type' => $attribute->type,
                    'values' => $attribute->values->pluck('name'),
                ]),
                'attributes' => $product->productAttributes->map(fn (ProductAttribute $attribute): array => [
                    'key' => 'a'.$attribute->id,
                    'id' => $attribute->id,
                    'name' => $attribute->name,
                    'type' => $attribute->type,
                    'shared' => $attribute->isShared(),
                    'values' => $product->valuesOf($attribute)->pluck('name'),
                    'is_variation' => (bool) $attribute->pivot->is_variation,
                    'is_visible' => (bool) $attribute->pivot->is_visible,
                ])->values(),
                'variants' => $product->isVariable() ? $product->variants->map(fn (ProductVariant $variant): array => [
                    'key' => 'v'.$variant->id,
                    'id' => $variant->id,
                    'options' => (object) $variant->values->mapWithKeys(fn ($value): array => ['a'.$value->product_attribute_id => $value->name])->all(),
                    'sku' => $variant->sku,
                    'price' => $variant->price,
                    'sale_price' => $variant->sale_price,
                    'manage_stock' => $variant->manage_stock,
                    'stock' => $variant->stock,
                    'stock_was' => $variant->stock,
                    'is_active' => $variant->is_active,
                    'is_default' => $variant->is_default,
                    'image_id' => $variant->product_image_id,
                    'description' => $variant->description,
                    'weight' => $variant->weight,
                ])->values() : [],
                'simple' => ['manage_stock' => $simple->manage_stock ?? true, 'stock' => $simple->stock ?? 0, 'stock_was' => $simple?->stock, 'weight' => $simple->weight ?? null],
                'images' => $product->images->map(fn (ProductImage $image): array => ['id' => $image->id, 'url' => $image->url(160)])->values(),
            ],
        ]);
    }

    protected function emptyProduct(): Product
    {
        return (new Product(['is_active' => true]))->setRelations([
            'images' => new Collection,
            'variants' => new Collection,
            'productAttributes' => new Collection,
            'attributeValues' => new Collection,
        ]);
    }

    protected function loadForForm(Product $product): Product
    {
        return $product->load(['images', 'variants.values', 'productAttributes', 'attributeValues']);
    }

    protected function persist(ProductRequest $request, Product $product): Product
    {
        return DB::transaction(function () use ($request, $product): Product {
            $product->fill([
                ...$request->safe()->only(['category_id', 'type', 'name', 'sku', 'short_description', 'description', 'fabric', 'care', 'price', 'sale_price', 'meta_title', 'meta_description']),
                'slug' => Product::uniqueSlug($request->filled('slug') ? $request->input('slug') : $request->input('name'), $product->id),
                'size_chart' => $request->sizeChart(),
                'is_active' => $request->boolean('is_active'),
                'is_new' => $request->boolean('is_new'),
            ])->forceFill($this->ownColumns($request, $product))->save();

            foreach ($request->validated('image_order', []) as $id => $position) {
                $product->images()->whereKey($id)->update(['sort_order' => $position, 'alt' => $request->validated('image_alt', [])[$id] ?? null]);
            }

            $next = (int) $product->images()->max('sort_order');

            foreach ($request->file('images', []) as $file) {
                $product->images()->create(['path' => Media::store($file, 'products'), 'sort_order' => ++$next]);
            }

            app(ProductVariationService::class)->save(
                $product,
                $request->validated('attribute_rows', []),
                $request->validated('variant_rows', []),
                $request->validated('simple', []),
                $request->file('variant_images', []),
            );

            return $product;
        });
    }

    /** @return Collection<int, Category> */
    private function categoryOptions(): Collection
    {
        return Category::query()->whereNull('parent_id')->with('children')->orderBy('sort_order')->get();
    }
}
