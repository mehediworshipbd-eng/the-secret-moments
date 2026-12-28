<?php

use App\Http\Middleware\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Shops that already published a home page: give the Inner Garments section its new banner. */
return new class extends Migration
{
    private const IMAGE = 'assets/img/cb-inner-garments.webp';

    public function up(): void
    {
        $cat = DB::table('categories')->where('slug', 'inner-garments')->value('id');
        if (! $cat) return;
        foreach (DB::table('home_sections')->where('type', 'products')->get() as $row) {
            $set = json_decode($row->settings ?? '', true) ?: [];
            if (($set['source'] ?? '') !== 'category' || (int) ($set['category_id'] ?? 0) !== (int) $cat) continue;
            DB::table('home_sections')->where('id', $row->id)->update(['settings' => json_encode(['image' => self::IMAGE, 'banner' => 'full'] + $set)]);
        }
        Cache::forget('home_sections');
        PageCache::flush();
    }

    public function down(): void
    {
        foreach (DB::table('home_sections')->where('type', 'products')->get() as $row) {
            $set = json_decode($row->settings ?? '', true) ?: [];
            if (($set['image'] ?? '') !== self::IMAGE) continue;
            DB::table('home_sections')->where('id', $row->id)->update(['settings' => json_encode(['image' => '', 'banner' => 'split'] + $set)]);
        }
        Cache::forget('home_sections');
        PageCache::flush();
    }
};
