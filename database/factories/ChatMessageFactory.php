<?php

namespace Database\Factories;

use App\Enums\ChatSender;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatMessage>
 */
class ChatMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['chat_conversation_id' => ChatConversation::factory(), 'sender' => ChatSender::Visitor, 'body' => fake()->sentence()];
    }

    public function fromStaff(): static
    {
        return $this->state(['sender' => ChatSender::Staff]);
    }

    public function note(): static
    {
        return $this->state(['sender' => ChatSender::Note]);
    }
}
