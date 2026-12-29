<?php

use App\Http\Middleware\PageCache;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/** Policy and help pages: the contact number becomes a WhatsApp link. Only the shop's own number is touched. */
return new class extends Migration
{
    public function up(): void
    {
        $n = bd_phone(wa_number());
        if (! $n) return;
        foreach (Page::all() as $page) {
            $new = str_replace('href="tel:+88'.$n.'"', 'href="https://wa.me/88'.$n.'"', (string) $page->content_en);
            $new = str_replace(['Call or WhatsApp: <a href="https://wa.me/', 'Call or WhatsApp <a href="https://wa.me/'], ['WhatsApp: <a href="https://wa.me/', 'WhatsApp us: <a href="https://wa.me/'], $new);
            if ($new !== $page->content_en) $page->update(['content_en' => $new]);
        }
        PageCache::flush();
    }

    public function down(): void
    {
        // Text only: the number itself did not change.
    }
};
