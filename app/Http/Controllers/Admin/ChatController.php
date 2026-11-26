<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChatSender;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CannedReply;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatVisitor;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index(Request $request, ?ChatConversation $conversation = null): View
    {
        return view('admin.chat.index', [
            'selected' => $conversation?->id,
            'isAway' => $request->user()->is_chat_away,
            'agents' => $this->chat->agents()->orderBy('name')->get(['id', 'name']),
            'replies' => CannedReply::query()->orderBy('shortcut')->get(['shortcut', 'body']),
            'canDelete' => $this->canDelete($request->user()),
        ]);
    }

    /** Everything the inbox shows, in one request. */
    public function poll(Request $request): JsonResponse
    {
        $user = $this->markPresent($request);
        $filter = in_array($request->query('filter'), ['open', 'mine', 'unassigned', 'closed'], true) ? $request->query('filter') : 'open';
        $search = trim($request->string('q')->toString());

        $conversations = $this->filtered($filter, $user)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->with(['visitor', 'agent'])
            ->withCount('unreadFromVisitor as unread')
            ->latest('last_message_at')
            ->limit(80)
            ->get();

        $thread = $request->filled('conversation') ? ChatConversation::query()->with(['visitor', 'agent', 'user'])->find($request->integer('conversation')) : null;

        if ($thread !== null && $request->boolean('seen')) {
            $thread->unreadFromVisitor()->update(['read_at' => now()]);
        }

        return response()->json([
            'conversations' => $conversations->map(fn (ChatConversation $conversation): array => [
                'id' => $conversation->id,
                'name' => $conversation->name,
                'preview' => $conversation->preview,
                'at' => $conversation->last_message_at?->toIso8601String(),
                'unread' => $conversation->is($thread) && $request->boolean('seen') ? 0 : $conversation->unread,
                'open' => $conversation->isOpen(),
                'online' => $conversation->visitor->isOnline(),
                'agent' => $conversation->agent?->name,
                'typing' => $this->chat->isTyping($conversation->visitor_typing_at),
            ]),
            'counts' => collect(['open', 'mine', 'unassigned', 'closed'])->mapWithKeys(fn (string $name): array => [$name => $this->filtered($name, $user)->count()]),
            'thread' => $thread ? $this->thread($thread, $request->integer('after')) : null,
        ]);
    }

    /** Small check made from every admin page, so new chats are noticed anywhere. */
    public function summary(Request $request): JsonResponse
    {
        $this->markPresent($request);
        $unread = ChatMessage::query()
            ->where('sender', ChatSender::Visitor)
            ->whereNull('read_at')
            ->whereHas('conversation', fn (Builder $conversation) => $conversation->where('status', 'open'));

        return response()->json([
            'unread' => (clone $unread)->distinct()->count('chat_conversation_id'),
            'latest' => (int) (clone $unread)->max('id'),
            'online' => ChatVisitor::query()->online()->count(),
        ]);
    }

    public function store(Request $request, ChatConversation $conversation): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required_without:image', 'nullable', 'string', 'max:4000'],
            'note' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], ['body.required_without' => 'Write a message or add a photo.']);

        if ($request->boolean('note') && filled($data['body'] ?? null)) {
            $this->chat->note($conversation, $request->user(), $data['body']);
        } else {
            $this->chat->fromStaff($conversation, $request->user(), $data['body'] ?? null, $request->file('image'));
        }

        return response()->json($this->thread($conversation->refresh(), $request->integer('after')));
    }

    public function typing(ChatConversation $conversation): JsonResponse
    {
        $conversation->update(['staff_typing_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function update(Request $request, ChatConversation $conversation): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['open', 'closed'])],
            'assigned_to' => ['sometimes', 'nullable', Rule::in($this->chat->agents()->pluck('id'))],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
        ]);

        if (array_key_exists('assigned_to', $data) && (int) $data['assigned_to'] !== (int) $conversation->assigned_to) {
            $agent = User::query()->find($data['assigned_to']);
            $this->chat->system($conversation, $agent ? "{$this->chat->shortName($agent)} joined the chat" : 'Waiting for the next available person');
        }

        $status = $data['status'] ?? $conversation->status;
        unset($data['status']);
        $conversation->update($data);

        if ($status === 'closed') {
            $this->chat->close($conversation, $this->chat->shortName($request->user()));
        } elseif (! $conversation->isOpen()) {
            $conversation->update(['status' => 'open', 'closed_at' => null]);
            $this->chat->system($conversation, 'Chat reopened');
        }

        return response()->json($this->thread($conversation->refresh(), $request->integer('after')));
    }

    public function block(Request $request, ChatConversation $conversation): JsonResponse
    {
        $isBlocked = $request->boolean('blocked');
        $conversation->visitor->update(['is_blocked' => $isBlocked]);
        $this->chat->note($conversation, $request->user(), $isBlocked ? 'Visitor blocked' : 'Visitor unblocked');

        return response()->json($this->thread($conversation->refresh(), $request->integer('after')));
    }

    public function destroy(Request $request, ChatConversation $conversation): RedirectResponse
    {
        abort_unless($this->canDelete($request->user()), 403);
        $files = $conversation->messages()->whereNotNull('attachment')->pluck('attachment')->all();
        $conversation->delete();
        Storage::disk('local')->delete($files);

        return redirect()->route('admin.chat.index')->with('status', "Chat with {$conversation->name} deleted.");
    }

    public function availability(Request $request): JsonResponse
    {
        $request->user()->forceFill(['is_chat_away' => $request->boolean('away'), 'chat_seen_at' => now()])->save();

        return response()->json(['away' => $request->user()->is_chat_away]);
    }

    public function attachment(ChatMessage $message): StreamedResponse
    {
        abort_if($message->attachment === null, 404);

        return Storage::disk('local')->response($message->attachment, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    public function visitors(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            return view('admin.chat.visitors');
        }

        $this->markPresent($request);
        $visitors = ChatVisitor::query()->online()->with(['user', 'latestConversation'])->latest('last_seen_at')->limit(100)->get();

        return response()->json([
            'visitors' => $visitors->map(fn (ChatVisitor $visitor): array => [
                'id' => $visitor->id,
                'name' => $visitor->user->name ?? $visitor->latestConversation->name ?? 'Visitor '.$visitor->id,
                'is_customer' => $visitor->user !== null,
                'page' => $visitor->page_title ?: $visitor->page_url,
                'url' => url((string) $visitor->page_url),
                'referrer' => $visitor->referrer,
                'device' => $visitor->device,
                'page_views' => $visitor->page_views,
                'since' => $visitor->created_at->toIso8601String(),
                'blocked' => $visitor->is_blocked,
                'conversation' => $visitor->latestConversation?->id,
            ]),
        ]);
    }

    /** Write to somebody who is browsing before they write to us. */
    public function startWith(Request $request, ChatVisitor $visitor): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        abort_if($visitor->is_blocked, 403);

        $conversation = $visitor->conversations()->latest('id')->first() ?? $this->chat->start($visitor, [
            'name' => $visitor->user->name ?? 'Visitor '.$visitor->id,
            'email' => $visitor->user?->email,
            'phone' => $visitor->user?->phone,
        ]);

        if (! $conversation->isOpen()) {
            $conversation->update(['status' => 'open', 'closed_at' => null]);
        }

        $this->chat->fromStaff($conversation, $request->user(), $data['body']);

        return redirect()->route('admin.chat.show', $conversation);
    }

    public function team(): View
    {
        $since = now()->subDays(30);
        $agents = $this->chat->agents()->orderBy('name')->get();
        $replies = ChatMessage::query()->toBase()->where('sender', ChatSender::Staff->value)->where('created_at', '>=', $since)->groupBy('user_id')->selectRaw('user_id, COUNT(*) as total')->pluck('total', 'user_id');
        $chats = ChatConversation::query()->whereNotNull('assigned_to')->where('created_at', '>=', $since)->get(['id', 'assigned_to', 'status', 'rating', 'created_at', 'first_replied_at'])->groupBy('assigned_to');

        return view('admin.chat.team', [
            'rows' => $agents->map(function (User $agent) use ($chats, $replies): array {
                $own = $chats->get($agent->id, collect());
                $answered = $own->whereNotNull('first_replied_at');

                return [
                    'agent' => $agent,
                    'online' => $this->chat->isAgentOnline($agent),
                    'chats' => $own->count(),
                    'open' => $own->where('status', 'open')->count(),
                    'replies' => (int) ($replies[$agent->id] ?? 0),
                    'response' => $answered->isEmpty() ? null : (int) round($answered->avg(fn (ChatConversation $chat): float => abs($chat->created_at->diffInSeconds($chat->first_replied_at)))),
                    'rating' => $own->whereNotNull('rating')->isEmpty() ? null : round((float) $own->whereNotNull('rating')->avg('rating'), 1),
                ];
            }),
            'totals' => [
                'chats' => ChatConversation::query()->where('created_at', '>=', $since)->count(),
                'waiting' => ChatConversation::query()->where('status', 'open')->whereNull('assigned_to')->count(),
                'online' => ChatVisitor::query()->online()->count(),
                'rating' => round((float) ChatConversation::query()->where('created_at', '>=', $since)->avg('rating'), 1),
            ],
        ]);
    }

    private function canDelete(User $user): bool
    {
        return $user->role->rank() >= UserRole::Admin->rank();
    }

    private function markPresent(Request $request): User
    {
        /** A plain query keeps updated_at and model events out of a request made every few seconds. */
        DB::table('users')->where('id', $request->user()->id)->update(['chat_seen_at' => now()]);

        return $request->user();
    }

    /** @return Builder<ChatConversation> */
    private function filtered(string $filter, User $user): Builder
    {
        return match ($filter) {
            'mine' => ChatConversation::query()->where('status', 'open')->where('assigned_to', $user->id),
            'unassigned' => ChatConversation::query()->where('status', 'open')->whereNull('assigned_to'),
            'closed' => ChatConversation::query()->where('status', 'closed'),
            default => ChatConversation::query()->where('status', 'open'),
        };
    }

    /** @return array<string, mixed> */
    private function thread(ChatConversation $conversation, int $after): array
    {
        $conversation->loadMissing(['visitor', 'agent', 'user']);
        $customer = $conversation->user;

        return [
            'id' => $conversation->id,
            'name' => $conversation->name,
            'email' => $conversation->email,
            'phone' => $conversation->phone,
            'open' => $conversation->isOpen(),
            'assigned_to' => $conversation->assigned_to,
            'rating' => $conversation->rating,
            'typing' => $this->chat->isTyping($conversation->visitor_typing_at),
            'read_up_to' => (int) $conversation->messages()->where('sender', ChatSender::Staff)->whereNotNull('read_at')->max('id'),
            'started' => $conversation->created_at->toIso8601String(),
            'visitor' => [
                'online' => $conversation->visitor->isOnline(),
                'page' => $conversation->visitor->page_title ?: $conversation->visitor->page_url,
                'url' => $conversation->visitor->page_url ? url($conversation->visitor->page_url) : null,
                'device' => $conversation->visitor->device,
                'ip' => $conversation->visitor->ip_address,
                'referrer' => $conversation->visitor->referrer,
                'page_views' => $conversation->visitor->page_views,
                'blocked' => $conversation->visitor->is_blocked,
            ],
            'customer' => $customer === null ? null : [
                'orders' => $customer->orders()->count(),
                'url' => $customer->isStaff() ? null : route('admin.customers.show', $customer),
                'recent' => $customer->orders()->latest()->limit(3)->get()->map(fn ($order): array => ['number' => $order->number, 'total' => money($order->total), 'status' => $order->status->label(), 'url' => route('admin.orders.show', $order)]),
            ],
            'messages' => $this->chat->messagesAfter($conversation, $after, true)->map(fn (ChatMessage $message): array => $this->chat->present($message, true)),
        ];
    }
}
