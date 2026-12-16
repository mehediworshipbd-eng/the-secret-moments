<?php

use App\Services\Settings;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('tk')) {
    /** Taka format: ৳1,250 */
    function tk($amount): string
    {
        $n = (float) $amount;
        return '৳'.number_format($n, fmod($n, 1) ? 2 : 0);
    }
}

if (! function_exists('bd_phone')) {
    /** Normalise to 01XXXXXXXXX or return null. */
    function bd_phone(?string $p): ?string
    {
        $d = preg_replace('/\D/', '', (string) $p);
        if (str_starts_with($d, '880')) $d = substr($d, 2);
        return preg_match('/^01[3-9]\d{8}$/', $d) ? $d : null;
    }
}

if (! function_exists('admin_url')) {
    function admin_path(): string { return trim(config('shop.admin_path'), '/'); }
}
