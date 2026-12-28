<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reads a WooCommerce shop's public Store API (/wp-json/wc/store/v1) and turns the products
 * of one category (and its sub-categories) into rows for ProductImporter / our CSV template.
 */
class WooStoreClient
{
    private array $cats = [];
    private ?string $base = null;

    public function __construct(private string $site, private string $skuPrefix = 'WC-')
    {
        $this->site = rtrim(preg_match('#^https?://#', $site) ? $site : 'https://'.$site, '/');
    }

    private function get(string $path, array $query = []): array
    {
        // newer WooCommerce: wc/store/v1, older shops: wc/store
        foreach ($this->base ? [$this->base] : ['wc/store/v1', 'wc/store'] as $base) {
            $res = Http::timeout(60)->retry(3, 1500, fn ($e) => ! $e instanceof \Illuminate\Http\Client\RequestException || $e->response->serverError(), throw: false)
                ->acceptJson()->withHeaders(['User-Agent' => 'Mozilla/5.0 (product import)'])
                ->get($this->site.'/wp-json/'.$base.'/'.$path, $query);
            if ($res->successful() && is_array($res->json())) { $this->base = $base; return $res->json(); }
            if ($this->base) break;
        }
        throw new \RuntimeException('The shop did not answer ('.($res->status() ?? 'no response').'). Is it a WooCommerce shop?');
    }

    /** All categories, keyed by id, with a readable "Parent > Child" path. */
    public function categories(): array
    {
        if ($this->cats) return $this->cats;
        for ($page = 1; $page < 50; $page++) {
            $batch = $this->get('products/categories', ['per_page' => 100, 'page' => $page]);
            foreach ($batch as $c) $this->cats[$c['id']] = ['id' => $c['id'], 'name' => html_entity_decode($c['name'], ENT_QUOTES), 'slug' => $c['slug'], 'parent' => $c['parent'], 'count' => $c['count'] ?? 0];
            if (count($batch) < 100) break;
        }
        return $this->cats;
    }

    public function path(int $id): string
    {
        $names = [];
        for ($guard = 0; $id && isset($this->cats[$id]) && $guard < 10; $guard++) { array_unshift($names, $this->cats[$id]['name']); $id = $this->cats[$id]['parent']; }
        return implode(' > ', $names);
    }

    /** Products in a category (by slug) and every category under it. Calls $progress($done) per page. */
    public function products(string $categorySlug, ?callable $progress = null, int $limit = 0): array
    {
        $rows = [];
        for ($page = 1; $page < 200; $page++) {
            [$batch, $more] = $this->productsPage($categorySlug, $page);
            array_push($rows, ...$batch);
            if ($progress) $progress(count($rows));
            if ($limit && count($rows) >= $limit) return array_slice($rows, 0, $limit);
            if (! $more) break;
        }
        return $rows;
    }

    /** One page (100 products) as CSV rows. @return array{0: array, 1: bool} [rows, has more pages] */
    public function productsPage(string $categorySlug, int $page): array
    {
        $this->categories();
        $query = ['per_page' => 100, 'page' => $page];
        if ($categorySlug !== 'all') { // "all" = the whole shop; the importer then keeps only what matches our categories
            $cat = collect($this->cats)->firstWhere('slug', $categorySlug);
            if (! $cat) throw new \RuntimeException("Category \"{$categorySlug}\" not found on {$this->site}");
            $query['category'] = $cat['id'];
        }
        $batch = $this->get('products', $query);
        $rows = [];
        foreach ($batch as $p) array_push($rows, ...$this->rows($p));
        return [$rows, count($batch) === 100];
    }

    /** One Store API product -> one CSV row, plus one row per variation for variable products. */
    private function rows(array $p): array
    {
        // their SKU is often just the post id: prefix it so it never clashes with our own SKUs
        $sku = trim((string) ($p['sku'] ?? ''));
        $sku = $sku === '' || ctype_digit($sku) ? $this->skuPrefix.($sku ?: $p['id']) : $sku;
        $paths = collect($p['categories'] ?? [])->map(fn ($c) => $this->path((int) $c['id']))->filter()->unique()->implode(' | ');
        $money = function ($v) use ($p) {
            if ($v === null || $v === '') return '';
            $unit = (int) ($p['prices']['currency_minor_unit'] ?? 0);
            return (string) round(((int) $v) / (10 ** $unit), 2);
        };
        $price = $money($p['prices']['price'] ?? null);
        $regular = $money($p['prices']['regular_price'] ?? null);
        $brand = collect($p['brands'] ?? [])->pluck('name')->first() ?? '';
        $row = [
            'name' => html_entity_decode($p['name'] ?? '', ENT_QUOTES),
            'sku' => $sku,
            'category' => $paths,
            'price' => $price,
            'regular_price' => $regular !== $price ? $regular : '',
            'cost_price' => '',
            'stock' => '',
            'brand' => html_entity_decode((string) $brand, ENT_QUOTES),
            'short_description' => trim(strip_tags(html_entity_decode($p['short_description'] ?? '', ENT_QUOTES))),
            'description' => $p['description'] ?? '',
            'images' => collect($p['images'] ?? [])->pluck('src')->filter()->implode(' | '),
            'status' => '',
            'variant_label' => '',
            'parent_sku' => '',
            'in_stock' => ! empty($p['is_in_stock']) ? 'yes' : 'no',
            'source_url' => $p['permalink'] ?? '',
        ];
        $rows = [$row];

        if (($p['type'] ?? '') === 'variable' && ! empty($p['variations'])) {
            foreach ($p['variations'] as $v) {
                $label = collect($v['attributes'] ?? [])->pluck('value')->filter()->map(fn ($x) => Str::headline($x))->implode(' / ');
                $detail = $this->get('products/'.$v['id']);
                $vp = fn ($k) => isset($detail['prices'][$k]) ? $money($detail['prices'][$k]) : '';
                $rows[] = array_merge(array_fill_keys(array_keys($row), ''), [
                    'name' => $row['name'], // some shops give every variation the main product's SKU: then make one from the variation id
                    'sku' => ($vs = trim((string) ($detail['sku'] ?? ''))) !== '' && ! ctype_digit($vs) && $vs !== $sku ? $vs : $sku.'-'.$v['id'],
                    'price' => $vp('price'), 'regular_price' => $vp('regular_price') !== $vp('price') ? $vp('regular_price') : '',
                    'variant_label' => $label ?: 'Option '.$v['id'], 'parent_sku' => $sku,
                    'in_stock' => ! empty($detail['is_in_stock']) ? 'yes' : 'no',
                ]);
            }
        }
        return $rows;
    }

    public static function writeCsv(string $file, array $rows, bool $append = false): void
    {
        @mkdir(dirname($file), 0775, true);
        $head = array_merge(ProductImporter::TEMPLATE_HEADER, ['in_stock', 'source_url']);
        $new = ! $append || ! is_file($file);
        $fh = fopen($file, $new ? 'w' : 'a');
        if ($new) {
            fwrite($fh, "\xEF\xBB\xBF"); // Excel opens UTF-8 correctly
            fputcsv($fh, $head, ',', '"', '');
        }
        foreach ($rows as $r) fputcsv($fh, array_map(fn ($h) => $r[$h] ?? '', $head), ',', '"', '');
        fclose($fh);
    }
}
