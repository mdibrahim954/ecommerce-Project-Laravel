<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Support\Media;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'phone', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'role' => 'customer',
        'avatar' => null,
        'last_login_at' => null,
        'is_active' => true,
        'chat_seen_at' => null,
        'is_chat_away' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'chat_seen_at' => 'datetime',
            'is_chat_away' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    /** Anyone who may enter the admin area. */
    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->isSuperAdmin() || ($this->isStaff() && RolePermission::allows($this->role, $permission));
    }

    /** Whether this person may edit, reset or remove the given account. */
    public function canManage(self $other): bool
    {
        if (! $this->hasPermission(Permission::Users)) {
            return false;
        }

        return $this->isSuperAdmin() || $this->role->rank() > $other->role->rank();
    }

    /**
     * Roles this person may give to somebody else.
     *
     * @return list<UserRole>
     */
    public function assignableRoles(): array
    {
        return array_values(array_filter(
            UserRole::cases(),
            fn (UserRole $role): bool => $this->isSuperAdmin() || $role->rank() < $this->role->rank(),
        ));
    }

    /** Whether removing or demoting this account would leave the store without a working super admin. */
    public function isLastSuperAdmin(): bool
    {
        return $this->isSuperAdmin()
            && ! static::query()->whereKeyNot($this->id)->where('role', UserRole::SuperAdmin)->where('is_active', true)->exists();
    }

    /** Sign this account out everywhere, including "keep me signed in". */
    public function endSessions(): void
    {
        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)->delete();
        }
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? Media::url($this->avatar, 160) : null;
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasOne<Vendor, $this> */
    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    /** @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return BelongsToMany<Product, $this> */
    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }
}
