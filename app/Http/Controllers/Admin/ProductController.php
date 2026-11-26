<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ManagesProducts;

    public function index(Request $request): View
    {
        return $this->listView($request);
    }

    public function create(): View
    {
        return $this->formView($this->emptyProduct());
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->persist($request, new Product);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product created.');
    }

    public function edit(Product $product): View
    {
        return $this->formView($this->loadForForm($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->persist($request, $product);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', "{$product->name} deleted.");
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        Media::delete($image->path);
        $image->delete();

        return back()->with('status', 'Image removed.');
    }

    protected function area(): string
    {
        return 'admin';
    }

    /** @return Builder<Product> */
    protected function products(): Builder
    {
        return Product::query();
    }

    /** @return array<string, mixed> */
    protected function ownColumns(ProductRequest $request, Product $product): array
    {
        return [
            'is_featured' => $request->boolean('is_featured'),
            'vendor_id' => $request->validated('vendor_id'),
            'approval' => $request->validated('approval') ?? 'approved',
        ];
    }
}
