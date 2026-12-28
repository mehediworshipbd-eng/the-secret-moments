<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;

/**
 * Reads shapelingerie.com (a Shopify shop) into rows for ProductImporter: names, prices, colours,
 * sizes, facts tables and full-size photos. Our category and the short line of each product are in
 * config/import_shapelingerie.php; their marketing text, contact links and logo are not copied.
 */
class ShapeLingerieClient
{
    private const SITE = 'https://shapelingerie.com';
    private const MIN_WIDTH = 700;   // smaller photos look soft on the product page
    private const MAX_PHOTOS = 24;

    /** @return array<int, array> every product of the shop, as Shopify gives it */
    public function products(): array
    {
        $all = [];
        for ($page = 1; $page <= 20; $page++) {
            $res = Http::timeout(60)->retry(3, 1500, throw: false)->withHeaders(['User-Agent' => 'Mozilla/5.0 (product import)'])
                ->get(self::SITE.'/products.json', ['limit' => 250, 'page' => $page]);
            if (! $res->successful() || ! is_array($res->json('products'))) throw new \RuntimeException('shapelingerie.com did not answer ('.$res->status().')');
            array_push($all, ...$res->json('products'));
            if (count($res->json('products')) < 250) break;
        }
        return $all;
    }

    /** One product -> its row, then one row per colour / size. */
    public function rows(array $p): array
    {
        $info = config('import_shapelingerie.products.'.$p['handle'], []);
        $sku = 'SHP-'.$p['id'];
        $option = trim(implode(' / ', $p['variants'][0] ? $this->options($p['variants'][0]) : []));
        $row = [
            'name' => str_replace(' | ', ': ', trim($p['title'])), 'sku' => $sku,
            'category' => $info[0] ?? 'Inner Garments', 'price' => $p['variants'][0]['price'] ?? '', 'regular_price' => $p['variants'][0]['compare_at_price'] ?? '',
            'cost_price' => '', 'stock' => '', 'brand' => $p['vendor'] ?? '',
            'short_description' => $info[1] ?? '', 'description' => $this->facts($p['body_html'] ?? ''),
            'images' => implode(' | ', $this->photos($p)), 'status' => '', 'variant_label' => '', 'parent_sku' => '',
            'in_stock' => collect($p['variants'])->contains('available', true) ? 'yes' : 'no',
            'source_url' => self::SITE.'/products/'.$p['handle'],
        ];
        if ($option === '' || $option === 'Default Title') return [$row];

        $rows = [$row];
        foreach ($p['variants'] as $v) {
            $rows[] = array_merge(array_fill_keys(array_keys($row), ''), [
                'name' => $row['name'], 'sku' => 'SHP-'.$v['id'], 'price' => $v['price'], 'regular_price' => $v['compare_at_price'] ?? '',
                'images' => $this->url($v['featured_image']['src'] ?? ''), 'variant_label' => implode(' / ', $this->options($v)), 'parent_sku' => $sku,
                'in_stock' => ! empty($v['available']) ? 'yes' : 'no',
            ]);
        }
        return $rows;
    }

    private function options(array $v): array
    {
        return array_values(array_filter([$v['option1'] ?? null, $v['option2'] ?? null, $v['option3'] ?? null], 'strlen'));
    }

    /** Full-size photos, shared fairly between the colours when there are too many; tall photos come before square ones. */
    private function photos(array $p): array
    {
        $all = collect($p['images']);
        $big = $all->filter(fn ($i) => ($i['width'] ?? 0) >= self::MIN_WIDTH);
        if ($big->isEmpty()) $big = $all;
        // the shop lists photos colour by colour, each colour starting with the photo its options point at
        $starts = collect($p['variants'])->pluck('featured_image.src')->filter()->flip();
        $groups = []; $g = 0;
        foreach ($big as $i) { if (isset($starts[$i['src']])) $g++; $groups[$g][] = $i['src']; }
        $keep = [];
        for ($n = 0; $n < 100 && count($keep) < self::MAX_PHOTOS; $n++) {
            foreach ($groups as $list) if (isset($list[$n]) && count($keep) < self::MAX_PHOTOS) $keep[$list[$n]] = true;
        }
        return $big->filter(fn ($i) => isset($keep[$i['src']]))->sortBy(fn ($i) => $i['width'] / max(1, $i['height']) > 0.9 ? 1 : 0)
            ->map(fn ($i) => $this->url($i['src']))->values()->all();
    }

    /** The same photo from the shop's own address (cdn.shopify.com serves an identical file). */
    private function url(string $src): string
    {
        return preg_replace('#^https://cdn\.shopify\.com/s/files/(\d+/)+#', self::SITE.'/cdn/shop/', $src);
    }

    /** Only the fact tables (fabric, straps, size chart, care). */
    private function facts(string $html): string
    {
        preg_match_all('#<table.*?</table>#is', $html, $tables);
        $out = '';
        foreach ($tables[0] as $table) {
            preg_match_all('#<tr.*?</tr>#is', $table, $trs);
            $body = '';
            foreach ($trs[0] as $tr) {
                preg_match_all('#<t[dh].*?</t[dh]>#is', $tr, $cells);
                $cells = array_map(fn ($c) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($c), ENT_QUOTES | ENT_HTML5))), $cells[0]);
                // stock and shipping promises are theirs, not ours; colours are chosen above
                if (! $cells || preg_match('/^(shipping|colou?rs?)$/i', $cells[0])) continue;
                $cells = array_map(fn ($c) => trim(preg_replace(['/\s*See the size guide on this page\.?/i', '/^Sizes (?=S to)/', '/(?<=XL)\.$/'], '', $c)), $cells);
                $body .= '<tr>'.implode('', array_map(fn ($c) => '<td>'.e($c).'</td>', $cells)).'</tr>';
            }
            if ($body) $out .= ($out ? '<h3>Size chart</h3>' : '').'<table><tbody>'.$body.'</tbody></table>';
        }
        return $out;
    }
}
