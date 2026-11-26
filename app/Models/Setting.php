<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /** Fallback values for every setting the shop understands. */
    public const array DEFAULTS = [
        'store_name' => 'NShop',
        'tagline' => 'Everyday fashion, made in Bangladesh',
        'announcement' => 'Free delivery nationwide on orders over ৳1,499',
        'announcement_link' => '/shop',
        'phone' => '+880 1700-000000',
        'email' => 'care@nshop.test',
        'address' => 'House 12, Road 5, Dhanmondi, Dhaka 1205',
        'whatsapp' => '8801700000000',
        'facebook' => 'https://facebook.com',
        'instagram' => 'https://instagram.com',
        'youtube' => 'https://youtube.com',
        'tiktok' => '',
        'shipping_inside' => '70',
        'shipping_outside' => '130',
        'free_shipping_min' => '1499',
        'inside_district' => 'Dhaka',
        'bkash_number' => '01700-000000',
        'nagad_number' => '01700-000000',
        'monthly_target' => '500000',
        'low_stock_level' => '5',
        'meta_title' => '',
        'meta_description' => 'Shop kurtis, sarees, shirts, winter wear, kids clothing and bags online. Cash on delivery in all 64 districts and free delivery over ৳1,499.',
        'marketplace_enabled' => '1',
        'default_commission' => '10',
        'min_payout' => '500',
        'vendor_auto_approve' => '0',
        'vendor_product_auto_approve' => '0',
        'chat_enabled' => '1',
        'chat_title' => 'Chat with us',
        'chat_welcome' => 'Hello! Ask us about sizes, delivery or your order.',
        'chat_offline' => 'We are away right now. Leave a message and we will reply as soon as we are back.',
        'google_verification' => '',
        'bing_verification' => '',
        'google_analytics_id' => '',
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /** @return array<string, string|null> */
    public static function values(): array
    {
        $stored = Cache::rememberForever('settings', fn (): array => static::query()->pluck('value', 'key')->all());

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function get(string $key): ?string
    {
        return static::values()[$key] ?? null;
    }

    /** @param array<string, string|null> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget('settings');
    }
}
