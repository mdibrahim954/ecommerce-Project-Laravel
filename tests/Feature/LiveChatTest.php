<?php

namespace Tests\Feature;

use App\Enums\ChatSender;
use App\Mail\ChatReplyMail;
use App\Mail\ContactReplyMail;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatVisitor;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LiveChatTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->moderator = User::factory()->moderator()->create(['name' => 'Rahim Uddin', 'chat_seen_at' => now()]);
    }

    /** Use the browser of the given visitor, signed out. */
    private function browserOf(ChatVisitor $visitor): static
    {
        auth()->forgetGuards();
        $this->app['session']->flush();

        return $this->withCredentials()->withCookie(ChatService::COOKIE, $visitor->token);
    }

    /** @param array<string, mixed> $data */
    private function write(array $data = []): TestResponse
    {
        return $this->postJson('/chat/messages', ['name' => 'Sadia', 'body' => 'Hello there', ...$data]);
    }

    public function test_visits_are_recorded_without_query_strings(): void
    {
        $response = $this->postJson('/chat/visit', ['url' => 'http://nshop.test/search?q=secret', 'title' => 'Search', 'referrer' => 'https://google.com/x?y', 'is_new_page' => true])
            ->assertOk()->assertJson(['enabled' => true, 'online' => true, 'unread' => 0]);

        $response->assertCookie(ChatService::COOKIE);
        $visitor = ChatVisitor::query()->first();
        $this->assertSame(['/search', 'google.com', 1], [$visitor->page_url, $visitor->referrer, $visitor->page_views]);
    }

    public function test_guest_can_chat_and_moderator_can_reply(): void
    {
        $this->write(['name' => ''])->assertJsonValidationErrors('name');
        $this->write()->assertOk()->assertJsonPath('messages.0.body', 'Hello there');
        $conversation = ChatConversation::query()->first();

        $this->actingAs($this->moderator)->getJson("/admin/chat/poll?conversation={$conversation->id}&seen=1")
            ->assertOk()->assertJsonPath('conversations.0.name', 'Sadia')->assertJsonPath('thread.messages.0.body', 'Hello there');
        $this->postJson("/admin/chat/{$conversation->id}/messages", ['body' => 'How can I help?'])->assertOk();
        $this->assertSame($this->moderator->id, $conversation->refresh()->assigned_to);

        $state = $this->browserOf($conversation->visitor)->getJson('/chat/state?after=0&seen=1')->assertOk();
        $this->assertSame(['Hello there', 'Rahim joined the chat', 'How can I help?'], array_column($state->json('messages'), 'body'));
        $state->assertJsonPath('conversation.agent', 'Rahim')->assertJsonPath('messages.2.name', 'Rahim');
        $this->assertSame(0, $conversation->unreadFromStaff()->count());
    }

    public function test_visitors_must_leave_contact_details_when_everyone_is_away(): void
    {
        $this->moderator->forceFill(['is_chat_away' => true])->save();

        $this->write()->assertJsonValidationErrors('email');
        $this->write(['phone' => '01712345678'])->assertOk()->assertJsonPath('online', false);
    }

    public function test_one_visitor_never_sees_another_visitors_chat(): void
    {
        $mine = ChatConversation::factory()->create();
        ChatMessage::factory()->for($mine, 'conversation')->create(['body' => 'Private words']);
        $other = ChatVisitor::factory()->create();

        $this->browserOf($other)->getJson('/chat/state?conversation='.$mine->id)->assertOk()->assertJsonPath('conversation', null)->assertDontSee('Private words');
        $this->browserOf($mine->visitor)->getJson('/chat/state')->assertSee('Private words');
    }

    public function test_customer_chat_is_not_left_behind_on_a_shared_computer(): void
    {
        $customer = User::factory()->create();
        $visitor = ChatVisitor::factory()->create(['user_id' => $customer->id]);
        ChatMessage::factory()->for(ChatConversation::factory()->for($visitor, 'visitor')->create(['user_id' => $customer->id]), 'conversation')->create(['body' => 'My address']);

        $this->browserOf($visitor)->getJson('/chat/state')->assertJsonPath('conversation', null);
        $this->actingAs(User::factory()->create())->getJson('/chat/state')->assertJsonPath('conversation', null);
        $this->actingAs($customer)->getJson('/chat/state')->assertSee('My address');
    }

    public function test_guest_chat_follows_the_customer_after_sign_in(): void
    {
        $visitor = ChatVisitor::factory()->create();
        $conversation = ChatConversation::factory()->for($visitor, 'visitor')->create();
        $customer = User::factory()->create();

        $this->browserOf($visitor)->actingAs($customer)->getJson('/chat/state')->assertJsonPath('conversation.id', $conversation->id);
        $this->assertSame($customer->id, $conversation->refresh()->user_id);
    }

    public function test_private_notes_stay_with_staff(): void
    {
        $conversation = ChatConversation::factory()->create();
        $this->actingAs($this->moderator)->postJson("/admin/chat/{$conversation->id}/messages", ['body' => 'Difficult customer', 'note' => true])->assertOk()->assertSee('Difficult customer');

        $this->assertNull($conversation->refresh()->assigned_to);
        $this->browserOf($conversation->visitor)->getJson('/chat/state')->assertDontSee('Difficult customer');
    }

    public function test_photos_are_private_to_the_chat(): void
    {
        $this->write(['body' => null, 'image' => UploadedFile::fake()->image('size.jpg')])->assertOk();
        $message = ChatMessage::query()->whereNotNull('attachment')->first();
        Storage::disk('local')->assertExists($message->attachment);

        $this->browserOf($message->conversation->visitor)->get("/chat/attachments/{$message->id}")->assertOk();
        $this->browserOf(ChatVisitor::factory()->create())->get("/chat/attachments/{$message->id}")->assertNotFound();
        $this->get("/admin/chat/attachments/{$message->id}")->assertRedirect(route('login'));
        $this->actingAs($this->moderator)->get("/admin/chat/attachments/{$message->id}")->assertOk();

        $this->write(['image' => UploadedFile::fake()->create('virus.exe', 10)])->assertJsonValidationErrors('image');
    }

    public function test_chat_can_be_closed_rated_and_reopened(): void
    {
        $conversation = ChatConversation::factory()->create();
        $this->browserOf($conversation->visitor);

        $this->postJson('/chat/rate', ['rating' => 5])->assertNotFound();
        $this->postJson('/chat/close')->assertOk()->assertJsonPath('conversation.open', false);
        $this->postJson('/chat/rate', ['rating' => 9])->assertJsonValidationErrors('rating');
        $this->postJson('/chat/rate', ['rating' => 5])->assertOk();
        $this->assertSame(5, $conversation->refresh()->rating);

        $this->write(['body' => 'One more thing'])->assertOk()->assertJsonPath('conversation.open', true);
        $this->assertSame(1, ChatConversation::query()->count());
    }

    public function test_blocked_visitors_cannot_write(): void
    {
        $conversation = ChatConversation::factory()->create();
        $this->actingAs($this->moderator)->patchJson("/admin/chat/{$conversation->id}/block", ['blocked' => true])->assertOk()->assertJsonPath('visitor.blocked', true);

        $this->browserOf($conversation->visitor);
        $this->write()->assertForbidden();
        $this->getJson('/chat/state')->assertJsonPath('conversation', null);
        $this->postJson('/chat/visit', ['url' => '/'])->assertJsonPath('enabled', false);
    }

    public function test_a_blocked_customer_stays_blocked_in_another_browser(): void
    {
        $customer = User::factory()->create();
        $blocked = ChatVisitor::factory()->create(['user_id' => $customer->id, 'is_blocked' => true]);
        ChatConversation::factory()->for($blocked, 'visitor')->create(['user_id' => $customer->id]);

        $this->actingAs($customer)->postJson('/chat/messages', ['body' => 'Hi'])->assertForbidden();
    }

    public function test_staff_can_assign_close_and_edit_a_chat(): void
    {
        $conversation = ChatConversation::factory()->create();
        $author = User::factory()->author()->create();
        $colleague = User::factory()->admin()->create();
        $this->actingAs($this->moderator);

        $this->patchJson("/admin/chat/{$conversation->id}", ['assigned_to' => $author->id])->assertJsonValidationErrors('assigned_to');
        $this->patchJson("/admin/chat/{$conversation->id}", ['assigned_to' => $colleague->id])->assertOk();
        $this->patchJson("/admin/chat/{$conversation->id}", ['name' => 'Real Name', 'email' => 'real@example.com'])->assertOk()->assertJsonPath('name', 'Real Name');
        $this->patchJson("/admin/chat/{$conversation->id}", ['status' => 'closed'])->assertOk()->assertJsonPath('open', false);
        $this->getJson('/admin/chat/poll?filter=closed')->assertJsonCount(1, 'conversations')->assertJsonPath('counts.open', 0);
        $this->assertSame($colleague->id, $conversation->refresh()->assigned_to);
    }

    public function test_only_admins_can_delete_chats(): void
    {
        $conversation = ChatConversation::factory()->create();

        $this->actingAs($this->moderator)->delete("/admin/chat/{$conversation->id}")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->delete("/admin/chat/{$conversation->id}")->assertRedirect(route('admin.chat.index'));
        $this->assertModelMissing($conversation);
    }

    public function test_staff_can_start_a_chat_with_somebody_browsing(): void
    {
        $visitor = ChatVisitor::factory()->create();
        ChatVisitor::factory()->create(['last_seen_at' => now()->subHour()]);

        $this->actingAs($this->moderator)->getJson('/admin/chat/visitors')->assertOk()->assertJsonCount(1, 'visitors');
        $this->post("/admin/chat/visitors/{$visitor->id}", ['body' => 'Need help?'])->assertRedirect();

        $this->browserOf($visitor)->postJson('/chat/visit', ['url' => '/'])->assertJsonPath('unread', 1);
    }

    public function test_absent_visitors_are_emailed_once(): void
    {
        Mail::fake();
        $conversation = ChatConversation::factory()->for(ChatVisitor::factory()->create(['last_seen_at' => now()->subHour()]), 'visitor')->create(['email' => 'sadia@example.com']);

        $this->actingAs($this->moderator);
        $this->postJson("/admin/chat/{$conversation->id}/messages", ['body' => 'One']);
        $this->postJson("/admin/chat/{$conversation->id}/messages", ['body' => 'Two']);

        Mail::assertSent(ChatReplyMail::class, fn (ChatReplyMail $mail): bool => $mail->reply->body === 'One');
        Mail::assertNotSent(ChatReplyMail::class, fn (ChatReplyMail $mail): bool => $mail->reply->body === 'Two');
    }

    public function test_chat_is_closed_to_people_without_the_permission(): void
    {
        $conversation = ChatConversation::factory()->create();

        foreach ([User::factory()->create(), User::factory()->author()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/admin/chat')->assertForbidden();
            $this->getJson('/admin/chat/poll')->assertForbidden();
            $this->postJson("/admin/chat/{$conversation->id}/messages", ['body' => 'x'])->assertForbidden();
        }
    }

    public function test_every_chat_page_opens(): void
    {
        $conversation = ChatConversation::factory()->create(['assigned_to' => $this->moderator->id, 'first_replied_at' => now(), 'rating' => 4]);
        $customer = User::factory()->create();
        ChatMessage::factory()->fromStaff()->create(['user_id' => $this->moderator->id]);
        $conversation->update(['user_id' => $customer->id]);
        $this->actingAs($this->moderator);

        foreach (['', "/{$conversation->id}", '/visitors', '/replies', '/team'] as $url) {
            $this->get('/admin/chat'.$url)->assertOk();
        }

        $this->getJson("/admin/chat/poll?conversation={$conversation->id}")->assertOk()->assertJsonPath('thread.customer.orders', 0);
        $this->get('/admin/chat/team')->assertSee('Rahim Uddin')->assertSee('Available');
        $this->get('/')->assertSee('Chat with us');
    }

    public function test_summary_counts_waiting_chats_and_marks_staff_present(): void
    {
        $this->moderator->forceFill(['chat_seen_at' => null])->save();
        ChatMessage::factory()->count(2)->create();

        $this->actingAs($this->moderator)->getJson('/admin/chat/summary')->assertOk()->assertJsonPath('unread', 2);
        $this->assertTrue(app(ChatService::class)->isStaffOnline());
        $this->postJson('/admin/chat/availability', ['away' => true])->assertJsonPath('away', true);
        $this->assertFalse(app(ChatService::class)->isStaffOnline());
    }

    public function test_quick_replies_can_be_managed(): void
    {
        $this->actingAs($this->moderator)->post('/admin/chat/replies', ['shortcut' => '/Hours', 'body' => '10 to 9'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('canned_replies', ['shortcut' => 'hours']);
        $this->post('/admin/chat/replies', ['shortcut' => 'hours', 'body' => 'x'])->assertSessionHasErrors('shortcut');
    }

    public function test_chat_can_be_switched_off(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->put('/admin/settings', [...Setting::DEFAULTS, 'chat_enabled' => '0'])->assertSessionHasNoErrors();

        $this->get('/')->assertDontSee('Live chat');
        $this->write()->assertNotFound();
    }

    public function test_contact_messages_can_be_answered(): void
    {
        Mail::fake();
        $message = ContactMessage::query()->create(['name' => 'Arif', 'email' => 'arif@example.com', 'subject' => 'Bulk', 'message' => 'Price?']);

        $this->actingAs($this->moderator)->post("/admin/messages/{$message->id}/reply", ['reply' => 'Yes, 10% off.']);

        Mail::assertSent(ContactReplyMail::class, fn ($mail): bool => $mail->hasTo('arif@example.com'));
        $this->assertSame([$this->moderator->id, 'Yes, 10% off.'], [$message->refresh()->replied_by, $message->reply]);
        $this->get("/admin/messages/{$message->id}")->assertOk()->assertSee('Yes, 10% off.');
    }

    public function test_system_messages_are_never_unread(): void
    {
        $conversation = ChatConversation::factory()->create();
        app(ChatService::class)->system($conversation, 'Chat reopened');

        $this->assertSame(1, $conversation->messages()->where('sender', ChatSender::System)->whereNotNull('read_at')->count());
    }
}
