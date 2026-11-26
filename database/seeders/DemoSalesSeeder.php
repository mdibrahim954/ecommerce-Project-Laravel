<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DemoSalesSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::query()->exists()) {
            return;
        }

        mt_srand(2026);
        $names = ['Nusrat Jahan', 'Tanvir Ahmed', 'Farhana Islam', 'Rakib Hasan', 'Sadia Rahman', 'Imran Hossain', 'Mim Akter', 'Shafiq Rahman', 'Tasnim Sultana', 'Arif Chowdhury', 'Jannatul Ferdous', 'Mehedi Hasan'];
        $places = [['Dhaka', 'Dhanmondi'], ['Dhaka', 'Uttara'], ['Chattogram', 'Nasirabad'], ['Sylhet', 'Zindabazar'], ['Khulna', 'Sonadanga'], ['Rajshahi', 'Shaheb Bazar']];
        $products = Product::query()->with(['variants.values.attribute', 'images'])->get();

        $customers = collect($names)->map(fn (string $name, int $index): User => $index === 0
            ? User::query()->firstWhere('email', 'customer@nshop.test')
            : User::factory()->create([
                'name' => $name,
                'email' => str($name)->slug('.').'@example.com',
                'created_at' => now()->subDays(mt_rand(1, 110)),
            ]));

        foreach ($customers as $index => $customer) {
            Address::query()->create([
                'user_id' => $customer->id, 'label' => 'Home', 'name' => $customer->name, 'phone' => $customer->phone,
                'district' => $places[$index % 6][0], 'area' => $places[$index % 6][1], 'address' => 'House '.($index + 4).', Road '.($index + 2), 'is_default' => true,
            ]);
        }

        $dayOfYear = (int) now()->dayOfYear;

        for ($count = 0; $count < 130; $count++) {
            /** Skew order dates towards the present so the recent charts are not empty. */
            $daysAgo = (int) floor(($dayOfYear - 1) * (mt_rand(0, 1000) / 1000) ** 1.7);
            $this->createOrder($customers->random(), $products, $daysAgo, $count);
        }

        $comments = ['The fabric is soft and the fit is exactly as the size chart says.', 'Color matches the photos. Delivery took two days.', 'Good stitching for the price. I would buy it again.', 'Lovely on. I went one size up for a looser fit.'];

        foreach ($products->take(30) as $index => $product) {
            foreach ($customers->slice($index % 6, 3) as $customer) {
                Review::query()->create([
                    'product_id' => $product->id, 'user_id' => $customer->id, 'rating' => mt_rand(4, 5),
                    'body' => $comments[mt_rand(0, 3)], 'is_approved' => mt_rand(1, 12) > 1,
                ]);
            }
        }

        foreach ($customers->take(6) as $customer) {
            Subscriber::query()->create(['email' => $customer->email]);
        }

        ContactMessage::query()->create(['name' => 'Sadia Rahman', 'email' => 'sadia.rahman@example.com', 'phone' => '01712345678', 'subject' => 'Size exchange', 'message' => 'I ordered a medium but need a large. Can I exchange it at the Dhanmondi store?']);
        ContactMessage::query()->create(['name' => 'Arif Chowdhury', 'email' => 'arif.chowdhury@example.com', 'subject' => 'Bulk order', 'message' => 'We need 60 plain white tees for an event in December. Do you offer a bulk price?']);
    }

    /** @param Collection<int, Product> $products */
    private function createOrder(User $customer, Collection $products, int $daysAgo, int $count): void
    {
        $createdAt = now()->subDays($daysAgo)->subMinutes(mt_rand(0, 600));

        if ($createdAt->year < now()->year) {
            $createdAt = now()->startOfYear()->addHours(10);
        }

        $status = match (true) {
            $daysAgo < 2 => [OrderStatus::Pending, OrderStatus::Pending, OrderStatus::Confirmed][mt_rand(0, 2)],
            $daysAgo < 6 => [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped][mt_rand(0, 2)],
            default => mt_rand(1, 10) === 1 ? OrderStatus::Cancelled : OrderStatus::Delivered,
        };
        $method = PaymentMethod::cases()[[0, 0, 0, 1, 2][mt_rand(0, 4)]];
        $isPaid = $status === OrderStatus::Delivered || ($method->needsTransactionId() && $status !== OrderStatus::Pending);
        $address = $customer->addresses()->first();
        $chosen = $products->random(mt_rand(1, 3));
        $lines = $chosen->map(fn (Product $product): array => ['product' => $product, 'variant' => $product->variants->random(), 'quantity' => mt_rand(1, 2)]);
        $subtotal = (int) $lines->sum(fn (array $line): int => $line['variant']->currentPrice() * $line['quantity']);
        $shipping = $subtotal >= 1499 ? 0 : ($address->district === 'Dhaka' ? 70 : 130);

        $order = new Order([
            'number' => 'NS'.$createdAt->format('ymd').sprintf('%05d', $count + 1),
            'user_id' => $customer->id, 'customer_name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone,
            'district' => $address->district, 'area' => $address->area, 'address' => $address->address,
            'subtotal' => $subtotal, 'discount' => 0, 'shipping' => $shipping, 'total' => $subtotal + $shipping,
            'payment_method' => $method, 'payment_status' => $isPaid ? PaymentStatus::Paid : PaymentStatus::Unpaid,
            'transaction_id' => $method->needsTransactionId() ? 'TX'.mt_rand(10000000, 99999999) : null,
            'status' => $status,
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        foreach ($lines as $line) {
            $order->items()->create([
                'product_id' => $line['product']->id, 'product_variant_id' => $line['variant']->id, 'product_name' => $line['product']->name,
                'sku' => $line['variant']->sku, 'options' => $line['variant']->values->map(fn ($value): array => ['name' => $value->attribute->name, 'value' => $value->name])->all(),
                'image' => $line['product']->images->first()?->path, 'price' => $line['variant']->currentPrice(),
                'quantity' => $line['quantity'], 'total' => $line['variant']->currentPrice() * $line['quantity'],
            ]);

            if ($status->holdsStock()) {
                Product::query()->whereKey($line['product']->id)->increment('sold_count', $line['quantity']);
            }
        }

        $order->histories()->create(['status' => OrderStatus::Pending, 'note' => 'Order placed', 'created_at' => $createdAt]);

        if ($status !== OrderStatus::Pending) {
            $order->histories()->create(['status' => $status]);
        }
    }
}
