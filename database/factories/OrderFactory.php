<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'NS'.fake()->unique()->numerify('###########'),
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '01712345678',
            'district' => 'Dhaka',
            'area' => 'Dhanmondi',
            'address' => 'House 1, Road 1',
            'subtotal' => 1000,
            'discount' => 0,
            'shipping' => 70,
            'total' => 1070,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => PaymentStatus::Unpaid,
            'status' => OrderStatus::Pending,
        ];
    }
}
