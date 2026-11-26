<?php

namespace Database\Seeders;

use App\Enums\VendorStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ProductVariationService;
use Illuminate\Database\Seeder;

class DemoVendorSeeder extends Seeder
{
    /** One example seller with a few products; does nothing once a seller exists. */
    public function run(): void
    {
        $category = Category::query()->firstWhere('slug', 'bags');

        if (Vendor::query()->exists() || $category === null) {
            return;
        }

        $owner = User::query()->firstWhere('email', 'seller@nshop.test')
            ?? User::factory()->create(['name' => 'Karim Leather', 'email' => 'seller@nshop.test', 'phone' => '01700000003']);

        $vendor = Vendor::query()->create([
            'user_id' => $owner->id, 'name' => 'Dhaka Leather Works', 'slug' => Vendor::uniqueSlug('Dhaka Leather Works'), 'phone' => '01700000003', 'email' => 'seller@nshop.test',
            'district' => 'Dhaka', 'address' => 'Hazaribagh, Dhaka', 'payout_method' => 'bkash', 'payout_account' => '01700000003',
            'description' => 'Hand-stitched leather goods from a small workshop in Hazaribagh.',
        ]);
        $vendor->forceFill(['status' => VendorStatus::Approved, 'approved_at' => now()])->save();

        $color = ProductAttribute::query()->firstWhere(['product_id' => null, 'slug' => 'color']);

        foreach ([
            ['Workshop Tote', 'DLW-1', 4290, 3490, '1571254165288-99dd71f0e352', 'A roomy tote cut from a single hide.'],
            ['Evening Clutch', 'DLW-2', 1890, null, '1713425885188-f1daa057691f', 'A slim clutch with a hidden snap.'],
            ['Card Holder', 'DLW-3', 790, null, '1614330315526-166f2d71e544', 'Four slots and a fold for notes.'],
        ] as [$name, $sku, $price, $sale, $image, $blurb]) {
            $product = new Product(['category_id' => $category->id, 'type' => $color ? 'variable' : 'simple', 'name' => $name, 'slug' => Product::uniqueSlug($name), 'sku' => $sku, 'short_description' => $blurb, 'description' => $blurb, 'fabric' => 'Full-grain leather', 'price' => $price, 'sale_price' => $sale, 'is_active' => true, 'is_new' => true]);
            $product->forceFill(['vendor_id' => $vendor->id])->save();
            $product->images()->create(['path' => "https://images.unsplash.com/photo-{$image}", 'sort_order' => 0]);

            app(ProductVariationService::class)->save(
                $product,
                $color ? [['key' => 'c', 'id' => $color->id, 'values' => ['Brown', 'Black'], 'is_variation' => true]] : [],
                [['key' => 'a', 'options' => ['c' => 'Brown'], 'stock' => 12], ['key' => 'b', 'options' => ['c' => 'Black'], 'stock' => 4]],
                ['stock' => 12],
            );
        }
    }
}
