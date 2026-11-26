<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vendor_id', 'amount', 'status', 'method', 'account', 'reference', 'note', 'processed_by', 'processed_at'])]
#[Hidden(['account'])]
class VendorPayout extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending', 'reference' => null, 'note' => null, 'processed_at' => null];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['account' => 'encrypted', 'processed_at' => 'datetime'];
    }

    public function tone(): string
    {
        return ['pending' => 'amber', 'paid' => 'green', 'rejected' => 'red'][$this->status];
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
