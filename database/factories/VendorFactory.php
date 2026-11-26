<?php

namespace Database\Factories;

use App\Enums\VendorStatus;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true)).' Store';

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'phone' => '01712345678',
            'email' => fake()->safeEmail(),
            'district' => 'Dhaka',
            'address' => 'House 1, Road 1',
            'status' => VendorStatus::Approved,
            'payout_method' => 'bkash',
            'payout_account' => '01712345678',
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => VendorStatus::Pending, 'approved_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => VendorStatus::Suspended]);
    }
}
