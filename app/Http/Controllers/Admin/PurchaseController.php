<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function index(Request $request): View
    {
        $status = array_key_exists($request->string('status')->toString(), PurchaseOrder::STATUSES) ? $request->string('status')->toString() : null;

        return view('admin.inventory.purchases', [
            'purchases' => PurchaseOrder::query()
                ->with(['supplier', 'items'])
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return $this->form(new PurchaseOrder);
    }

    public function store(Request $request): RedirectResponse
    {
        [$details, $rows] = $this->validated($request);
        $purchase = $this->purchases->save(new PurchaseOrder, $details, $rows, $request->user()->id);

        return redirect()->route('admin.purchases.show', $purchase)->with('status', "Purchase {$purchase->number} created.");
    }

    public function show(PurchaseOrder $purchase): View
    {
        return view('admin.inventory.purchase', ['purchase' => $purchase->load(['supplier', 'items.variant', 'user'])]);
    }

    public function edit(PurchaseOrder $purchase): View
    {
        abort_unless($purchase->status === 'ordered', 404);

        return $this->form($purchase->load('items'));
    }

    public function update(Request $request, PurchaseOrder $purchase): RedirectResponse
    {
        abort_unless($purchase->status === 'ordered', 404);
        [$details, $rows] = $this->validated($request);
        $this->purchases->save($purchase, $details, $rows, $request->user()->id);

        return redirect()->route('admin.purchases.show', $purchase)->with('status', 'Purchase saved.');
    }

    public function receive(Request $request, PurchaseOrder $purchase): RedirectResponse
    {
        $data = $request->validate(['received' => ['required', 'array'], 'received.*' => ['nullable', 'integer', 'min:0', 'max:1000000']]);
        $count = $this->purchases->receive($purchase, $data['received']);

        return back()->with('status', "{$count} items added to stock.");
    }

    public function cancel(PurchaseOrder $purchase): RedirectResponse
    {
        if (! $purchase->isOpen()) {
            throw ValidationException::withMessages(['purchase' => 'This purchase is already closed.']);
        }

        $purchase->update(['status' => $purchase->status === 'partial' ? 'received' : 'cancelled', 'received_at' => $purchase->status === 'partial' ? now() : null]);

        return back()->with('status', $purchase->status === 'cancelled' ? 'Purchase cancelled.' : 'Purchase closed. What has arrived stays in stock.');
    }

    private function form(PurchaseOrder $purchase): View
    {
        return view('admin.inventory.purchase-form', [
            'purchase' => $purchase,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'rows' => $purchase->exists ? $purchase->items->whereNotNull('product_variant_id')->map(fn (PurchaseItem $item): array => ['variant_id' => $item->product_variant_id, 'name' => $item->name, 'sku' => $item->sku, 'quantity' => $item->quantity, 'unit_cost' => $item->unit_cost])->values() : [],
        ]);
    }

    /** @return array{array{supplier_id: int, expected_on: ?string, note: ?string}, list<array{variant_id: int, quantity: int, unit_cost: int}>} */
    private function validated(Request $request): array
    {
        if (is_string($request->input('rows'))) {
            $request->merge(['rows' => json_decode($request->input('rows'), true) ?? []]);
        }

        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'expected_on' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'rows' => ['required', 'array', 'min:1', 'max:200'],
            'rows.*.variant_id' => ['required', 'integer', 'distinct', Rule::exists('product_variants', 'id')],
            'rows.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'rows.*.unit_cost' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], ['rows.required' => 'Add at least one product.', 'rows.*.quantity.*' => 'Enter how many to buy of each product.', 'rows.*.unit_cost.*' => 'Enter the cost of each product.']);

        $isForeign = ProductVariant::query()->whereKey(array_column($data['rows'], 'variant_id'))->whereDoesntHave('product', fn (Builder $product) => $product->whereNull('vendor_id'))->exists();

        if ($isForeign) {
            throw ValidationException::withMessages(['rows' => 'Products of sellers cannot be purchased here.']);
        }

        return [['supplier_id' => (int) $data['supplier_id'], 'expected_on' => $data['expected_on'] ?? null, 'note' => $data['note'] ?? null], $data['rows']];
    }
}
