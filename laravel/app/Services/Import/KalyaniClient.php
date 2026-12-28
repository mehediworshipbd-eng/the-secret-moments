<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reads the "All sets" page of kalyaniinnerwear.com (a Shopify shop) into rows for ProductImporter.
 * Every colour is its own product there, and stays so here. Prices are rupees x rate. Names, short
 * lines and facts of each model are in config/import_kalyani.php; their marketing text is not copied.
 */
class KalyaniClient
{
    private const SITE = 'https://kalyaniinnerwear.com';

    public function __construct(private float $rate = 1.28) {}

    public function products(): array
    {
        $res = Http::timeout(60)->retry(3, 1500, throw: false)->withHeaders(['User-Agent' => 'Mozilla/5.0 (product import)'])
            ->get(self::SITE.'/collections/all-sets/products.json', ['limit' => 250]);
        if (! $res->successful() || ! is_array($res->json('products'))) throw new \RuntimeException('kalyaniinnerwear.com did not answer ('.$res->status().')');
        return $res->json('products');
    }

    /** One product -> its row, then one row per size. */
    public function rows(array $p): array
    {
        $color = $this->color($p['title']);
        $model = config('import_kalyani.models.'.Str::lower(strtok($p['title'], ' ')));
        $name = $model ? $model['name'].', '.$color : trim(Str::before($p['title'], '|')).', '.$color;
        $taka = fn ($inr) => (float) $inr > 0 ? (string) round((float) $inr * $this->rate) : '';
        $first = $p['variants'][0];
        $sku = 'KAL-'.$p['id'];
        $main = [
            'name' => $name, 'sku' => $sku, 'category' => config('import_kalyani.category'),
            'price' => $taka($first['price']), 'regular_price' => $taka($first['compare_at_price'] ?? 0), 'cost_price' => '', 'stock' => '',
            'brand' => 'Kalyani', 'short_description' => $model['line'] ?? '',
            'description' => $model ? '<table><tbody>'.collect($model['facts'])->map(fn ($v, $k) => '<tr><td>'.e($k).'</td><td>'.e($v).'</td></tr>')->implode('').'</tbody></table>' : '',
            'images' => collect($p['images'])->reject(fn ($i) => preg_match('#/DellaSet[^/]*$#', $i['src'])) // an advert with their logo, always in one colour
                ->map(fn ($i) => preg_replace('#^https://cdn\.shopify\.com/s/files/(\d+/)+#', self::SITE.'/cdn/shop/', $i['src']))->implode(' | '),
            'status' => '', 'variant_label' => '', 'parent_sku' => '',
            'in_stock' => collect($p['variants'])->contains('available', true) ? 'yes' : 'no', 'source_url' => self::SITE.'/products/'.$p['handle'],
        ];
        $rows = [$main];
        foreach ($p['variants'] as $v) {
            $rows[] = array_merge(array_fill_keys(array_keys($main), ''), [
                'name' => $name, 'sku' => 'KAL-'.$v['id'], 'price' => $taka($v['price']), 'regular_price' => $taka($v['compare_at_price'] ?? 0),
                'variant_label' => $v['option2'] ?: $v['option1'], // some list the colour before the size
                'parent_sku' => $sku, 'in_stock' => ! empty($v['available']) ? 'yes' : 'no',
            ]);
        }
        return $rows;
    }

    /** "... Set | L.Wine" => "Light Wine", "... Set-DARK VOILET" => "Dark Violet". */
    private function color(string $title): string
    {
        $c = trim(preg_match('/(?:\||Set-)\s*([^|]+)$/', $title, $m) ? $m[1] : '');
        return Str::title(str_ireplace(['L.', 'D.', 'voilet'], ['Light ', 'Dark ', 'violet'], $c));
    }
}
