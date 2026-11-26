<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Districts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', ['settings' => Setting::values()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $url = ['nullable', 'url:http,https', 'max:255'];
        $amount = ['required', 'integer', 'min:0', 'max:100000000'];

        foreach (['chat_enabled', 'marketplace_enabled', 'vendor_auto_approve', 'vendor_product_auto_approve'] as $switch) {
            $request->merge([$switch => $request->boolean($switch) ? '1' : '0']);
        }

        Setting::put($request->validate([
            'store_name' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'announcement' => ['nullable', 'string', 'max:160'],
            'announcement_link' => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://)#'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'digits_between:8,15'],
            'facebook' => $url,
            'instagram' => $url,
            'youtube' => $url,
            'tiktok' => $url,
            'shipping_inside' => $amount,
            'shipping_outside' => $amount,
            'free_shipping_min' => $amount,
            'inside_district' => ['required', Rule::in(Districts::ALL)],
            'bkash_number' => ['nullable', 'string', 'max:30'],
            'nagad_number' => ['nullable', 'string', 'max:30'],
            'monthly_target' => $amount,
            'low_stock_level' => ['required', 'integer', 'min:0', 'max:1000'],
            'marketplace_enabled' => ['required', Rule::in(['0', '1'])],
            'vendor_auto_approve' => ['required', Rule::in(['0', '1'])],
            'vendor_product_auto_approve' => ['required', Rule::in(['0', '1'])],
            'default_commission' => ['required', 'numeric', 'between:0,90'],
            'min_payout' => $amount,
            'chat_enabled' => ['required', Rule::in(['0', '1'])],
            'chat_title' => ['required', 'string', 'max:40'],
            'chat_welcome' => ['required', 'string', 'max:300'],
            'chat_offline' => ['required', 'string', 'max:300'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'google_verification' => ['nullable', 'regex:/^[A-Za-z0-9_\-=]+$/', 'max:120'],
            'bing_verification' => ['nullable', 'regex:/^[A-Za-z0-9]+$/', 'max:120'],
            'google_analytics_id' => ['nullable', 'regex:/^G-[A-Z0-9]+$/', 'max:30'],
        ], ['google_analytics_id.regex' => 'A Google Analytics ID looks like G-ABC123XYZ.']));

        return back()->with('status', 'Settings saved.');
    }
}
