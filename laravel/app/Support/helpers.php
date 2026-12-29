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

if (! function_exists('wa_number')) {
    /** The WhatsApp number shown to customers (the customer care phone when no other one is set). */
    function wa_number(): string
    {
        return setting('contact_whatsapp') ?: setting('contact_phone', '01669242140');
    }
}

if (! function_exists('wa_link')) {
    /** Opens a chat with the WhatsApp number, with an optional first message. */
    function wa_link(string $text = ''): string
    {
        $n = bd_phone(wa_number());
        $url = $n ? 'https://wa.me/88'.$n : (setting('whatsapp_link') ?: 'https://wa.me/8801669242140');
        return $text === '' ? $url : $url.(str_contains($url, '?') ? '&' : '?').'text='.rawurlencode($text);
    }
}

if (! function_exists('admin_url')) {
    function admin_path(): string { return trim(config('shop.admin_path'), '/'); }
}
