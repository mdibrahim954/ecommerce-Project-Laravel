<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackOrderController extends Controller
{
    public function create(): View
    {
        return view('shop.track', ['order' => null]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $order = Order::query()->with(['items', 'histories'])->firstWhere('number', mb_strtoupper(trim($data['number'])));
        $lastDigits = fn (string $phone): string => substr((string) preg_replace('/\D/', '', $phone), -10);

        if ($order === null || $lastDigits($order->phone) !== $lastDigits($data['phone'])) {
            return back()->withInput()->withErrors(['number' => 'No order matches this number and phone.']);
        }

        return view('shop.track', ['order' => $order]);
    }
}
