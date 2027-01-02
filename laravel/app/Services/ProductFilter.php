<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sidebar filters of the category and search pages: price, size, colour, brand, in stock, on sale.
 *
 * Sizes and colours are read from the option names ("34B", "Red / XL"), so nothing extra has to be
 * typed in the dashboard. That reading is cached until a product changes; price and stock are always live.
 */
class ProductFilter
{
    public const KEYS = ['size', 'color', 'brand', 'min', 'max', 'stock', 'sale'];
    public const SORTS = ['new' => 'Newest', 'popular' => 'Best selling', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'];

    private const LETTERS = ['XXS', 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL', 'FREE SIZE'];

    /** What the customer ticked, cleaned. */
    public static function picked(Request $r): array
    {
        $list = fn ($k) => array_values(array_unique(array_slice(array_filter(array_map(
            fn ($v) => is_scalar($v) ? trim((string) $v) : '', (array) $r->query($k, []))), 0, 40)));
        $num = fn ($k) => is_numeric($r->query($k)) ? max(0, (float) $r->query($k)) : null;

        return ['size' => $list('size'), 'color' => $list('color'), 'brand' => $list('brand'),
            'min' => $num('min'), 'max' => $num('max'), 'stock' => $r->query('stock') === '1', 'sale' => $r->query('sale') === '1'];
    }

    public static function isFiltered(Request $r): bool
    {
        return collect(self::KEYS)->contains(fn ($k) => $r->filled($k));
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder $base products of this page before filtering
     * @return array{ids: array, picked: array, groups: array, price: array, count: int}
     */
    public function run($base, Request $request): array
    {
        $picked = self::picked($request);
        $facets = $this->facets();
        $rows = $base->toBase()->get(['products.id', 'min_price', 'compare_price', 'total_stock', 'brand_id'])->unique('id');
        $brands = DB::table('brands')->whereIn('id', $rows->pluck('brand_id')->filter()->unique())->pluck('name', 'id');

        foreach ($rows as $p) {
            $p->size = $facets[$p->id]['s'] ?? [];
            $p->color = $facets[$p->id]['c'] ?? [];
            $p->brand = isset($brands[$p->brand_id]) ? [$brands[$p->brand_id]] : [];
        }
        $test = [
            'size' => fn ($p) => ! $picked['size'] || array_intersect($picked['size'], $p->size),
            'color' => fn ($p) => ! $picked['color'] || array_intersect($picked['color'], $p->color),
            'brand' => fn ($p) => ! $picked['brand'] || array_intersect($picked['brand'], $p->brand),
            'price' => fn ($p) => ($picked['min'] === null || $p->min_price >= $picked['min']) && ($picked['max'] === null || $p->min_price <= $picked['max']),
            'stock' => fn ($p) => ! $picked['stock'] || $p->total_stock > 0,
            'sale' => fn ($p) => ! $picked['sale'] || $this->onSale($p),
        ];
        // a filter's own numbers ignore itself: ticking "Red" must not make "Black" show 0
        $without = fn (?string $skip) => $rows->filter(function ($p) use ($test, $skip) {
            foreach ($test as $k => $ok) if ($k !== $skip && ! $ok($p)) return false;
            return true;
        });

        $groups = [];
        foreach (['size', 'color', 'brand'] as $k) {
            $counts = $without($k)->flatMap(fn ($p) => $p->$k)->countBy();
            $all = $rows->flatMap(fn ($p) => $p->$k)->merge($picked[$k])->unique();
            $groups[$k] = $this->sorted($k, $all)->map(fn ($v) => ['value' => (string) $v, 'count' => $counts[$v] ?? 0, 'on' => in_array((string) $v, $picked[$k], true)])->values()->all();
        }

        return [
            'ids' => $without(null)->pluck('id')->all(),
            'picked' => $picked,
            'groups' => $groups,
            'price' => $this->priceScale($rows, $without('price')),
            'stock' => $without('stock')->where('total_stock', '>', 0)->count(),
            'sale' => $without('sale')->filter(fn ($p) => $this->onSale($p))->count(),
        ];
    }

    /**
     * Stops of the price slider and how many products sit between them (the small bars above it).
     * Stops grow by percent, not by taka, so ৳50 soaps and ৳12,000 devices both get room on one slider.
     */
    private function priceScale(Collection $all, Collection $shown): array
    {
        $min = (int) floor($all->min('min_price') ?? 0);
        $max = (int) ceil($all->max('min_price') ?? 0);
        $steps = [$min];
        if ($max > $min) {
            $from = max(1, $min);
            for ($i = 1; $i < 24; $i++) {
                $v = $from * ($max / $from) ** ($i / 24);
                $unit = 10 ** max(0, (int) floor(log10($v)) - 1); // 1,237 => 1,200
                $v = (int) (round($v / $unit) * $unit);
                if ($v > end($steps) && $v < $max) $steps[] = $v;
            }
            $steps[] = $max;
        }
        $bars = array_fill(0, max(0, count($steps) - 1), 0);
        foreach ($shown as $p) {
            for ($i = count($bars) - 1; $i > 0 && $p->min_price < $steps[$i]; $i--);
            if ($bars) $bars[$i]++;
        }
        return ['min' => $min, 'max' => $max, 'steps' => $steps, 'bars' => $bars];
    }

    private function onSale(object $p): bool
    {
        return (float) $p->compare_price > (float) $p->min_price;
    }

    private function sorted(string $k, Collection $values): Collection
    {
        if ($k === 'color') {
            $order = array_flip(array_keys(config('shop_filters.colors')));
            return $values->filter(fn ($v) => isset($order[$v]))->sortBy(fn ($v) => $order[$v]);
        }
        if ($k === 'size') {
            $order = array_flip(self::LETTERS);
            return $values->sort(fn ($a, $b) => [$order[$a] ?? 99, (string) $a] <=> [$order[$b] ?? 99, (string) $b]);
        }
        return $values->sort(SORT_NATURAL | SORT_FLAG_CASE);
    }

    /** Sizes and colours of every live product: [product id => ['s' => [...], 'c' => [...]]]. */
    private function facets(): array
    {
        return Cache::remember('facets:'.Cache::get('page_cache_version', 1), 3600, function () {
            $byName = Category::whereIn('slug', config('shop_filters.color_from_name'))->get()->flatMap->subtreeIds()->flip();
            $out = [];
            foreach (Product::active()->toBase()->get(['id', 'category_id', 'name_en', 'short_description_en']) as $p) {
                $text = (string) $p->short_description_en;
                $colors = preg_match('/\bcolou?r\s*:\s*([^·|\n.]+)/i', $text, $m) ? $this->colors($m[1]) : [];
                if (! $colors && isset($byName[$p->category_id])) $colors = $this->colors($p->name_en);
                $sizes = preg_match('/\bsize\s*:\s*([^·|\n]+)/i', $text, $m) ? $this->sizes($m[1]) : [];
                $out[$p->id] = ['s' => $sizes, 'c' => $colors];
            }
            $labels = DB::table('product_variants')->whereNull('deleted_at')->where('is_active', 1)->whereNotNull('label_en')->get(['product_id', 'label_en']);
            foreach ($labels as $v) {
                if (! isset($out[$v->product_id])) continue;
                foreach (['s' => $this->sizes($v->label_en), 'c' => $this->colors($v->label_en)] as $k => $found) {
                    $out[$v->product_id][$k] = array_values(array_unique(array_merge($out[$v->product_id][$k], $found)));
                }
            }
            return array_filter($out, fn ($f) => $f['s'] || $f['c']);
        });
    }

    /** "Red / xl" => ["XL"], "34 b" => ["34B"]. Volumes and packs ("100 ml", "3 pcs") are not sizes. */
    public function sizes(string $label): array
    {
        $out = [];
        foreach (preg_split('#\s*[/,|]\s*#', $label) as $part) {
            $t = strtoupper(trim(preg_replace(['/^size\s*:?\s*/i', '/\s*\(.*$/'], '', trim($part)))); // "M (32-34)" is M
            if (preg_match('/^(\d{2})\s*([A-Z]{1,3})$/', $t, $m) && ! in_array($m[2], ['ML', 'GM', 'G', 'KG', 'MG', 'PCS', 'PC', 'CM', 'MM', 'OZ', 'L'], true)) $out[] = $m[1].$m[2];
            elseif (preg_match('/^(X{2,6})(L)$/', $t, $m)) $out[] = strlen($m[1]).'XL';
            elseif (preg_match('/^[2-6]\s*XL$/', $t)) $out[] = str_replace(' ', '', $t);
            elseif (in_array($t, self::LETTERS, true)) $out[] = $t;
            elseif (in_array($t, ['FREE', 'ONE SIZE'], true)) $out[] = 'FREE SIZE';
            elseif (preg_match('/^(2[6-9]|3\d|4\d|5[0-2])$/', $t)) $out[] = $t;
        }
        return array_values(array_unique($out));
    }

    /** Colour families named in a text; the last colour word wins ("Rose Red" is red), one per part. */
    public function colors(string $text): array
    {
        static $words = null;
        if ($words === null) foreach (config('shop_filters.colors') as $name => $c) foreach ($c['words'] as $w) $words[$w] = $name;
        $out = [];
        foreach (preg_split('#\s*[/,|&]\s*#', mb_strtolower($text)) as $part) {
            $hit = null;
            foreach (preg_split('/[^a-z\-]+/', $part) as $w) if (isset($words[$w])) $hit = $words[$w];
            if ($hit) $out[] = $hit;
        }
        return array_values(array_unique($out));
    }

    /** Categories ticked on the search page (?cat[]=bras&cat[]=rings); a category page has its own one. */
    public static function pickedCategories(Request $r): Collection
    {
        $slugs = array_slice(array_filter((array) $r->query('cat', []), 'is_string'), 0, 20);

        return $slugs ? Category::whereIn('slug', $slugs)->where('is_active', 1)->orderBy('depth')->orderBy('sort_order')->get() : collect();
    }

    /**
     * Category tree for the sidebar, as check boxes. Each line has the address of the page you get by
     * ticking (or unticking) it: one category is its own page, several are the search page with cat[].
     * Ticking a category replaces the ones inside or around it. Other filters stay on.
     * Categories without products are left out (the ticked ones always stay).
     */
    public function tree(Collection $picked, Request $request): array
    {
        $data = Cache::remember('cat_tree:'.Cache::get('page_cache_version', 1), 3600, function () {
            $cats = Category::where('is_active', 1)->orderBy('sort_order')->orderBy('id')->get(['id', 'parent_id', 'name_en', 'slug']);
            $parent = $cats->pluck('parent_id', 'id')->all();
            $in = [];
            $links = DB::table('category_product')->join('products', 'products.id', '=', 'product_id')->where('products.status', 'active')->whereNull('products.deleted_at')->get(['category_product.category_id', 'product_id']);
            foreach ($links as $l) for ($c = $l->category_id, $d = 0; $c && $d < 6; $c = $parent[$c] ?? null, $d++) $in[$c][$l->product_id] = 1;
            return $cats->map(fn ($c) => ['id' => $c->id, 'parent' => $c->parent_id, 'name' => $c->name_en, 'slug' => $c->slug, 'count' => count($in[$c->id] ?? [])])->all();
        });
        $by = collect($data)->groupBy(fn ($c) => $c['parent'] ?? 0);
        $parent = collect($data)->pluck('parent', 'id');
        $slug = collect($data)->pluck('slug', 'id');
        $up = function ($id) use ($parent) {
            for ($out = [], $c = $parent[$id] ?? null; $c && count($out) < 6; $c = $parent[$c] ?? null) $out[] = $c;
            return $out;
        };
        $on = $picked->pluck('id')->filter(fn ($id) => isset($slug[$id]))->values()->all();
        $part = array_unique(array_merge([], ...array_map($up, $on)));
        $keep = Arr::except($request->query(), ['page', 'cat']);
        $search = $request->routeIs('search') && ($request->filled('q') || $request->boolean('flash'));
        $url = function ($id) use ($on, $up, $slug, $keep, $search) {
            $next = in_array($id, $on, true) ? array_diff($on, [$id])
                : [...array_filter($on, fn ($o) => ! in_array($o, $up($id), true) && ! in_array($id, $up($o), true)), $id];
            $slugs = array_values(array_map(fn ($i) => $slug[$i], $next));
            if (count($slugs) === 1 && ! $search) return route('category', [$slugs[0]] + $keep);
            return route('search', $keep + ($slugs ? ['cat' => $slugs] : []));
        };

        $walk = function ($id) use (&$walk, $by, $on, $part, $url) {
            return collect($by[$id] ?? [])->filter(fn ($c) => $c['count'] || in_array($c['id'], $on, true) || in_array($c['id'], $part, true))->map(fn ($c) => $c + [
                'on' => $o = in_array($c['id'], $on, true), 'part' => $p = ! $o && in_array($c['id'], $part, true), 'open' => $o || $p,
                'url' => $url($c['id']), 'children' => $walk($c['id']),
            ])->values()->all();
        };
        return $walk(0);
    }
}
