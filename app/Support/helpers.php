<?php

use App\Models\Setting;

if (! function_exists('money')) {
    /** Format whole taka for display. */
    function money(int $amount): string
    {
        return '৳'.number_format($amount);
    }
}

if (! function_exists('setting')) {
    function setting(string $key): ?string
    {
        return Setting::get($key);
    }
}
