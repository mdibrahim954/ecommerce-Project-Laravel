<?php

namespace App\Models;

use App\Enums\VendorStatus;
use App\Models\Concerns\HasUniqueSlug;
use App\Support\Media;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['user_id', 'name', 'slug', 'logo', 'banner', 'description', 'phone', 'email', 'district', 'address', 'payout_method', 'payout_account'])]
#[Hidden(['payout_account'])]
class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory, HasUniqueSlug;

    public const array PAYOUT_METHODS = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank transfer'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending', 'status_note' => null, 'commission_rate' => null, 'logo' => null, 'banner' => null, 'description' => null, 'payout_method' => 'bkash', 'payout_account' => null, 'approved_at' => null];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => VendorStatus::class, 'commission_rate' => 'float', 'payout_account' => 'encrypted', 'approved_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isApproved(): bool
    {
        return $this->status === VendorStatus::Approved;
    }

    /** @param Builder<Vendor> $query */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', VendorStatus::Approved);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<VendorOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(VendorOrder::class);
    }

    /** @return HasMany<VendorTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(VendorTransaction::class);
    }

    /** @return HasMany<VendorPayout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(VendorPayout::class);
    }

    /** @return HasManyThrough<Review, Product, $this> */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Product::class);
    }

    /** Percent the marketplace keeps from each sale. */
    public function commissionRate(): float
    {
        return $this->commission_rate ?? (float) setting('default_commission');
    }

    /** Everything credited so far, minus what was paid out. */
    public function balance(): int
    {
        return (int) $this->transactions()->sum('amount');
    }

    /** Balance that is not already promised to a waiting payout. */
    public function availableBalance(): int
    {
        return $this->balance() - (int) $this->payouts()->where('status', 'pending')->sum('amount');
    }

    /** Earnings of orders that are not delivered yet. */
    public function upcomingEarnings(): int
    {
        return (int) $this->orders()->whereNull('settled_at')->whereNotIn('status', ['cancelled', 'returned', 'delivered'])->sum('earning');
    }

    public function logoUrl(int $width = 200): ?string
    {
        return $this->logo ? Media::url($this->logo, $width) : null;
    }

    public function bannerUrl(int $width = 1600): ?string
    {
        return $this->banner ? Media::url($this->banner, $width) : null;
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 2));
    }
}
