<?php

namespace App\Services;

use App\Enums\ChatSender;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Mail\ChatReplyMail;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatVisitor;
use App\Models\RolePermission;
use App\Models\User;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ChatService
{
    public const string COOKIE = 'chat_visitor';

    /** Staff count as available this long after their last admin request. */
    private const int STAFF_ONLINE_SECONDS = 75;

    private const int TYPING_SECONDS = 6;

    public function isEnabled(): bool
    {
        return setting('chat_enabled') === '1';
    }

    /** Whether somebody who can answer is at their desk. */
    public function isStaffOnline(): bool
    {
        return $this->agents()
            ->where('is_chat_away', false)
            ->where('chat_seen_at', '>', now()->subSeconds(self::STAFF_ONLINE_SECONDS))
            ->exists();
    }

    /**
     * Active accounts that may answer chats.
     *
     * @return Builder<User>
     */
    public function agents(): Builder
    {
        $roles = collect(UserRole::cases())
            ->filter(fn (UserRole $role): bool => $role === UserRole::SuperAdmin || RolePermission::allows($role, Permission::Chat))
            ->map(fn (UserRole $role): string => $role->value);

        return User::query()->where('is_active', true)->whereIn('role', $roles);
    }

    public function isAgentOnline(User $agent): bool
    {
        return ! $agent->is_chat_away && $agent->chat_seen_at !== null && $agent->chat_seen_at->gt(now()->subSeconds(self::STAFF_ONLINE_SECONDS));
    }

    /** The visitor behind this browser; a record that belongs to another account is never handed over. */
    public function visitor(Request $request): ?ChatVisitor
    {
        $token = $request->cookie(self::COOKIE);
        $visitor = is_string($token) && $token !== '' ? ChatVisitor::query()->firstWhere('token', $token) : null;

        if ($visitor === null || ($visitor->user_id !== null && $visitor->user_id !== Auth::id())) {
            return null;
        }

        if ($visitor->user_id === null && Auth::check()) {
            $visitor->update(['user_id' => Auth::id()]);
            $visitor->conversations()->whereNull('user_id')->update(['user_id' => Auth::id()]);
        }

        return $visitor;
    }

    public function visitorOrCreate(Request $request): ChatVisitor
    {
        if ($visitor = $this->visitor($request)) {
            return $visitor;
        }

        $visitor = ChatVisitor::query()->create([
            'token' => (string) Str::uuid(),
            'user_id' => Auth::id(),
            'ip_address' => $request->ip(),
            'device' => $this->device((string) $request->userAgent()),
            'last_seen_at' => now(),
        ]);

        Cookie::queue(self::COOKIE, $visitor->token, 60 * 24 * 180);

        return $visitor;
    }

    /** Signed-in customers keep their chat on every device; guests keep it in their browser. */
    public function conversationOf(?ChatVisitor $visitor): ?ChatConversation
    {
        if (Auth::check()) {
            return ChatConversation::query()->where('user_id', Auth::id())->latest('id')->first();
        }

        return $visitor?->conversations()->latest('id')->first();
    }

    /**
     * @param  array{name: string, email?: ?string, phone?: ?string}  $details
     */
    public function start(ChatVisitor $visitor, array $details): ChatConversation
    {
        return $visitor->conversations()->create([
            'user_id' => $visitor->user_id,
            'name' => $details['name'],
            'email' => $details['email'] ?? null,
            'phone' => $details['phone'] ?? null,
            'last_message_at' => now(),
        ]);
    }

    public function fromVisitor(ChatConversation $conversation, ?string $body, ?UploadedFile $file = null): ChatMessage
    {
        if (! $conversation->isOpen()) {
            $conversation->update(['status' => 'open', 'closed_at' => null, 'rating' => null]);
            $this->system($conversation, 'Chat reopened');
        }

        $conversation->unreadFromStaff()->update(['read_at' => now()]);

        return $this->add($conversation, ChatSender::Visitor, $body, null, $file, ['visitor_typing_at' => null]);
    }

    public function fromStaff(ChatConversation $conversation, User $agent, ?string $body, ?UploadedFile $file = null): ChatMessage
    {
        if ($conversation->assigned_to === null) {
            $conversation->update(['assigned_to' => $agent->id]);
            $this->system($conversation, "{$this->shortName($agent)} joined the chat");
        }

        $conversation->unreadFromVisitor()->update(['read_at' => now()]);

        $message = $this->add($conversation, ChatSender::Staff, $body, $agent, $file, [
            'staff_typing_at' => null,
            'first_replied_at' => $conversation->first_replied_at ?? now(),
        ]);

        $this->emailAbsentVisitor($conversation, $message);

        return $message;
    }

    public function note(ChatConversation $conversation, User $agent, string $body): ChatMessage
    {
        return $conversation->messages()->create(['sender' => ChatSender::Note, 'user_id' => $agent->id, 'sender_name' => $agent->name, 'body' => $body, 'read_at' => now()]);
    }

    public function system(ChatConversation $conversation, string $body): ChatMessage
    {
        return $conversation->messages()->create(['sender' => ChatSender::System, 'body' => $body, 'read_at' => now()]);
    }

    public function close(ChatConversation $conversation, string $by): void
    {
        if ($conversation->isOpen()) {
            $conversation->update(['status' => 'closed', 'closed_at' => now()]);
            $this->system($conversation, "{$by} ended the chat");
        }
    }

    /** @return Collection<int, ChatMessage> */
    public function messagesAfter(ChatConversation $conversation, int $after, bool $forStaff): Collection
    {
        return $conversation->messages()
            ->where('id', '>', $after)
            ->when(! $forStaff, fn (Builder $query) => $query->where('sender', '!=', ChatSender::Note))
            ->latest('id')
            ->limit(200)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * @return array{id: int, sender: string, name: ?string, body: ?string, image: ?string, at: string}
     */
    public function present(ChatMessage $message, bool $forStaff): array
    {
        return [
            'id' => $message->id,
            'sender' => $message->sender->value,
            'name' => $message->sender === ChatSender::Staff && ! $forStaff ? Str::before((string) $message->sender_name, ' ') : $message->sender_name,
            'body' => $message->body,
            'image' => $message->attachment === null ? null : route($forStaff ? 'admin.chat.attachment' : 'chat.attachment', $message),
            'at' => $message->created_at->toIso8601String(),
        ];
    }

    public function isTyping(?\DateTimeInterface $at): bool
    {
        return $at !== null && $at->getTimestamp() > now()->getTimestamp() - self::TYPING_SECONDS;
    }

    public function shortName(User $user): string
    {
        return Str::before($user->name, ' ');
    }

    public function device(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Browser',
        };
        $system = match (true) {
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS') => 'Mac',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'unknown device',
        };

        return "{$browser} on {$system}";
    }

    /** @param array<string, mixed> $conversationChanges */
    private function add(ChatConversation $conversation, ChatSender $sender, ?string $body, ?User $user, ?UploadedFile $file, array $conversationChanges): ChatMessage
    {
        $message = $conversation->messages()->create([
            'sender' => $sender,
            'user_id' => $user?->id,
            'sender_name' => $user->name ?? $conversation->name,
            'body' => $body,
            'attachment' => $file ? Media::store($file, 'chat', 1600, 'local') : null,
        ]);

        $conversation->update([
            ...$conversationChanges,
            'last_message_at' => now(),
            'preview' => Str::limit(($sender === ChatSender::Staff ? 'Staff: ' : '').(filled($body) ? Str::squish($body) : 'Photo'), 100),
        ]);

        return $message;
    }

    /** Let visitors who left know about an answer, at most once every 15 minutes. */
    private function emailAbsentVisitor(ChatConversation $conversation, ChatMessage $message): void
    {
        if ($conversation->email === null || $conversation->visitor->isOnline() || ! Cache::add("chat-email-{$conversation->id}", true, now()->addMinutes(15))) {
            return;
        }

        defer(static fn () => rescue(static fn () => Mail::to($conversation->email)->send(new ChatReplyMail($conversation, $message))));
    }
}
