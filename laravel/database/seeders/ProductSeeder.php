<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Demo products from the static preview, with cost price and opening stock. */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::exists()) return;
        mt_srand(42);
        $rows = require __DIR__.'/data_products.php';
        $map = [];
        foreach ($rows as $r) {
            $main = Category::where('slug', $r['cat'])->first();
            $cat = Category::where('path', 'like', $main->id.'/%')->where('name_en', $r['sub'])->orderBy('depth')->first() ?? $main;
            $adult = $r['cat'] === 'health-care' || $r['cat'] === 'inner-garments';
            $p = Product::create([
                'category_id' => $cat->id, 'name_en' => $r['en'], 'slug' => $r['slug'],
                'short_description_en' => 'Premium quality, chosen with care. Delivered in plain, discreet packaging with no product name on the box.',
                'description_en' => '<p>'.$r['en'].' from The Secret Moments. 100% original product, stored and packed with care.</p><ul><li>Discreet packaging: no product name on the parcel</li><li>Cash on delivery all over Bangladesh</li><li>Customer care: 01669242140</li></ul>',
                'thumbnail' => 'assets/img/'.$r['img'], 'status' => 'active', 'is_new_arrival' => $r['new'],
                'is_featured' => in_array($r['id'], [18, 1, 19, 7, 11, 8, 26, 22]), 'is_best_seller' => $r['cat'] === 'health-care',
                'is_adult' => $adult, 'discreet_name' => $adult ? 'Personal care item' : null, 'published_at' => now(),
                'meta_title' => $r['en'].' | The Secret Moments',
            ]);
            $p->categories()->attach(array_unique([$cat->id, $main->id]));
            $p->images()->create(['path' => 'assets/img/'.$r['img'], 'alt_en' => $r['en']]);

            $opts = $r['cat'] === 'inner-garments' ? ['S', 'M', 'L', 'XL'] : ((str_contains($r['slug'], 'parfum') || str_contains($r['slug'], 'perfume')) ? ['50 ml', '100 ml'] : [null]);
            foreach ($opts as $i => $o) {
                $price = $r['price'] + ($o === '100 ml' ? round($r['price'] * 0.6 / 10) * 10 : 0);
                $stock = mt_rand(0, 9) === 0 ? mt_rand(1, 4) : mt_rand(8, 60);
                $v = $p->variants()->create([
                    'sku' => 'TSM-'.str_pad($r['id'], 3, '0', STR_PAD_LEFT).($o ? '-'.strtoupper(str_replace(' ', '', $o)) : ''),
                    'label_en' => $o, 'price' => $price, 'compare_price' => $r['old'] ? $r['old'] + ($price - $r['price']) : null,
                    'cost_price' => round($price * (mt_rand(52, 66) / 100) / 5) * 5, 'stock_qty' => $stock,
                    'is_default' => $i === 0, 'sort_order' => $i, 'low_stock_threshold' => 5,
                ]);
                StockMovement::create(['variant_id' => $v->id, 'type' => 'opening', 'quantity' => $stock, 'balance_after' => $stock, 'unit_cost' => $v->cost_price, 'reference_type' => 'manual', 'note' => 'Opening stock']);
            }
            $p->refreshCache();
            $map[$r['id']] = $p->id;
        }
        foreach ($rows as $r) {
            foreach ($r['pairs'] as $i => $pid) {
                if (isset($map[$pid])) DB::table('product_relations')->insert(['product_id' => $map[$r['id']], 'related_product_id' => $map[$pid], 'type' => 'together', 'sort_order' => $i]);
            }
        }
    }
}
