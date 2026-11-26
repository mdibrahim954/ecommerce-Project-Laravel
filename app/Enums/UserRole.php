<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Moderator = 'moderator';
    case Author = 'author';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            default => ucfirst($this->value),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Full access, including roles and permissions',
            self::Admin => 'Runs the store day to day',
            self::Moderator => 'Handles orders, customers, reviews, messages and live chat',
            self::Author => 'Looks after products and content',
            self::Customer => 'Shops on the website, no admin access',
        };
    }

    /** Badge tone used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::SuperAdmin => 'red',
            self::Admin => 'brand',
            self::Moderator => 'blue',
            self::Author => 'amber',
            self::Customer => 'gray',
        };
    }

    /** Position in the hierarchy; people manage only roles ranked below their own. */
    public function rank(): int
    {
        return match ($this) {
            self::SuperAdmin => 3,
            self::Admin => 2,
            self::Moderator, self::Author => 1,
            self::Customer => 0,
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }

    /** Whether a super admin can choose what this role may do. */
    public function hasEditablePermissions(): bool
    {
        return in_array($this, [self::Admin, self::Moderator, self::Author], true);
    }

    /** @return list<Permission> */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Moderator => [Permission::Dashboard, Permission::Orders, Permission::Reviews, Permission::Subscribers, Permission::Messages, Permission::Chat, Permission::Users],
            self::Author => [Permission::Products, Permission::Categories, Permission::Banners, Permission::Pages],
            self::SuperAdmin, self::Customer => [],
        };
    }
}
