<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\HomeSection;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Home page sections, editable from the dashboard's live editor.
 *
 * Published layout lives in `home_sections` (one row per section, extra fields in `settings` JSON).
 * The editor works on a draft kept in the `home_draft` setting until "Publish" copies it to the table.
 * When the table is empty the built-in default layout is used, so a fresh install looks the same as before.
 */
class HomeLayout
{
    public const TYPES = ['hero', 'flash_sale', 'products', 'info'];
    public const SOURCES = ['best_sellers', 'featured', 'newest', 'category', 'manual'];
    private const DRAFT_KEY = 'home_draft';

    public function __construct(private Settings $settings) {}

    /* ---------------- storage ---------------- */

    public function published(): array
    {
        $rows = HomeSection::orderBy('sort_order')->orderBy('id')->get();
        if ($rows->isEmpty()) return $this->defaults();
        return $rows->map(fn (HomeSection $r) => $this->normalize(array_merge($r->settings ?? [], [
            'uid' => $r->settings['uid'] ?? 's'.$r->id, 'type' => $r->type, 'title' => $r->title_en, 'active' => $r->is_active,
        ])))->filter()->values()->all();
    }

    public function draft(): array
    {
        $json = $this->settings->get(self::DRAFT_KEY);
        $data = $json ? json_decode($json, true) : null;
        return is_array($data) ? $this->normalizeAll($data) : $this->published();
    }

    public function hasDraft(): bool
    {
        return (bool) $this->settings->get(self::DRAFT_KEY);
    }

    public function saveDraft(array $sections): array
    {
        $sections = $this->normalizeAll($sections);
        $this->settings->set(self::DRAFT_KEY, json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'home');
        return $sections;
    }

    public function discardDraft(): void
    {
        $this->settings->set(self::DRAFT_KEY, null, 'home');
    }

    public function publish(): void
    {
        $sections = $this->draft();
        DB::transaction(function () use ($sections) {
            HomeSection::query()->delete();
            foreach ($sections as $i => $s) {
                HomeSection::create([
                    'type' => $s['type'], 'title_en' => Str::limit((string) $s['title'], 150, ''), 'is_active' => $s['active'], 'sort_order' => $i,
                    'settings' => collect($s)->except(['type', 'title', 'active'])->all(),
                ]);
            }
        });
        $this->discardDraft();
    }

    /* ---------------- shape / validation ---------------- */

    public function normalizeAll(array $sections): array
    {
        $out = [];
        $seen = [];
        foreach (array_slice($sections, 0, 40) as $s) {
            if (! is_array($s) || ! ($n = $this->normalize($s))) continue;
            if (isset($seen[$n['uid']])) $n['uid'] = $this->uid();
            $seen[$n['uid']] = true;
            $out[] = $n;
        }
        return $out;
    }

    public function normalize(array $s): ?array
    {
        $type = $s['type'] ?? null;
        if (! in_array($type, self::TYPES, true)) return null;
        $str = fn ($k, $max) => Str::limit(trim(strip_tags((string) ($s[$k] ?? ''))), $max, '');
        $uid = preg_match('/^[a-z0-9]{1,16}$/i', (string) ($s['uid'] ?? '')) ? $s['uid'] : $this->uid();
        $image = (string) ($s['image'] ?? '');
        $image = preg_match('#^(uploads/home|assets/img)/[A-Za-z0-9._-]+$#', $image) ? $image : null;
        $link = $str('link', 255);
        $link = ($link === '' || str_starts_with($link, '/') || preg_match('#^https?://#i', $link)) ? $link : '/'.ltrim($link, '/');

        return [
            'uid' => $uid,
            'type' => $type,
            'active' => filter_var($s['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'title' => $str('title', 150),
            'eyebrow' => $str('eyebrow', 80),
            'text' => $str('text', 300),
            'image' => $image,
            'link' => $link,
            'source' => in_array($s['source'] ?? null, self::SOURCES, true) ? $s['source'] : 'featured',
            'category_id' => ($s['category_id'] ?? null) ? (int) $s['category_id'] : null,
            'product_ids' => array_values(array_slice(array_unique(array_map('intval', array_filter((array) ($s['product_ids'] ?? []), 'is_numeric'))), 0, 24)),
            'limit' => in_array($limit = (int) ($s['limit'] ?? 8), [4, 8, 12, 16], true) ? $limit : 8,
        ];
    }

    public function uid(): string
    {
        return Str::lower(Str::random(8));
    }

    /** The original hard-coded home page, as editable sections. */
    public function defaults(): array
    {
        $mains = Category::whereNull('parent_id')->where('is_active', 1)->where('show_on_home', 1)->orderBy('sort_order')->get();
        $hc = $mains->firstWhere('slug', 'health-care') ?? $mains->first();
        $list = [
            ['type' => 'hero', 'title' => 'Hero banner slider'],
            ['type' => 'flash_sale', 'title' => 'Flash sale', 'image' => 'assets/img/hc-lube.webp'],
            ['type' => 'products', 'title' => 'Hot Products', 'eyebrow' => 'Most loved', 'image' => 'assets/img/hc-durex.webp', 'source' => 'best_sellers',
                'link' => $hc ? route('category', $hc->slug, false) : ''],
            ['type' => 'products', 'title' => 'Featured Products', 'eyebrow' => 'Handpicked for you', 'image' => 'assets/img/ig-babydoll.webp', 'source' => 'featured', 'link' => route('search', [], false)],
        ];
        $names = ['cosmetic' => 'Cosmetics'];
        $ordered = collect(['inner-garments', 'cosmetic', 'jewelry', 'pets-food'])->map(fn ($slug) => $mains->firstWhere('slug', $slug))->filter()
            ->merge($mains->whereNotIn('slug', ['health-care', 'inner-garments', 'cosmetic', 'jewelry', 'pets-food']));
        foreach ($ordered as $c) {
            $list[] = ['type' => 'products', 'title' => $names[$c->slug] ?? $c->name_en, 'eyebrow' => 'Collection', 'source' => 'category', 'category_id' => $c->id];
        }
        $list[] = ['type' => 'info', 'title' => 'Discreet Packaging', 'text' => 'Your privacy, our priority. No product name on the box.'];
        foreach ($list as $i => &$item) $item['uid'] = 'd'.$i; // stable ids so the editor and its preview agree
        unset($item);
        return $this->normalizeAll($list);
    }

    /* ---------------- rendering ---------------- */

    private function cardQuery()
    {
        return Product::active()->with(['variants' => fn ($q) => $q->where('is_active', 1)]);
    }

    /**
     * Turn sections into render-ready blocks (products loaded, links/images resolved).
     * $preview keeps hidden and empty sections so the editor can show and select them.
     */
    public function resolve(array $sections, bool $preview = false): Collection
    {
        $categories = Category::whereIn('id', collect($sections)->pluck('category_id')->filter())->get()->keyBy('id');
        $flash = null;
        $blocks = collect();

        foreach ($sections as $s) {
            if (! $s['active'] && ! $preview) continue;
            $b = $s + ['products' => collect(), 'href' => $s['link'] ?: null, 'img' => $s['image'] ? asset($s['image']) : null, 'empty' => false];

            switch ($s['type']) {
                case 'hero':
                    $b['banners'] = Banner::where('position', 'hero')->where('is_active', 1)
                        ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                        ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                        ->orderBy('sort_order')->get();
                    $b['empty'] = $b['banners']->isEmpty();
                    break;

                case 'flash_sale':
                    $flash ??= FlashSale::running()->where('show_on_home', 1)->with('items')->first() ?: false;
                    $b['flash'] = $flash ?: null;
                    if ($flash) {
                        $b['products'] = $this->cardQuery()->whereIn('id', $flash->items->pluck('product_id'))->get();
                        $b['title'] = $flash->title_en;
                        $b['eyebrow'] = 'Ends '.$flash->ends_at->timezone('Asia/Dhaka')->format('j M, g:i A');
                    }
                    $b['href'] ??= route('search', ['flash' => 1]);
                    $b['img'] ??= asset('assets/img/hc-lube.webp');
                    $b['empty'] = $b['products']->isEmpty();
                    break;

                case 'products':
                    $cat = $s['category_id'] ? $categories->get($s['category_id']) : null;
                    $q = $this->cardQuery();
                    switch ($s['source']) {
                        case 'best_sellers': $q->where('is_best_seller', 1)->orderByDesc('sold_count'); break;
                        case 'featured': $q->where('is_featured', 1)->latest('id'); break;
                        case 'newest': $q->latest('id'); break;
                        case 'category':
                            if (! $cat) { $q->whereRaw('0 = 1'); break; }
                            $q->whereHas('categories', fn ($x) => $x->whereIn('categories.id', $cat->subtreeIds()))->orderByDesc('is_featured')->latest('id');
                            break;
                        case 'manual':
                            $ids = $s['product_ids'] ?: [0];
                            $q->whereIn('id', $ids)->orderByRaw('FIELD(id, '.implode(',', $ids).')');
                            break;
                    }
                    $b['products'] = $q->limit($s['limit'])->get();
                    $b['href'] ??= $cat ? route('category', $cat->slug) : route('search');
                    $b['img'] ??= $cat ? $cat->image_url : asset('assets/img/ig-babydoll.webp');
                    $b['title'] = $b['title'] ?: ($cat?->name_en ?? 'Products');
                    $b['empty'] = $b['products']->isEmpty();
                    break;

                case 'info':
                    break;
            }

            if ($b['empty'] && ! $preview) continue;
            $blocks->push($b);
        }
        return $blocks;
    }
}
