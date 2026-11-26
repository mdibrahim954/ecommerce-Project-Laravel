<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CannedReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CannedReplyController extends Controller
{
    public function index(): View
    {
        return view('admin.chat.replies', ['replies' => CannedReply::query()->orderBy('shortcut')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        CannedReply::query()->create($this->validated($request));

        return back()->with('status', 'Quick reply added.');
    }

    public function update(Request $request, CannedReply $reply): RedirectResponse
    {
        $reply->update($this->validated($request, $reply));

        return back()->with('status', 'Quick reply saved.');
    }

    public function destroy(CannedReply $reply): RedirectResponse
    {
        $reply->delete();

        return back()->with('status', 'Quick reply removed.');
    }

    /** @return array{shortcut: string, body: string} */
    private function validated(Request $request, ?CannedReply $reply = null): array
    {
        $request->merge(['shortcut' => Str::lower(ltrim(trim((string) $request->input('shortcut')), '/'))]);

        return $request->validate([
            'shortcut' => ['required', 'alpha_dash', 'max:30', Rule::unique('canned_replies')->ignore($reply?->id)],
            'body' => ['required', 'string', 'max:2000'],
        ]);
    }
}
