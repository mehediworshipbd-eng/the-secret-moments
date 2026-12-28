<?php

use App\Http\Middleware\PageCache;
use App\Services\HomeBuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Shops that already published a home page: give Hot Products, Health Care and Inner Garments
 * their banners, and add the Health Care section if there is none.
 * Shops that never published one get the same from HomeBuilder::defaults().
 */
return new class extends Migration
{
    public function up(): void
    {
        $cats = DB::table('categories')->whereIn('slug', ['health-care', 'inner-garments'])->pluck('id', 'slug');
        $rows = DB::table('home_sections')->orderBy('sort_order')->orderBy('id')->get();
        $hasHealth = false;
        $firstCategory = null;

        foreach ($rows->where('type', 'products') as $row) {
            $set = json_decode($row->settings ?? '', true) ?: [];
            $image = null;
            if (($set['source'] ?? '') === 'category') {
                $firstCategory ??= $row->sort_order;
                $slug = $cats->search((int) ($set['category_id'] ?? 0));
                if ($slug) $image = "assets/img/cb-$slug.webp";
                if ($slug === 'health-care') $hasHealth = true;
            } elseif (strcasecmp(trim((string) $row->title_en), 'Hot Products') === 0) {
                $image = 'assets/img/cb-hot-products.webp';
            }
            if ($image) DB::table('home_sections')->where('id', $row->id)->update(['settings' => json_encode(['image' => $image, 'banner' => 'full'] + $set)]);
        }

        if ($rows->isNotEmpty() && ! $hasHealth && isset($cats['health-care'])) {
            $at = $firstCategory ?? $rows->max('sort_order') + 1;
            DB::table('home_sections')->where('sort_order', '>=', $at)->increment('sort_order');
            $s = app(HomeBuilder::class)->normalize(['type' => 'products', 'title' => 'Health Care', 'eyebrow' => 'Private care, packed discreetly',
                'image' => 'assets/img/cb-health-care.webp', 'banner' => 'full', 'link' => '/c/health-care', 'source' => 'category', 'category_id' => $cats['health-care']]);
            DB::table('home_sections')->insert(['type' => 'products', 'title_en' => $s['title'], 'is_active' => 1, 'sort_order' => $at,
                'settings' => json_encode(collect($s)->except(['type', 'active', 'title'])->all())]);
        }

        Cache::forget('home_sections');
        PageCache::flush();
    }

    public function down(): void
    {
        // Content only: change or remove the banners in the home page editor.
    }
};
