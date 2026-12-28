<?php

namespace Tests;

use App\Http\Middleware\PageCache;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /** Inner Garments has no demo products, so tests that need one make it. */
    protected function lacySet(string $name, int $price): Product
    {
        $bras = Category::where('slug', 'bras')->firstOrFail();
        $p = Product::create(['category_id' => $bras->id, 'name_en' => $name, 'slug' => Str::slug($name), 'status' => 'active', 'published_at' => now()]);
        $p->categories()->attach([$bras->id, $bras->parent_id]);
        foreach (['S', 'M'] as $i => $size) {
            $p->variants()->create(['sku' => Str::slug($name).'-'.$size, 'label_en' => $size, 'price' => $price, 'cost_price' => 900, 'stock_qty' => 9, 'is_default' => $i === 0, 'sort_order' => $i]);
        }
        $p->refreshCache();
        PageCache::flush();

        return $p;
    }
}
