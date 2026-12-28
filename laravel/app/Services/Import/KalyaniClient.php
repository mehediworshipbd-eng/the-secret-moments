<?php

namespace App\Services\Import;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reads a collection page (all-sets, panties) of kalyaniinnerwear.com (a Shopify shop) into rows for ProductImporter.
 * Every colour is its own product there, and stays so here. Prices are rupees x rate. Names, short
 * lines and facts of each model are in config/import_kalyani.php; their marketing text is not copied.
 */
class KalyaniClient
{
    private const SITE = 'https://kalyaniinnerwear.com';

    public function __construct(private float $rate = 1.28, private string $collection = 'all-sets') {}

    public function products(): array
    {
        $res = Http::timeout(60)->retry(3, 1500, throw: false)->withHeaders(['User-Agent' => 'Mozilla/5.0 (product import)'])
            ->get(self::SITE.'/collections/'.$this->collection.'/products.json', ['limit' => 250]);
        if (! $res->successful() || ! is_array($res->json('products'))) throw new \RuntimeException('kalyaniinnerwear.com did not answer ('.$res->status().')');
        return $res->json('products');
    }

    /** One product -> its row, then one row per size. */
    public function rows(array $p): array
    {
        $title = Str::after($p['title'], 'Kalyani '); // "Kalyani 50002 Mid Coverage ..."
        $key = Str::lower(strtok($title, ' '));
        $model = config('import_kalyani.models.'.(config('import_kalyani.numbers')[$key] ?? $key));
        $color = $this->collection === 'panties' ? $this->packColors($p) : $this->color($p['title']);
        $name = ($model ? str_replace('{no}', $key, $model['name']) : trim(Str::before($title, '|'))).($color ? ', '.$color : '');
        $taka = fn ($inr) => (float) $inr > 0 ? (string) round((float) $inr * $this->rate) : '';
        $was = fn (array $v) => (float) ($v['compare_at_price'] ?? 0) > (float) $v['price'] ? $taka($v['compare_at_price']) : '';
        $sizeKey = 'option'.(1 + (int) collect($p['options'] ?? [])->search(fn ($o) => Str::lower($o['name']) === 'size'));
        $first = $p['variants'][0];
        $sku = 'KAL-'.$p['id'];
        $main = [
            'name' => $name, 'sku' => $sku, 'category' => $model['category'] ?? config('import_kalyani.categories.'.$this->collection),
            'price' => $taka($first['price']), 'regular_price' => $was($first), 'cost_price' => '', 'stock' => '',
            'brand' => 'Kalyani', 'short_description' => $model['line'] ?? '',
            'description' => $model ? '<table><tbody>'.collect($model['facts'])->map(fn ($v, $k) => '<tr><td>'.e($k).'</td><td>'.e($v).'</td></tr>')->implode('').'</tbody></table>' : '',
            'images' => $this->featureFirst($p)->reject(fn ($i) => preg_match('#/DellaSet[^/]*$#', $i['src'])) // an advert with their logo, always in one colour
                ->map(fn ($i) => preg_replace('#^https://cdn\.shopify\.com/s/files/(\d+/)+#', self::SITE.'/cdn/shop/', $i['src']))->implode(' | '),
            'status' => '', 'variant_label' => '', 'parent_sku' => '',
            'in_stock' => collect($p['variants'])->contains('available', true) ? 'yes' : 'no', 'source_url' => self::SITE.'/products/'.$p['handle'],
        ];
        $rows = [$main];
        foreach ($p['variants'] as $v) {
            $rows[] = array_merge(array_fill_keys(array_keys($main), ''), [
                'name' => $name, 'sku' => 'KAL-'.$v['id'], 'price' => $taka($v['price']), 'regular_price' => $was($v),
                'variant_label' => empty($p['options']) ? ($v['option2'] ?: $v['option1']) : $v[$sizeKey], // some list the colour before the size
                'parent_sku' => $sku, 'in_stock' => ! empty($v['available']) ? 'yes' : 'no',
            ]);
        }
        return $rows;
    }

    /** The photo of the whole model, picked by eye, goes first: it becomes the product's main photo. */
    private function featureFirst(array $p): Collection
    {
        $start = config('import_kalyani.feature.'.$p['id']);
        return collect($p['images'])->sortBy(fn ($i) => $start && Str::startsWith(basename($i['src']), $start) ? 0 : 1)->values();
    }

    /** "COFFEE ORANGE RUST NAVY BLUE" => "Coffee / Orange Rust / Navy Blue"; three times the same => once; prints => none. */
    private function packColors(array $p): string
    {
        $i = collect($p['options'])->search(fn ($o) => str_contains(Str::lower($o['name']), 'color'));
        $text = $i === false ? '' : $p['options'][$i]['values'][0];
        $names = config('import_kalyani.pack_colors');
        preg_match_all('/'.collect($names)->keys()->map(fn ($k) => preg_quote($k, '/'))->implode('|').'/i', $text, $m);
        return collect($m[0])->map(fn ($c) => $names[Str::upper($c)])->unique()->implode(' / ');
    }

    /** "... Set | L.Wine" => "Light Wine", "... Set-DARK VOILET" => "Dark Violet". */
    private function color(string $title): string
    {
        $c = trim(preg_match('/(?:\||Set-)\s*([^|]+)$/', $title, $m) ? $m[1] : '');
        return Str::title(str_ireplace(['L.', 'D.', 'voilet'], ['Light ', 'Dark ', 'violet'], $c));
    }
}
