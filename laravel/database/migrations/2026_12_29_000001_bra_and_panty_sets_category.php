<?php

use App\Http\Middleware\PageCache;
use App\Models\Category;
use Illuminate\Database\Migrations\Migration;

/** Adds Inner Garments > Bra & Panty Sets to shops whose categories are already filled. New shops get it from categories.json. */
return new class extends Migration
{
    public function up(): void
    {
        $main = Category::where('slug', 'inner-garments')->first();
        if (! $main || Category::where('slug', 'bra-and-panty-sets')->exists()) return;
        $bras = Category::where('parent_id', $main->id)->where('slug', 'bras')->first();
        $at = $bras ? $bras->sort_order + 1 : 0; // right after Bras
        Category::where('parent_id', $main->id)->where('sort_order', '>=', $at)->increment('sort_order');
        $c = Category::create(['parent_id' => $main->id, 'depth' => $main->depth + 1, 'name_en' => 'Bra & Panty Sets', 'slug' => 'bra-and-panty-sets', 'sort_order' => $at, 'is_active' => 1, 'show_in_menu' => 1]);
        $c->update(['path' => $main->path.'/'.$c->id]);
        PageCache::flush();
    }

    public function down(): void
    {
        // Content only: remove the category in the dashboard (its products move up one level).
    }
};
