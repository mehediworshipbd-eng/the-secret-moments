<?php

use App\Http\Middleware\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Shops that already published a home page: banners for Featured Products, Cosmetics, Jewelry and Pets Food. */
return new class extends Migration
{
    public function up(): void
    {
        $cats = DB::table('categories')->whereIn('slug', ['cosmetic', 'jewelry', 'pets-food'])->pluck('id', 'slug');

        foreach (DB::table('home_sections')->where('type', 'products')->get() as $row) {
            $set = json_decode($row->settings ?? '', true) ?: [];
            $name = match (true) {
                ($set['source'] ?? '') === 'category' => $cats->search((int) ($set['category_id'] ?? 0)),
                strcasecmp(trim((string) $row->title_en), 'Featured Products') === 0 => 'featured-products',
                default => null,
            };
            if ($name) DB::table('home_sections')->where('id', $row->id)->update(['settings' => json_encode(['image' => "assets/img/cb-$name.webp", 'banner' => 'full'] + $set)]);
        }

        Cache::forget('home_sections');
        PageCache::flush();
    }

    public function down(): void
    {
        // Content only: change or remove the banners in the home page editor.
    }
};
