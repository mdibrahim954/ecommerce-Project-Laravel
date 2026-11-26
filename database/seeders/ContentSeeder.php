<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Coupon;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put(Setting::DEFAULTS);

        $photo = fn (string $id): string => "https://images.unsplash.com/photo-{$id}";

        $banners = [
            ['hero', 'Winter, layered well', 'Knits, coats and jackets for the cold weeks', '1548575170-2185a9de6f04', '/category/winter', 'Shop winter'],
            ['hero', 'The after-dark edit', 'Tailoring and leather for evening plans', '1760337741510-1a4661e036fa', '/new-in', 'See what is new'],
            ['hero', 'Festive reds', 'Sarees and salwar sets for the wedding season', '1618901185975-d59f7091bcfe', '/category/women', 'Shop women'],
            ['promo', 'Kurtis', 'Printed and embroidered, from ৳1,290', '1745313452052-0e4e341f326c', '/category/kurtis', 'Shop kurtis'],
            ['promo', 'Panjabi and shirts', 'Crisp cotton for work and weekends', '1620012253295-c15cc3e65df4', '/category/mens-shirts', 'Shop shirts'],
            ['look', 'Rose printed co-ord', null, '1768033976371-0e4ef195dfa2', '/product/rose-printed-co-ord', null],
            ['look', 'Camel wrap coat', null, '1539533113208-f6df8cc8b543', '/product/camel-wrap-coat', null],
            ['look', 'Scarlet festive kurta', null, '1759840278478-826c0d0f110e', '/product/scarlet-festive-kurta', null],
            ['look', 'Rust suede jacket', null, '1617114919297-3c8ddb01f599', '/product/rust-suede-jacket', null],
            ['look', 'Sky blue formal shirt', null, '1624835567150-0c530a20d8cc', '/product/sky-blue-formal-shirt', null],
            ['look', 'Red tiered frock', null, '1578897366846-358bb1c2412a', '/product/red-tiered-frock', null],
        ];

        foreach ($banners as $order => [$position, $title, $subtitle, $image, $link, $button]) {
            Banner::query()->updateOrCreate(['position' => $position, 'title' => $title], [
                'subtitle' => $subtitle,
                'image' => $photo($image),
                'link' => $link,
                'button_text' => $button,
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }

        $pages = [
            ['About us', 'information', "NShop makes everyday clothing in Bangladesh for women, men and kids.\n\nEvery piece is cut and stitched in our own workshop in Gazipur, checked by hand, and sent straight to you. Working this way keeps prices fair and lets us bring out new styles every week."],
            ["FAQ's", 'information', "## How long does delivery take?\nOne to two days inside Dhaka, and three to five days everywhere else.\n\n## Can I pay cash?\nYes. Cash on delivery is available in all 64 districts. You can also pay by bKash or Nagad at checkout.\n\n## How do I choose a size?\nOpen the size chart on any product page. All measurements are in inches.\n\n## Can I change my order?\nYou can cancel from your account until we start preparing it. Call us if you need to change something else."],
            ['Returns and exchange', 'information', "You can exchange any unworn item within 7 days of delivery. Keep the tags on and bring the invoice.\n\nIf something arrives damaged or wrong, tell us within 48 hours and we will collect it free of charge.\n\nInnerwear and items marked final sale cannot be returned."],
            ['Privacy policy', 'more', "We collect the details needed to deliver your order: your name, phone number, email and address.\n\nWe share them only with the courier who delivers your parcel. We never sell your information.\n\nTo see or delete the information we hold about you, email us from the address on your account."],
            ['Terms and conditions', 'more', "By placing an order you confirm that your delivery details are correct and that you are able to receive the parcel.\n\nPrices include VAT. Product colors can look slightly different from screen to screen.\n\nWe may cancel an order when an item is out of stock. Any payment made is refunded in full."],
            ['Find store', 'more', "## Dhanmondi\nHouse 12, Road 5, Dhanmondi, Dhaka 1205\nOpen daily, 10 am to 9 pm\n\n## Uttara\nSector 7, Rabindra Sarani, Uttara, Dhaka 1230\nOpen daily, 10 am to 9 pm"],
        ];

        foreach ($pages as $order => [$title, $group, $body]) {
            Page::query()->updateOrCreate(['title' => $title], [
                'slug' => Page::query()->firstWhere('title', $title)->slug ?? Page::uniqueSlug($title),
                'body' => $body,
                'footer_group' => $group,
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }

        Coupon::query()->firstOrCreate(['code' => 'WELCOME10'], ['type' => 'percent', 'value' => 10, 'min_order' => 1000, 'max_discount' => 500]);
        Coupon::query()->firstOrCreate(['code' => 'WINTER200'], ['type' => 'fixed', 'value' => 200, 'min_order' => 2500]);
    }
}
