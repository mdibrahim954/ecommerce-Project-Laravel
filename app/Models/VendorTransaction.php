<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a vendor's account; the sum of all lines is the balance. */
#[Fillable(['vendor_id', 'vendor_order_id', 'vendor_payout_id', 'user_id', 'type', 'amount', 'note'])]
class VendorTransaction extends Model
{
    public const array TYPES = ['earning' => 'Sale', 'refund' => 'Reversed sale', 'payout' => 'Payout', 'adjustment' => 'Adjustment'];

    /** @return BelongsTo<VendorOrder, $this> */
    public function vendorOrder(): BelongsTo
    {
        return $this->belongsTo(VendorOrder::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
