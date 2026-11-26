<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockReason;
use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Vendor;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $base = $this->variants();
        $level = (int) setting('low_stock_level');

        return view('admin.inventory.index', [
            'area' => $this->area(),
            'variants' => $this->filtered($request, $base)
                ->with(['product.images', 'product.vendor', 'values.attribute', 'image'])
                ->orderBy('stock')
                ->orderBy('id')
                ->paginate(25)
                ->withQueryString(),
            'vendors' => $this->area() === 'admin' ? Vendor::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'level' => $level,
            'totals' => [
                'units' => (int) (clone $base)->where('manage_stock', true)->sum('stock'),
                'cost' => (int) (clone $base)->where('manage_stock', true)->toBase()->selectRaw('SUM(stock * COALESCE(cost, 0)) as total')->value('total'),
                'low' => $this->low(clone $base, $level)->where('stock', '>', 0)->count(),
                'out' => (clone $base)->where('manage_stock', true)->where('stock', 0)->count(),
            ],
        ]);
    }

    public function history(Request $request): View
    {
        $reason = StockReason::tryFrom($request->string('reason')->toString());
        $search = trim($request->string('q')->toString());

        return view('admin.inventory.history', [
            'area' => $this->area(),
            'movements' => StockMovement::query()
                ->whereIn('product_variant_id', $this->variants()->select('product_variants.id'))
                ->with(['variant.product', 'variant.values.attribute', 'user', 'order', 'purchaseOrder'])
                ->when($reason, fn (Builder $query) => $query->where('reason', $reason))
                ->when($request->filled('variant'), fn (Builder $query) => $query->where('product_variant_id', $request->integer('variant')))
                ->when($search !== '', fn (Builder $query) => $query->whereHas('variant', fn (Builder $variant) => $this->search($variant, $search)))
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
            'reason' => $reason,
        ]);
    }

    public function adjust(Request $request, ProductVariant $variant, StockService $stock): RedirectResponse
    {
        $this->authorizeVariant($variant);
        $bag = 'stock'.$variant->id;

        $data = $request->validateWithBag($bag, [
            'mode' => ['required', Rule::in(['add', 'remove', 'set'])],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:200'],
            'low_stock_level' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ]);
        $note = $data['note'] ?? null;

        match ($data['mode']) {
            'add' => $stock->change($variant->id, $data['quantity'], StockReason::Found, $note),
            'remove' => $stock->change($variant->id, -$data['quantity'], StockReason::Damage, $note, errorField: 'quantity'),
            'set' => $stock->set($variant->id, $data['quantity'], StockReason::Count, $note),
        };

        ProductVariant::withoutEvents(fn () => $variant->refresh()->update(['low_stock_level' => $data['low_stock_level'] ?? null, 'cost' => $data['cost'] ?? null]));

        return back()->with('status', "{$variant->sku}: {$variant->stock} in stock.");
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request, $this->variants())->with(['product.vendor', 'values.attribute'])->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['SKU', 'Product', 'Options', 'Seller', 'Stock', 'Cost', 'Price', 'Stock value']);

            $query->chunk(200, function ($variants) use ($file): void {
                foreach ($variants as $variant) {
                    fputcsv($file, array_map($this->safeCell(...), [$variant->sku, $variant->product->name, $variant->optionLabel(), $variant->product->vendor->name ?? setting('store_name'), $variant->manage_stock ? $variant->stock : 'not counted', $variant->cost, $variant->currentPrice(), $variant->stock * (int) $variant->cost]));
                }
            });
            fclose($file);
        }, 'inventory-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Variations to choose from on a purchase. */
    public function find(Request $request): JsonResponse
    {
        $search = trim($request->string('q')->toString());

        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        return response()->json($this->search($this->variants()->whereHas('product', fn (Builder $product) => $product->whereNull('vendor_id')), $search)
            ->with(['product', 'values.attribute'])
            ->limit(12)
            ->get()
            ->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'name' => trim($variant->product->name.' '.$variant->optionLabel()),
                'sku' => $variant->sku,
                'stock' => $variant->stock,
                'cost' => $variant->cost,
            ]));
    }

    protected function area(): string
    {
        return 'admin';
    }

    /** @return Builder<ProductVariant> */
    protected function variants(): Builder
    {
        return ProductVariant::query()->whereHas('product');
    }

    protected function authorizeVariant(ProductVariant $variant): void
    {
        abort_if($variant->product === null, 404);
    }

    /**
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    private function filtered(Request $request, Builder $query): Builder
    {
        $search = trim($request->string('q')->toString());
        $level = (int) setting('low_stock_level');

        $query->when($search !== '', fn (Builder $inner) => $this->search($inner, $search))
            ->when($this->area() === 'admin' && $request->filled('vendor'), fn (Builder $inner) => $inner->whereHas('product', fn (Builder $product) => $request->query('vendor') === 'own' ? $product->whereNull('vendor_id') : $product->where('vendor_id', $request->integer('vendor'))));

        match ($request->query('show')) {
            'low' => $this->low($query, $level)->where('stock', '>', 0),
            'out' => $query->where('manage_stock', true)->where('stock', 0),
            'idle' => $query->where('stock', '>', 0)->where('product_variants.created_at', '<', now()->subDays(60))->whereNotIn('product_variants.id', fn ($sold) => $sold->select('product_variant_id')->from('order_items')->whereNotNull('product_variant_id')->where('created_at', '>=', now()->subDays(60))),
            default => null,
        };

        return $query;
    }

    /**
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    private function low(Builder $query, int $level): Builder
    {
        return $query->where('manage_stock', true)->whereRaw('stock <= COALESCE(low_stock_level, ?)', [$level]);
    }

    /**
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    private function search(Builder $query, string $search): Builder
    {
        return $query->where(fn (Builder $inner) => $inner
            ->where('sku', 'like', "%{$search}%")
            ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', "%{$search}%")));
    }

    /** Spreadsheet programs would run a cell that starts like a formula. */
    private function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
