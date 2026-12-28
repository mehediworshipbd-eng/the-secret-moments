<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\HomeSection;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Home page sections, editable from the dashboard's Home Page editor.
 *
 * A section is a plain array:
 *   key, type (hero|flash|products|info), active, title, eyebrow, image, link,
 *   source (best|featured|new|category|manual), category_id, product_ids, limit, layout (grid|slider), text
 *
 * Published sections live in `home_sections`; the editor's unpublished work is a
 * JSON draft in storage/app/home-draft.json, so customers never see it.
 */
class HomeBuilder
{
    public const TYPES = ['hero', 'flash', 'products', 'info'];
    /** Which part of our own portrait photos a wide banner should show (top 0% to bottom 100%). */
    private const FOCUS = ['hc-durex' => 45, 'hc-lube' => 55, 'ig-babydoll' => 12, 'x-jewelry' => 72, 'x-pets-food' => 14, 'cat-cosmetic' => 55, 'cat-jewelry' => 72, 'cat-pets-food' => 20];
    public const SOURCES = ['best' => 'Best sellers', 'featured' => 'Featured products', 'new' => 'Newest products', 'category' => 'From a category', 'manual' => 'Pick products by hand'];

    /** Sections customers see. */
    public function published(): array
    {
        $rows = Cache::rememberForever('home_sections', fn () => HomeSection::orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (HomeSection $h) => $this->normalize(['type' => $h->type, 'active' => $h->is_active, 'title' => $h->title_en] + ($h->settings ?? [])))
            ->all());

        return $rows ?: $this->defaults();
    }

    public function draft(): ?array
    {
        $raw = is_file($this->draftFile()) ? file_get_contents($this->draftFile()) : null;
        $d = $raw ? json_decode($raw, true) : null;
        return is_array($d) ? array_map(fn ($s) => $this->normalize($s), $d) : null;
    }

    public function saveDraft(array $sections): array
    {
        $sections = $this->clean($sections);
        file_put_contents($this->draftFile(), json_encode($sections), LOCK_EX);
        return $sections;
    }

    public function discardDraft(): void
    {
        @unlink($this->draftFile());
    }

    private function draftFile(): string
    {
        return storage_path('app/home-draft.json');
    }

    public function publish(array $sections): void
    {
        $sections = $this->clean($sections);
        DB::transaction(function () use ($sections) {
            HomeSection::query()->delete();
            foreach ($sections as $i => $s) {
                HomeSection::create([
                    'type' => $s['type'], 'title_en' => $s['title'], 'is_active' => $s['active'], 'sort_order' => $i,
                    'settings' => collect($s)->except(['type', 'active', 'title'])->all(),
                ]);
            }
        });
        $this->discardDraft();
        Cache::forget('home_sections');
    }

    /** Validate and tidy what the editor sends. */
    public function clean(array $sections): array
    {
        $out = [];
        $seen = ['hero' => 0, 'flash' => 0];
        foreach (array_slice($sections, 0, 40) as $s) {
            if (! is_array($s) || ! in_array($s['type'] ?? null, self::TYPES, true)) continue;
            if (isset($seen[$s['type']]) && $seen[$s['type']]++) continue; // one hero, one flash
            $out[] = $this->normalize($s);
        }
        return $out;
    }

    public function normalize(array $s): array
    {
        $str = fn ($v, $max) => Str::limit(trim(strip_tags((string) ($v ?? ''))), $max, '');
        $image = $str($s['image'] ?? '', 255);
        if ($image !== '' && ! preg_match('#^(uploads|assets)/[\w\-/.]+$#', $image)) $image = '';
        $link = $str($s['link'] ?? '', 255);
        if ($link !== '' && ! preg_match('#^(/|https?://)#', $link)) $link = '/'.$link;

        return [
            'key' => preg_replace('/[^\w-]/', '', (string) ($s['key'] ?? '')) ?: 's'.Str::lower(Str::random(8)),
            'type' => $s['type'] ?? 'products',
            'active' => filter_var($s['active'] ?? true, FILTER_VALIDATE_BOOL),
            'title' => $str($s['title'] ?? '', 80),
            'eyebrow' => $str($s['eyebrow'] ?? '', 60),
            'image' => $image,
            'link' => $link,
            'banner' => ($s['banner'] ?? '') === 'full' && $image !== '' ? 'full' : 'split',
            'source' => array_key_exists($s['source'] ?? '', self::SOURCES) ? $s['source'] : 'featured',
            'category_id' => (int) ($s['category_id'] ?? 0) ?: null,
            'product_ids' => array_values(array_slice(array_unique(array_filter(array_map('intval', (array) ($s['product_ids'] ?? [])))), 0, 24)),
            'limit' => max(2, min(24, (int) ($s['limit'] ?? 8))),
            'layout' => in_array($s['layout'] ?? '', ['grid', 'slider'], true) ? $s['layout'] : 'grid',
            'text' => $str($s['text'] ?? '', 300),
        ];
    }

    /** The home page as it was before the editor: used until something is published. */
    public function defaults(): array
    {
        $mains = Category::whereNull('parent_id')->where('is_active', 1)->where('show_on_home', 1)->orderBy('sort_order')->get();
        $list = [['type' => 'hero', 'title' => 'Hero banner slider'], ['type' => 'flash', 'title' => '', 'image' => 'assets/img/hc-lube.webp']];
        $hc = $mains->firstWhere('slug', 'health-care') ?? $mains->first();
        if ($hc) {
            $list[] = ['type' => 'products', 'title' => 'Hot Products', 'eyebrow' => 'Most loved', 'image' => 'assets/img/cb-hot-products.webp', 'banner' => 'full', 'link' => '/c/'.$hc->slug, 'source' => 'best'];
        }
        $list[] = ['type' => 'products', 'title' => 'Featured Products', 'eyebrow' => 'Handpicked for you', 'image' => 'assets/img/cb-featured-products.webp', 'banner' => 'full', 'link' => '/search', 'source' => 'featured'];
        $first = ['health-care', 'inner-garments', 'cosmetic', 'jewelry', 'pets-food'];
        $ordered = collect($first)->map(fn ($slug) => $mains->firstWhere('slug', $slug))->filter()
            ->concat($mains->whereNotIn('slug', $first));
        $lines = ['health-care' => 'Private care, packed discreetly', 'inner-garments' => 'Lace, satin and everyday comfort', 'cosmetic' => 'Makeup, skin care and fragrance', 'jewelry' => 'For her, and for gifting', 'pets-food' => 'For cats, dogs and birds'];
        $photos = ['health-care' => 'assets/img/cb-health-care.webp', 'inner-garments' => 'assets/img/cb-inner-garments.webp', 'cosmetic' => 'assets/img/cb-cosmetic.webp', 'jewelry' => 'assets/img/cb-jewelry.webp', 'pets-food' => 'assets/img/cb-pets-food.webp'];
        foreach ($ordered as $c) {
            $list[] = ['type' => 'products', 'title' => $c->slug === 'cosmetic' ? 'Cosmetics' : $c->name_en, 'eyebrow' => $lines[$c->slug] ?? '', 'image' => $photos[$c->slug] ?? '', 'banner' => isset($photos[$c->slug]) ? 'full' : 'split', 'link' => '/c/'.$c->slug, 'source' => 'category', 'category_id' => $c->id];
        }
        $list[] = ['type' => 'info', 'title' => 'Discreet Packaging', 'text' => 'Your privacy, our priority. No product name on the box.'];

        return array_map(fn ($s) => $this->normalize($s + ['key' => 'd'.substr(md5(json_encode($s)), 0, 8)]), $list);
    }

    private function cardQuery()
    {
        return Product::active()->with(['variants' => fn ($q) => $q->where('is_active', 1)]);
    }

    /** Everything a section's view needs. */
    public function resolve(array $s): array
    {
        $data = ['s' => $s];
        switch ($s['type']) {
            case 'hero':
                $data['banners'] = Banner::where('position', 'hero')->where('is_active', 1)
                    ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                    ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                    ->orderBy('sort_order')->get();
                break;
            case 'flash':
                $flash = FlashSale::running()->where('show_on_home', 1)->with('items')->first();
                $data['flash'] = $flash;
                $data['products'] = $flash ? $this->cardQuery()->whereIn('id', $flash->items->pluck('product_id'))->get() : collect();
                $data['banner'] = $flash ? ['title' => $s['title'] ?: $flash->title_en, 'eyebrow' => $s['eyebrow'] ?: 'Ends '.$flash->ends_at->timezone('Asia/Dhaka')->format('j M, g:i A'),
                    'img' => asset($s['image'] ?: 'assets/img/hc-lube.webp'), 'href' => $this->url($s['link']) ?: route('search', ['flash' => 1])] : null;
                break;
            case 'products':
                $cat = $s['source'] === 'category' && $s['category_id'] ? Category::find($s['category_id']) : null;
                $q = $this->cardQuery();
                $products = match ($s['source']) {
                    'best' => $q->where('is_best_seller', 1)->orderByDesc('sold_count')->limit($s['limit'])->get(),
                    'new' => $q->latest('id')->limit($s['limit'])->get(),
                    'category' => $cat ? $q->whereHas('categories', fn ($w) => $w->whereIn('categories.id', $cat->subtreeIds()))->orderByDesc('is_featured')->latest('id')->limit($s['limit'])->get() : collect(),
                    'manual' => $s['product_ids'] ? $q->whereIn('id', $s['product_ids'])->get()->sortBy(fn ($p) => array_search($p->id, $s['product_ids']))->values()->take($s['limit']) : collect(),
                    default => $q->where('is_featured', 1)->latest('id')->limit($s['limit'])->get(),
                };
                $data['products'] = $products;
                $data['banner'] = [
                    'title' => $s['title'] ?: ($cat?->name_en ?? 'Products'), 'eyebrow' => $s['eyebrow'],
                    'img' => $s['image'] ? asset($s['image']) : ($cat ? $cat->image_url : asset('assets/img/ig-babydoll.webp')),
                    'href' => $this->url($s['link']) ?: ($cat ? route('category', $cat->slug) : route('search')),
                ];
                break;
        }
        if (! empty($data['banner'])) {
            $data['banner']['focus'] = self::FOCUS[pathinfo($data['banner']['img'], PATHINFO_FILENAME)] ?? 40;
            $data['banner']['full'] = $s['banner'] === 'full' ? $this->fullBanner($s['image']) : null;
        }

        return $data;
    }

    /** A ready-made banner with its own lettering: real size (so the page does not jump) and a small file for phones. */
    private function fullBanner(string $image): ?array
    {
        $size = @getimagesize(public_path($image));
        if (! $size) return null;
        $sm = preg_replace('/(\.\w+)$/', '-sm$1', $image);
        $smSize = @getimagesize(public_path($sm));

        return ['w' => $size[0], 'h' => $size[1], 'srcset' => $smSize ? asset($sm).' '.$smSize[0].'w, '.asset($image).' '.$size[0].'w' : null];
    }

    /** View data for a list of sections. $preview keeps hidden/empty ones so the editor can show them. */
    public function blocks(array $sections, bool $preview = false): array
    {
        $out = [];
        $firstGrid = true;
        foreach ($sections as $s) {
            $d = $this->resolve($s);
            $d['show'] = $this->visible($s, $d) || ($preview && $this->visible(['active' => true] + $s, $d));
            if (! $d['show'] && ! $preview) continue;
            if ($s['type'] === 'products' && $d['show']) { $d['lazyFrom'] = $firstGrid ? 2 : 0; $firstGrid = false;
            }
            $out[] = $d + ['preview' => $preview];
        }
        return $out;
    }

    /** Should this section appear on the live site? */
    public function visible(array $s, array $data): bool
    {
        return $s['active'] && match ($s['type']) {
            'hero' => $data['banners']->count() > 0,
            'flash' => (bool) $data['flash'] && $data['products']->count() > 0,
            'products' => $data['products']->count() > 0,
            default => $s['title'] !== '' || $s['text'] !== '',
        };
    }

    private function url(string $link): string
    {
        return $link === '' ? '' : (str_starts_with($link, 'http') ? $link : url($link));
    }
}
