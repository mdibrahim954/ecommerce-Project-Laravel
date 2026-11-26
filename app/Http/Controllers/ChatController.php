<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatVisitor;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    /** A page was opened or is still open: keeps the live visitor list and the unread badge current. */
    public function visit(Request $request): JsonResponse
    {
        if (! $this->chat->isEnabled()) {
            return response()->json(['enabled' => false]);
        }

        $data = $request->validate([
            'url' => ['required', 'string', 'max:2000'],
            'title' => ['nullable', 'string', 'max:500'],
            'referrer' => ['nullable', 'string', 'max:2000'],
            'is_new_page' => ['boolean'],
        ]);

        $visitor = $this->chat->visitorOrCreate($request);
        $isNewPage = $request->boolean('is_new_page');
        $visitor->fill([
            'page_url' => Str::limit($this->pathOnly($data['url']), 250, ''),
            'page_title' => Str::limit((string) ($data['title'] ?? ''), 145),
            'last_seen_at' => now(),
            'ip_address' => $request->ip(),
            'page_views' => $visitor->page_views + ($isNewPage ? 1 : 0),
        ]);

        if ($visitor->referrer === null && filled($data['referrer'] ?? null)) {
            $visitor->referrer = Str::limit(parse_url($data['referrer'], PHP_URL_HOST) ?: '', 250, '');
        }

        $visitor->save();
        $conversation = $this->chat->conversationOf($visitor);

        return response()->json([
            'enabled' => ! $visitor->is_blocked,
            'online' => $this->chat->isStaffOnline(),
            'has_conversation' => $conversation !== null,
            'unread' => $conversation?->unreadFromStaff()->count() ?? 0,
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        $visitor = $this->chat->visitor($request);
        $conversation = $this->allowedConversation($visitor);

        if ($conversation === null) {
            return response()->json(['online' => $this->chat->isStaffOnline(), 'conversation' => null, 'messages' => []]);
        }

        $visitor?->update(['last_seen_at' => now()]);

        if ($request->boolean('seen')) {
            $conversation->unreadFromStaff()->update(['read_at' => now()]);
        }

        return response()->json($this->payload($conversation, $request->integer('after')));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($this->chat->isEnabled(), 404);
        $visitor = $this->chat->visitorOrCreate($request);
        abort_if($visitor->is_blocked, 403, 'Chat is not available.');
        $conversation = $this->chat->conversationOf($visitor);
        abort_if((bool) $conversation?->visitor->is_blocked, 403, 'Chat is not available.');
        $needsDetails = $conversation === null && Auth::guest();
        $isOffline = $needsDetails && ! $this->chat->isStaffOnline();

        $data = $request->validate([
            'body' => ['required_without:image', 'nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'name' => [Rule::requiredIf($needsDetails), 'nullable', 'string', 'max:100'],
            'email' => [Rule::requiredIf($isOffline && blank($request->input('phone'))), 'nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
        ], [
            'body.required_without' => 'Write a message or add a photo.',
            'email.required' => 'Leave an email or mobile number so we can reply.',
            'phone.regex' => 'Enter an 11-digit mobile number, like 01712345678.',
        ]);

        $conversation ??= $this->chat->start($visitor, [
            'name' => Auth::user()->name ?? $data['name'],
            'email' => Auth::user()->email ?? ($data['email'] ?? null),
            'phone' => Auth::user()->phone ?? ($data['phone'] ?? null),
        ]);

        $this->chat->fromVisitor($conversation, $data['body'] ?? null, $request->file('image'));

        return response()->json($this->payload($conversation->refresh(), $request->integer('after')));
    }

    public function typing(Request $request): JsonResponse
    {
        $this->allowedConversation($this->chat->visitor($request))?->update(['visitor_typing_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function close(Request $request): JsonResponse
    {
        $conversation = $this->allowedConversation($this->chat->visitor($request));
        abort_if($conversation === null, 404);
        $this->chat->close($conversation, $conversation->name);

        return response()->json($this->payload($conversation->refresh(), $request->integer('after')));
    }

    public function rate(Request $request): JsonResponse
    {
        $conversation = $this->allowedConversation($this->chat->visitor($request));
        abort_if($conversation === null || $conversation->isOpen(), 404);
        $conversation->update($request->validate(['rating' => ['required', 'integer', 'between:1,5']]));

        return response()->json(['rating' => $conversation->rating]);
    }

    public function attachment(Request $request, ChatMessage $message): StreamedResponse
    {
        $conversation = $this->allowedConversation($this->chat->visitor($request));
        abort_unless($conversation !== null && $message->chat_conversation_id === $conversation->id && $message->sender->isVisibleToVisitor() && $message->attachment !== null, 404);

        return Storage::disk('local')->response($message->attachment, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    private function allowedConversation(?ChatVisitor $visitor): ?ChatConversation
    {
        if (! $this->chat->isEnabled() || $visitor?->is_blocked) {
            return null;
        }

        $conversation = $this->chat->conversationOf($visitor);

        return $conversation?->visitor->is_blocked ? null : $conversation;
    }

    /** Keep query strings out of the visitor list; they can carry personal details. */
    private function pathOnly(string $url): string
    {
        return parse_url($url, PHP_URL_PATH) ?: '/';
    }

    /** @return array<string, mixed> */
    private function payload(ChatConversation $conversation, int $after): array
    {
        $conversation->loadMissing('agent');

        return [
            'online' => $this->chat->isStaffOnline(),
            'conversation' => [
                'id' => $conversation->id,
                'open' => $conversation->isOpen(),
                'agent' => $conversation->agent ? $this->chat->shortName($conversation->agent) : null,
                'rating' => $conversation->rating,
                'typing' => $this->chat->isTyping($conversation->staff_typing_at),
                'unread' => $conversation->unreadFromStaff()->count(),
                'read_up_to' => (int) $conversation->messages()->where('sender', 'visitor')->whereNotNull('read_at')->max('id'),
            ],
            'messages' => $this->chat->messagesAfter($conversation, $after, false)->map(fn (ChatMessage $message): array => $this->chat->present($message, false)),
        ];
    }
}
