<?php

namespace App\Support;

class VendorNavigation
{
    /** @return array<string, list<array<string, mixed>>> */
    public static function items(): array
    {
        return [
            'Selling' => [
                ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'vendor.dashboard', 'active' => 'vendor.dashboard'],
                ['label' => 'Orders', 'icon' => 'cart', 'route' => 'vendor.orders.index', 'active' => 'vendor.orders.*', 'badge' => 'vendorOrders'],
                ['label' => 'Products', 'icon' => 'package', 'children' => [
                    ['label' => 'All products', 'route' => 'vendor.products.index', 'active' => ['vendor.products.index', 'vendor.products.edit']],
                    ['label' => 'Add product', 'route' => 'vendor.products.create', 'active' => 'vendor.products.create'],
                ]],
                ['label' => 'Inventory', 'icon' => 'layers', 'children' => [
                    ['label' => 'Stock', 'route' => 'vendor.inventory.index', 'active' => 'vendor.inventory.index'],
                    ['label' => 'History', 'route' => 'vendor.inventory.history', 'active' => 'vendor.inventory.history'],
                ]],
                ['label' => 'Reviews', 'icon' => 'star', 'route' => 'vendor.reviews', 'active' => 'vendor.reviews'],
            ],
            'Money and store' => [
                ['label' => 'Earnings', 'icon' => 'tag', 'route' => 'vendor.earnings', 'active' => 'vendor.earnings'],
                ['label' => 'Store settings', 'icon' => 'settings', 'route' => 'vendor.store.edit', 'active' => 'vendor.store.edit'],
            ],
        ];
    }
}
