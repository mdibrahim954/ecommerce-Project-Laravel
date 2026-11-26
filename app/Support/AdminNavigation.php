<?php

namespace App\Support;

use App\Enums\Permission;
use App\Models\User;

class AdminNavigation
{
    /**
     * Sidebar groups the given person may use. An entry with "children" opens as an accordion.
     *
     * @return array<string, list<array{label: string, icon: string, route?: string, active?: string, badge?: string, children?: list<array{label: string, route: string, params?: array<string, string>, active: string|list<string>}>}>>
     */
    public static function for(User $user): array
    {
        $groups = [
            'Overview' => [
                [Permission::Dashboard, ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard']],
                [Permission::Orders, ['label' => 'Orders', 'icon' => 'cart', 'route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'badge' => 'pendingOrders']],
                [Permission::Chat, ['label' => 'Live chat', 'icon' => 'chat', 'badge' => 'unreadChats', 'children' => [
                    ['label' => 'Inbox', 'route' => 'admin.chat.index', 'active' => ['admin.chat.index', 'admin.chat.show']],
                    ['label' => 'Live visitors', 'route' => 'admin.chat.visitors', 'active' => 'admin.chat.visitors'],
                    ['label' => 'Quick replies', 'route' => 'admin.chat.replies.index', 'active' => 'admin.chat.replies.*'],
                    ['label' => 'Chat team', 'route' => 'admin.chat.team', 'active' => 'admin.chat.team'],
                ]]],
            ],
            'Catalog' => [
                [Permission::Products, ['label' => 'Products', 'icon' => 'package', 'children' => [
                    ['label' => 'All products', 'route' => 'admin.products.index', 'active' => ['admin.products.index', 'admin.products.edit']],
                    ['label' => 'Add product', 'route' => 'admin.products.create', 'active' => 'admin.products.create'],
                    ['label' => 'Attributes', 'route' => 'admin.attributes.index', 'active' => 'admin.attributes.*'],
                ]]],
                [Permission::Inventory, ['label' => 'Inventory', 'icon' => 'grid', 'children' => [
                    ['label' => 'Stock', 'route' => 'admin.inventory.index', 'active' => 'admin.inventory.index'],
                    ['label' => 'History', 'route' => 'admin.inventory.history', 'active' => 'admin.inventory.history'],
                    ['label' => 'Purchases', 'route' => 'admin.purchases.index', 'active' => 'admin.purchases.*'],
                    ['label' => 'Suppliers', 'route' => 'admin.suppliers.index', 'active' => 'admin.suppliers.*'],
                ]]],
                [Permission::Categories, ['label' => 'Categories', 'icon' => 'layers', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*']],
                [Permission::Reviews, ['label' => 'Reviews', 'icon' => 'star', 'route' => 'admin.reviews.index', 'active' => 'admin.reviews.*', 'badge' => 'pendingReviews']],
            ],
            'Marketplace' => [
                [Permission::Vendors, ['label' => 'Sellers', 'icon' => 'home', 'badge' => 'waitingVendors', 'children' => [
                    ['label' => 'All sellers', 'route' => 'admin.vendors.index', 'active' => ['admin.vendors.index', 'admin.vendors.show']],
                    ['label' => 'Add seller', 'route' => 'admin.vendors.create', 'active' => 'admin.vendors.create'],
                    ['label' => 'Product review', 'route' => 'admin.vendors.products', 'active' => 'admin.vendors.products'],
                    ['label' => 'Payouts', 'route' => 'admin.vendors.payouts', 'active' => 'admin.vendors.payouts'],
                ]]],
            ],
            'People and menu' => [
                [Permission::Menus, ['label' => 'Menu', 'icon' => 'menu', 'children' => [
                    ['label' => 'Header menu', 'route' => 'admin.menus.index', 'active' => 'admin.menus.index'],
                    ['label' => 'Add menu item', 'route' => 'admin.menus.create', 'active' => 'admin.menus.create'],
                ]]],
                [Permission::Users, ['label' => 'Users', 'icon' => 'users', 'children' => array_values(array_filter([
                    ['label' => 'All users', 'route' => 'admin.users.index', 'active' => 'admin.users.index'],
                    ['label' => 'Add user', 'route' => 'admin.users.create', 'active' => 'admin.users.create'],
                    ['label' => 'Customers', 'route' => 'admin.customers.index', 'active' => 'admin.customers.*'],
                    $user->isSuperAdmin() ? ['label' => 'Roles and permissions', 'route' => 'admin.roles.edit', 'active' => 'admin.roles.*'] : null,
                ]))]],
            ],
            'Marketing' => [
                [Permission::Coupons, ['label' => 'Coupons', 'icon' => 'tag', 'route' => 'admin.coupons.index', 'active' => 'admin.coupons.*']],
                [Permission::Banners, ['label' => 'Banners', 'icon' => 'image', 'route' => 'admin.banners.index', 'active' => 'admin.banners.*']],
                [Permission::Subscribers, ['label' => 'Subscribers', 'icon' => 'mail', 'route' => 'admin.subscribers.index', 'active' => 'admin.subscribers.*']],
            ],
            'Store' => [
                [Permission::Pages, ['label' => 'Pages', 'icon' => 'file', 'route' => 'admin.pages.index', 'active' => 'admin.pages.*']],
                [Permission::Messages, ['label' => 'Messages', 'icon' => 'bell', 'route' => 'admin.messages.index', 'active' => 'admin.messages.*', 'badge' => 'unreadMessages']],
                [Permission::Settings, ['label' => 'Settings', 'icon' => 'settings', 'route' => 'admin.settings.edit', 'active' => 'admin.settings.*']],
            ],
        ];

        return array_filter(array_map(
            fn (array $entries): array => array_values(array_map(
                fn (array $entry): array => $entry[1],
                array_filter($entries, fn (array $entry): bool => $user->hasPermission($entry[0])),
            )),
            $groups,
        ));
    }

    /** The first admin page the given person may open. */
    public static function homeRoute(User $user): string
    {
        foreach (self::for($user) as $entries) {
            foreach ($entries as $entry) {
                return $entry['route'] ?? $entry['children'][0]['route'];
            }
        }

        return 'admin.profile.edit';
    }
}
