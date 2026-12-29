<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * One small photo for every group in the mega menu: the category's own image from the dashboard,
 * else the photo of a product inside it. Two groups under the same main category never share a photo.
 */
class MenuPhotos
{
    /** @return array<int, string> category id => image address (groups without any photo are left out) */
    public function all(): array
    {
        $paths = Cache::remember('menu_photos:'.Cache::get('page_cache_version', 1), 3600, fn () => $this->find());
        return array_map(fn ($p) => asset($p), $paths);
    }

    private function find(): array
    {
        $cats = Category::where('is_active', 1)->orderBy('sort_order')->orderBy('id')->get(['id', 'parent_id', 'image']);
        $parent = $cats->pluck('parent_id', 'id')->all();

        $in = []; // category id => photos of the products in it and below it, best first
        $rows = DB::table('category_product')->join('products', 'products.id', '=', 'product_id')
            ->where('products.status', 'active')->whereNull('products.deleted_at')->whereNotNull('products.thumbnail')->where('products.thumbnail', '!=', '')
            ->orderByRaw("products.thumbnail LIKE 'assets/img/ph-%'") // drawn placeholders only when there is no real photo
            ->orderByDesc('products.is_featured')->orderByRaw('products.total_stock > 0 DESC')->orderByDesc('products.id')
            ->get(['category_product.category_id', 'products.thumbnail']);
        foreach ($rows as $r) {
            for ($c = $r->category_id, $d = 0; $c && $d < 6; $c = $parent[$c] ?? null, $d++) $in[$c][$r->thumbnail] = true;
        }

        $out = [];
        $used = [];
        foreach ($cats as $c) {
            if (! $c->parent_id || ($parent[$c->parent_id] ?? null)) continue; // only the level right below a main category
            if ($c->image) { $out[$c->id] = $c->image; continue; }
            foreach (array_keys($in[$c->id] ?? []) as $thumb) {
                if (isset($used[$c->parent_id][$thumb])) continue;
                $used[$c->parent_id][$thumb] = true;
                $out[$c->id] = preg_match('/\.(webp|jpe?g|png)$/i', $thumb) ? $thumb : $thumb.'-sm.webp';
                break;
            }
        }
        return $out;
    }
}
