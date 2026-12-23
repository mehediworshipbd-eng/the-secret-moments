<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reads clovia.com (a custom store, not WooCommerce) into rows for ProductImporter.
 * Category listing pages carry a schema.org ItemList; product pages carry price, MRP,
 * photos, sizes and the description. Only Clovia sections that match one of OUR
 * categories are read (SECTIONS), so every product lands in our own category tree.
 */
class CloviaClient
{
    private const SITE = 'https://www.clovia.com';

    /**
     * Our category path => Clovia listing paths. Order matters: a product listed in
     * several sections goes into the first one here, so specific types come before
     * the catch-all of each group.
     */
    public const SECTIONS = [
        'Inner Garments > Bras > Push Up' => ['bras/push-up-bra'],
        'Inner Garments > Bras > Strapless / Convertible' => ['bras/strapless-multiway-bras', 'bras/detachable-straps-1', 'bras/tube-bra'],
        'Inner Garments > Bras > Balconette / Demi' => ['bras/balconette-bras', 'bras/demi-cup-bras'],
        'Inner Garments > Bras > Lace' => ['bras/lace-bras'],
        'Inner Garments > Bras > T-Shirt' => ['bras/t-shirt-bras'],
        'Inner Garments > Bras > Full Cover' => ['bras/full-coverage-bras', 'bras/full-figure-bra'],
        'Inner Garments > Bras > Wireless' => ['bras/non-wire-bra'],
        'Inner Garments > Bras' => ['bras'],
        'Inner Garments > Panties > Thong / G-String' => ['panties/thongs'],
        'Inner Garments > Panties > Bikini' => ['panties/bikini-briefs'],
        'Inner Garments > Panties > Lace' => ['panties/lace-panties'],
        'Inner Garments > Panties > Seamless' => ['panties/seamless-panties'],
        'Inner Garments > Panties > Boy Shorts' => ['panties/boy-shorts-briefs', 'panties/boy-leg-shorts'],
        'Inner Garments > Panties > Brief / Hipster' => ['panties/hipster-panties', 'panties/mid-waist-brief'],
        'Inner Garments > Shape > Tummy Tucker' => ['shape-wear/tummy-tucker-1', 'panties/tummy-tucker-panties'],
        'Inner Garments > Panties' => ['panties'],
        'Inner Garments > Nightwear > Baby Dolls' => ['nightwear/babydoll-chemise'],
        'Inner Garments > Nightwear > Pajamas' => ['nightwear/pajamas-1', 'nightwear/top-pyjama-set'],
        'Inner Garments > Nightwear > Shorts' => ['nightwear/shorts', 'nightwear/top-shorts-set'],
        'Inner Garments > Nightwear > Wraps / Gowns' => ['nightwear/nightie-robe-sets'],
        'Inner Garments > Nightwear > Nightwear Sets' => ['nightwear/night-suits'],
        'Inner Garments > Nightwear > Lace' => ['nightwear/lace-nightwear'],
        'Inner Garments > Nightwear > Camis / Tanks / Tops' => ['nightwear/camisoles', 'nightwear/t-shirts'],
        'Inner Garments > Nightwear > Cotton' => ['nightwear/cotton-night-dress'],
        'Inner Garments > Nightwear' => ['nightwear'],
        'Inner Garments > Swim' => ['swimwear'],
        'Inner Garments > Shape > Hip & Thigh Cover' => ['shape-wear/thigh-shaper'],
        'Inner Garments > Shape' => ['shape-wear'],
    ];

    /** @param float $rate rupee -> taka multiplier for prices */
    public function __construct(private float $rate = 1.0, private int $delayMs = 250) {}

    private function html(string $url): string
    {
        usleep($this->delayMs * 1000);
        $res = Http::timeout(60)->retry(3, 2000, throw: false)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) product import', 'Accept-Language' => 'en'])
            ->get($url);
        return $res->successful() ? $res->body() : '';
    }

    /** @return array<int, array> every schema.org JSON-LD block on the page */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script[^>]*application/ld\+json[^>]*>(.*?)</script>#is', $html, $m);
        $out = [];
        foreach ($m[1] as $raw) {
            // raw line breaks/tabs inside their strings and trailing commas break json_decode
            $d = json_decode(trim($raw), true) ?? json_decode(preg_replace('/,\s*([}\]])/', '$1', preg_replace('/[\x00-\x1F]+/', ' ', trim($raw))), true);
            if (is_array($d)) $out[] = $d;
        }
        return $out;
    }

    /**
     * Product links of one listing (all pages).
     * @return array<string, array{url: string, name: string, sku: string}> keyed by SKU
     */
    public function listing(string $path, int $limit = 0): array
    {
        $items = [];
        for ($page = 1; $page <= 300; $page++) {
            $html = $this->html(self::SITE.'/'.trim($path, '/').'/s/'.($page > 1 ? '?page='.$page : ''));
            $new = 0; $total = null;
            foreach ($this->jsonLd($html) as $d) {
                if (($d['@type'] ?? '') !== 'CollectionPage') continue;
                $total = (int) ($d['mainEntity']['numberOfItems'] ?? 0);
                foreach ($d['mainEntity']['itemListElement'] ?? [] as $el) {
                    $p = $el['item'] ?? [];
                    $sku = trim((string) ($p['sku'] ?? ''));
                    if ($sku === '' || isset($items[$sku])) continue;
                    $items[$sku] = ['url' => (string) ($p['url'] ?? ''), 'name' => html_entity_decode((string) ($p['name'] ?? ''), ENT_QUOTES), 'sku' => $sku];
                    $new++;
                }
            }
            if ($limit && count($items) >= $limit) return array_slice($items, 0, $limit, true);
            if ($new === 0 || ($total !== null && count($items) >= $total)) break;
        }
        return $items;
    }

    /** Full details of one product -> our CSV rows (main row + one row per size). */
    public function productRows(string $url, string $category, string $sku): array
    {
        $html = $this->html($url);
        if ($html === '') return [];
        $p = collect($this->jsonLd($html))->first(fn ($d) => ($d['@type'] ?? '') === 'Product');
        if (! $p) return [];

        $offer = $p['offers'] ?? [];
        $sell = (float) ($offer['price'] ?? 0);
        $mrp = (float) ($offer['priceSpecification']['price'] ?? 0);
        $taka = fn (float $inr) => $inr > 0 ? (string) round($inr * $this->rate) : '';
        $inStock = ! str_contains(strtolower((string) ($offer['availability'] ?? '')), 'outofstock');

        $images = collect((array) ($p['image'] ?? []))->map(fn ($i) => is_array($i) ? ($i['contentUrl'] ?? $i['url'] ?? '') : $i)
            ->filter()->unique()->take(5)->implode(' | ');

        // description: the text block inside the Description tab (after Item Code / MRP / Selling Price)
        $desc = '';
        if (preg_match('#id="DescriptionTab"(.*?)(?:<section class="mnfData"|id="SuitableTab")#is', $html, $tab)) {
            preg_match_all('#<div class="prdetail">(.*?)</div>\s*(?=<div|<section|$)#is', $tab[1], $blocks);
            foreach ($blocks[1] as $b) if (! str_contains($b, 'Item Code')) $desc .= $b;
        }
        $desc = trim($desc) ?: (string) ($p['description'] ?? '');

        preg_match_all('#class="sizeText[^"]*">\s*([^<]+?)\s*<#', $html, $sz);
        $sizes = array_values(array_unique(array_filter(array_map('trim', $sz[1]))));

        $name = html_entity_decode((string) ($p['name'] ?? ''), ENT_QUOTES);
        $main = [
            'name' => $name, 'sku' => 'CL-'.$sku, 'category' => $category,
            'price' => $taka($sell), 'regular_price' => $mrp > $sell ? $taka($mrp) : '', 'cost_price' => '', 'stock' => '',
            'brand' => 'Clovia', 'short_description' => trim(($p['color'] ?? '') ? 'Colour: '.$p['color'] : ''),
            'description' => $desc, 'images' => $images, 'status' => '', 'variant_label' => '', 'parent_sku' => '',
            'in_stock' => $inStock ? 'yes' : 'no', 'source_url' => $url,
        ];
        if (count($sizes) <= 1) {
            if ($sizes) $main['short_description'] = trim($main['short_description'].' · Size: '.$sizes[0], ' ·');
            return [$main];
        }
        $rows = [$main];
        foreach ($sizes as $s) {
            $rows[] = array_merge(array_fill_keys(array_keys($main), ''), [
                'name' => $name, 'sku' => 'CL-'.$sku.'-'.Str::upper(Str::slug($s, '')), 'price' => $main['price'],
                'regular_price' => $main['regular_price'], 'variant_label' => $s, 'parent_sku' => 'CL-'.$sku, 'in_stock' => $main['in_stock'],
            ]);
        }
        return $rows;
    }

    /**
     * Step 1: which products to read, from the listings of every section. A product listed in several
     * sections is kept once (first section wins). $progress(string $message) is called per section.
     * @return array<string, array{url: string, name: string, sku: string, category: string}>
     */
    public function pick(?callable $progress = null, int $limitPerSection = 0, ?array $only = null): array
    {
        $picked = [];
        foreach (self::SECTIONS as $ours => $paths) {
            if ($only && ! collect($only)->contains(fn ($o) => stripos($ours, trim($o)) !== false)) continue;
            $n = 0;
            foreach ($paths as $path) {
                foreach ($this->listing($path, $limitPerSection) as $sku => $item) {
                    if (isset($picked[$sku])) continue;
                    $picked[$sku] = $item + ['category' => $ours];
                    $n++;
                }
            }
            if ($progress) $progress("{$ours}: {$n} products");
        }
        return $picked;
    }
}
