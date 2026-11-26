<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\VendorStatus;
use App\Mail\NoticeMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorPayout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class VendorService
{
    public function isEnabled(): bool
    {
        return setting('marketplace_enabled') === '1';
    }

    public function setStatus(Vendor $vendor, VendorStatus $status, ?string $note = null): void
    {
        $hasChanged = $vendor->status !== $status;
        $vendor->forceFill([
            'status' => $status,
            'status_note' => $note,
            'approved_at' => $status === VendorStatus::Approved ? ($vendor->approved_at ?? now()) : $vendor->approved_at,
        ])->save();

        if ($hasChanged) {
            $this->notify($vendor, match ($status) {
                VendorStatus::Approved => 'Your store is open',
                VendorStatus::Rejected => 'Your seller application was not accepted',
                VendorStatus::Suspended => 'Your store is paused',
                VendorStatus::Pending => 'Your store is being reviewed',
            }, match ($status) {
                VendorStatus::Approved => 'You can add products and start selling now.',
                default => $note ?: 'Reply to this email if you have questions.',
            });
        }
    }

    /** Split a new order into one part for each vendor. */
    public function splitOrder(Order $order): void
    {
        foreach ($order->items()->whereNotNull('vendor_id')->get()->groupBy('vendor_id') as $vendorId => $items) {
            $vendorOrder = VendorOrder::query()->create([
                'number' => $order->number.'-'.$vendorId,
                'order_id' => $order->id,
                'vendor_id' => $vendorId,
                'status' => OrderStatus::Pending,
                'subtotal' => $items->sum('total'),
                'commission' => $items->sum('commission'),
                'earning' => $items->sum('total') - $items->sum('commission'),
            ]);

            OrderItem::query()->whereKey($items->pluck('id'))->update(['vendor_order_id' => $vendorOrder->id]);
            $this->notify($vendorOrder->vendor, 'New order '.$vendorOrder->number, 'You have a new order worth '.money($vendorOrder->subtotal).'. Open your seller panel to prepare it.');
        }
    }

    /** Carry the status of the whole order over to each vendor's part and settle earnings. */
    public function followOrder(Order $order): void
    {
        $steps = OrderStatus::steps();
        $step = array_search($order->status, $steps, true);

        foreach ($order->vendorOrders()->lockForUpdate()->get() as $vendorOrder) {
            $current = array_search($vendorOrder->status, $steps, true);
            $isFinal = in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned], true);

            if ($isFinal || $current === false || $current === count($steps) - 1 || $step > $current) {
                $vendorOrder->update(['status' => $order->status]);
            }

            $order->status === OrderStatus::Delivered ? $this->credit($vendorOrder) : $this->reverse($vendorOrder);
        }
    }

    /** A vendor reports progress on their part of an order. */
    public function updateByVendor(VendorOrder $vendorOrder, OrderStatus $status, ?string $courier, ?string $tracking): void
    {
        DB::transaction(function () use ($vendorOrder, $status, $courier, $tracking): void {
            $order = Order::query()->lockForUpdate()->findOrFail($vendorOrder->order_id);
            $vendorOrder = VendorOrder::query()->with('vendor')->lockForUpdate()->findOrFail($vendorOrder->id);

            if (! $vendorOrder->canBeUpdatedByVendor()) {
                throw ValidationException::withMessages(['status' => 'This order can no longer be changed here.']);
            }

            $vendorOrder->update(['status' => $status, 'courier' => $courier, 'tracking_number' => $tracking]);

            if ($status === OrderStatus::Shipped) {
                $order->histories()->create([
                    'status' => $order->status,
                    'user_id' => $vendorOrder->vendor->user_id,
                    'note' => trim("{$vendorOrder->vendor->name} shipped their items".($tracking ? " ({$courier} {$tracking})" : '')),
                ]);
                $this->shipWhenComplete($order);
            }
        });
    }

    /**
     * @throws ValidationException
     */
    public function requestPayout(Vendor $vendor, int $amount): VendorPayout
    {
        return DB::transaction(function () use ($vendor, $amount): VendorPayout {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);
            $minimum = (int) setting('min_payout');
            $available = $vendor->availableBalance();

            $reason = match (true) {
                blank($vendor->payout_account) => 'Add your payout account in store settings first.',
                $amount < $minimum => 'The smallest payout is '.money($minimum).'.',
                $amount > $available => 'You can withdraw up to '.money(max(0, $available)).'.',
                default => null,
            };

            if ($reason !== null) {
                throw ValidationException::withMessages(['amount' => $reason]);
            }

            return $vendor->payouts()->create(['amount' => $amount, 'method' => $vendor->payout_method, 'account' => $vendor->payout_account]);
        });
    }

    /**
     * Write down that a payout was sent (or turned down). No money is moved here.
     *
     * @throws ValidationException
     */
    public function closePayout(VendorPayout $payout, bool $isPaid, User $by, ?string $reference, ?string $note): void
    {
        DB::transaction(function () use ($payout, $isPaid, $by, $reference, $note): void {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($payout->vendor_id);
            $payout = VendorPayout::query()->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== 'pending') {
                throw ValidationException::withMessages(['payout' => 'This payout is already closed.']);
            }

            if ($isPaid && $vendor->balance() < $payout->amount) {
                throw ValidationException::withMessages(['payout' => "The balance of {$vendor->name} is only ".money($vendor->balance()).'.']);
            }

            $payout->update(['status' => $isPaid ? 'paid' : 'rejected', 'reference' => $reference, 'note' => $note, 'processed_by' => $by->id, 'processed_at' => now()]);

            if ($isPaid) {
                $vendor->transactions()->create(['vendor_payout_id' => $payout->id, 'user_id' => $by->id, 'type' => 'payout', 'amount' => -$payout->amount, 'note' => $reference]);
            }

            $this->notify($vendor, $isPaid ? 'Payout sent' : 'Payout not sent', $isPaid ? money($payout->amount).' is on its way to you.'.($reference ? " Reference: {$reference}." : '') : ($note ?: 'Contact us for details.'));
        });
    }

    public function notify(Vendor $vendor, string $subject, string $body): void
    {
        $email = $vendor->email;
        $name = $vendor->name;

        DB::afterCommit(static function () use ($email, $name, $subject, $body): void {
            defer(static fn () => rescue(static fn () => Mail::to($email)->send(new NoticeMail($subject, $name, $body))));
        });
    }

    private function credit(VendorOrder $vendorOrder): void
    {
        if ($vendorOrder->settled_at === null) {
            $vendorOrder->update(['settled_at' => now()]);
            $vendorOrder->vendor->transactions()->create(['vendor_order_id' => $vendorOrder->id, 'type' => 'earning', 'amount' => $vendorOrder->earning, 'note' => $vendorOrder->number]);
        }
    }

    private function reverse(VendorOrder $vendorOrder): void
    {
        if ($vendorOrder->settled_at !== null) {
            $vendorOrder->update(['settled_at' => null]);
            $vendorOrder->vendor->transactions()->create(['vendor_order_id' => $vendorOrder->id, 'type' => 'refund', 'amount' => -$vendorOrder->earning, 'note' => $vendorOrder->number]);
        }
    }

    private function shipWhenComplete(Order $order): void
    {
        $hasOwnItems = $order->items()->whereNull('vendor_id')->exists();
        $isWaiting = $order->vendorOrders()->whereNotIn('status', [OrderStatus::Shipped, OrderStatus::Delivered])->exists();

        if (! $hasOwnItems && ! $isWaiting && in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing], true)) {
            $order->update(['status' => OrderStatus::Shipped]);
            $order->histories()->create(['status' => OrderStatus::Shipped, 'note' => 'Every seller has shipped']);
        }
    }
}
