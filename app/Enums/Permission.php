<?php

namespace App\Enums;

enum Permission: string
{
    case Dashboard = 'dashboard';
    case Orders = 'orders';
    case Products = 'products';
    case Inventory = 'inventory';
    case Vendors = 'vendors';
    case Categories = 'categories';
    case Reviews = 'reviews';
    case Coupons = 'coupons';
    case Banners = 'banners';
    case Subscribers = 'subscribers';
    case Pages = 'pages';
    case Messages = 'messages';
    case Chat = 'chat';
    case Menus = 'menus';
    case Users = 'users';
    case Settings = 'settings';

    public function label(): string
    {
        return match ($this) {
            self::Chat => 'Live chat',
            self::Vendors => 'Sellers',
            self::Menus => 'Header menu',
            self::Users => 'Users and customers',
            default => ucfirst($this->value),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Dashboard => 'See sales figures and charts',
            self::Orders => 'View orders, change status, print invoices',
            self::Products => 'Add, edit and delete products and stock',
            self::Inventory => 'Change stock, manage suppliers and purchases',
            self::Vendors => 'Approve sellers and their products, set commission, record payouts',
            self::Categories => 'Add, edit and delete categories',
            self::Reviews => 'Approve, hide and delete reviews',
            self::Coupons => 'Create and edit discount codes',
            self::Banners => 'Change the home page slider and banners',
            self::Subscribers => 'See and remove newsletter subscribers',
            self::Pages => 'Write and edit information pages',
            self::Messages => 'Read, answer and delete contact messages',
            self::Chat => 'Answer live chats and see who is on the site',
            self::Menus => 'Edit the header menu, sub menus and mega menus',
            self::Users => 'Add, edit and remove users with a lower role',
            self::Settings => 'Change store, delivery, payment and SEO settings',
        };
    }
}
