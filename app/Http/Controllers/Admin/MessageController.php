<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.messages.index', [
            'messages' => ContactMessage::query()->orderByRaw('read_at IS NOT NULL')->latest('id')->paginate(15),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }

        return view('admin.messages.show', ['message' => $message]);
    }

    public function reply(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'max:5000']]);
        $message->update(['reply' => $data['reply'], 'replied_at' => now(), 'replied_by' => $request->user()->id]);

        if (! rescue(fn (): bool => (bool) Mail::to($message->email)->send(new ContactReplyMail($message)), false)) {
            return back()->withErrors(['reply' => 'The reply is saved but the email could not be sent. Check the mail settings.']);
        }

        return back()->with('status', "Reply sent to {$message->email}.");
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('status', 'Message deleted.');
    }
}
