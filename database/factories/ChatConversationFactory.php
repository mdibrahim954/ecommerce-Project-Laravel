<?php

namespace Database\Factories;

use App\Models\ChatConversation;
use App\Models\ChatVisitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatConversation>
 */
class ChatConversationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['chat_visitor_id' => ChatVisitor::factory(), 'name' => fake()->name(), 'status' => 'open', 'last_message_at' => now()];
    }

    public function closed(): static
    {
        return $this->state(['status' => 'closed', 'closed_at' => now()]);
    }
}
