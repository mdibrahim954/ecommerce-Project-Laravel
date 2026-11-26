<?php

namespace Database\Factories;

use App\Models\ChatVisitor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ChatVisitor>
 */
class ChatVisitorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['token' => (string) Str::uuid(), 'device' => 'Chrome on Windows', 'page_url' => '/shop', 'page_title' => 'All products', 'last_seen_at' => now()];
    }
}
