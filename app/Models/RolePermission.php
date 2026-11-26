<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Fillable(['role', 'permission'])]
class RolePermission extends Model
{
    public $timestamps = false;

    /**
     * Permission values keyed by role value.
     *
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        return Cache::rememberForever('role-permissions', fn (): array => static::query()
            ->get(['role', 'permission'])
            ->groupBy('role')
            ->map(fn ($rows): array => $rows->pluck('permission')->values()->all())
            ->all());
    }

    public static function allows(UserRole $role, Permission $permission): bool
    {
        return in_array($permission->value, static::matrix()[$role->value] ?? [], true);
    }

    /** @param array<string, list<string>> $matrix */
    public static function replaceMatrix(array $matrix): void
    {
        DB::transaction(function () use ($matrix): void {
            foreach (UserRole::cases() as $role) {
                if (! $role->hasEditablePermissions()) {
                    continue;
                }

                static::query()->where('role', $role->value)->delete();

                foreach (array_unique($matrix[$role->value] ?? []) as $permission) {
                    static::query()->create(['role' => $role->value, 'permission' => $permission]);
                }
            }
        });

        Cache::forget('role-permissions');
    }
}
