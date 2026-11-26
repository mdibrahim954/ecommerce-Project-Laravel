<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! User::query()->where('email', 'admin@nshop.test')->exists()) {
            User::factory()->superAdmin()->create(['name' => 'Shop Admin', 'email' => 'admin@nshop.test', 'phone' => '01700000001']);
        }

        if (! User::query()->where('email', 'customer@nshop.test')->exists()) {
            User::factory()->create(['name' => 'Nusrat Jahan', 'email' => 'customer@nshop.test', 'phone' => '01700000002']);
        }

        $this->call([ContentSeeder::class, CatalogSeeder::class, MenuSeeder::class, DemoSalesSeeder::class, DemoVendorSeeder::class]);
    }
}
