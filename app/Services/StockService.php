<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place that changes counted stock, so every change is written down. */
class StockService
{
    /**
     * Add to (or with a negative number, take from) a variation's stock.
     *
     * @throws ValidationException
     */
    public function change(int $variantId, int $by, StockReason $reason, ?string $note = null, ?Order $order = null, ?PurchaseOrder $purchase = null, string $errorField = 'stock'): ?StockMovement
    {
        return DB::transaction(function () use ($variantId, $by, $reason, $note, $order, $purchase, $errorField): ?StockMovement {
            $variant = ProductVariant::query()->lockForUpdate()->find($variantId);

            if ($variant === null || ! $variant->manage_stock || $by === 0) {
                return null;
            }

            if ($variant->stock + $by < 0) {
                throw ValidationException::withMessages([$errorField => "Only {$variant->stock} of {$variant->sku} are in stock."]);
            }

            return $this->write($variant, $variant->stock + $by, $reason, $note, $order, $purchase);
        });
    }

    /** Replace the stock with a counted number. */
    public function set(int $variantId, int $stock, StockReason $reason, ?string $note = null): ?StockMovement
    {
        return DB::transaction(function () use ($variantId, $stock, $reason, $note): ?StockMovement {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variantId);

            return $variant->stock === $stock && $variant->manage_stock ? null : $this->write($variant, $stock, $reason, $note);
        });
    }

    /** Note a change that has already been saved. */
    public function record(ProductVariant $variant, int $change, StockReason $reason, ?string $note = null): void
    {
        if ($change !== 0) {
            $this->log($variant, $change, $reason, $note);
        }
    }

    private function write(ProductVariant $variant, int $stock, StockReason $reason, ?string $note, ?Order $order = null, ?PurchaseOrder $purchase = null): StockMovement
    {
        $change = $stock - $variant->stock;
        ProductVariant::withoutEvents(fn () => $variant->update(['stock' => $stock, 'manage_stock' => true]));

        return $this->log($variant, $change, $reason, $note, $order, $purchase);
    }

    private function log(ProductVariant $variant, int $change, StockReason $reason, ?string $note, ?Order $order = null, ?PurchaseOrder $purchase = null): StockMovement
    {
        return StockMovement::query()->create([
            'product_variant_id' => $variant->id,
            'user_id' => Auth::id(),
            'order_id' => $order?->id,
            'purchase_order_id' => $purchase?->id,
            'reason' => $reason,
            'change' => $change,
            'stock_after' => $variant->stock,
            'note' => $note,
        ]);
    }
}
