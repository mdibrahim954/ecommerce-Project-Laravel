<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('newsletter', [
            'newsletter_email' => ['required', 'email', 'max:255'],
            'consent' => ['accepted'],
        ], ['consent.accepted' => 'Accept the terms to subscribe.'], ['newsletter_email' => 'email']);

        Subscriber::query()->firstOrCreate(['email' => mb_strtolower($data['newsletter_email'])]);

        return back()->with('status', 'Subscribed. New collections will reach your inbox first.');
    }
}
