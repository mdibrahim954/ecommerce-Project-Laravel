<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Models\ProductVariant;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array{supplier_id: int, expected_on: ?string, note: ?string}  $details
     * @param  list<array{variant_id: int, quantity: int, unit_cost: int}>  $rows
     */
    public function save(PurchaseOrder $purchase, array $details, array $rows, int $userId): PurchaseOrder
    {
        return DB::transaction(function () use ($purchase, $details, $rows, $userId): PurchaseOrder {
            $purchase->fill([...$details, 'number' => $purchase->number ?? 'PO'.now()->format('ymd').Str::upper(Str::random(4)), 'user_id' => $purchase->user_id ?? $userId, 'status' => $purchase->status ?? 'ordered'])->save();
            $purchase->items()->delete();
            $variants = ProductVariant::query()->with(['product', 'values.attribute'])->whereKey(array_column($rows, 'variant_id'))->get()->keyBy('id');

            foreach ($rows as $row) {
                $variant = $variants[$row['variant_id']];
                $purchase->items()->create([
                    'product_variant_id' => $variant->id,
                    'name' => trim($variant->product->name.' '.($variant->optionLabel() === '' ? '' : "({$variant->optionLabel()})")),
                    'sku' => $variant->sku,
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                ]);
            }

            return $purchase;
        });
    }

    /**
     * Put delivered goods into stock.
     *
     * @param  array<int|string, int|string|null>  $quantities  by purchase item id
     *
     * @throws ValidationException
     */
    public function receive(PurchaseOrder $purchase, array $quantities): int
    {
        return DB::transaction(function () use ($purchase, $quantities): int {
            $purchase = PurchaseOrder::query()->lockForUpdate()->findOrFail($purchase->id);

            if (! $purchase->isOpen()) {
                throw ValidationException::withMessages(['purchase' => 'This purchase is already closed.']);
            }

            $received = 0;

            foreach ($purchase->items()->get() as $item) {
                $quantity = (int) ($quantities[$item->id] ?? 0);

                if ($quantity > $item->outstanding()) {
                    throw ValidationException::withMessages(['purchase' => "Only {$item->outstanding()} of {$item->sku} are still to come."]);
                }

                if ($quantity > 0) {
                    $this->updateCost($item, $quantity);

                    if ($item->product_variant_id !== null) {
                        $this->stock->change($item->product_variant_id, $quantity, StockReason::Purchase, $purchase->number, purchase: $purchase);
                    }

                    $item->increment('received', $quantity);
                    $received += $quantity;
                }
            }

            if ($received === 0) {
                throw ValidationException::withMessages(['purchase' => 'Enter how many arrived.']);
            }

            $isComplete = $purchase->items()->get()->every(fn (PurchaseItem $item): bool => $item->outstanding() === 0);
            $purchase->update(['status' => $isComplete ? 'received' : 'partial', 'received_at' => $isComplete ? now() : null]);

            return $received;
        });
    }

    /** Keep a running average, so stock value reflects what was really paid. */
    private function updateCost(PurchaseItem $item, int $quantity): void
    {
        $variant = ProductVariant::query()->lockForUpdate()->find($item->product_variant_id);

        if ($variant === null) {
            return;
        }

        $held = $variant->cost === null ? 0 : $variant->stock;
        $cost = (int) round(($held * (int) $variant->cost + $quantity * $item->unit_cost) / ($held + $quantity));
        ProductVariant::withoutEvents(fn () => $variant->update(['cost' => $cost]));
    }
}
