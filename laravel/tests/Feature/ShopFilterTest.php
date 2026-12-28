<?php

namespace Tests\Feature;

use App\Http\Middleware\PageCache;
use App\Models\Brand;
use App\Models\Product;
use App\Services\ProductFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopFilterTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Product names on a listing page, from the filter result itself. */
    private function names(string $url): array
    {
        $r = $this->get($url)->assertOk();
        return $r->viewData('products')->pluck('name_en')->all();
    }

    public function test_reads_sizes_and_colours_from_option_names(): void
    {
        $f = app(ProductFilter::class);
        $this->assertSame(['34B'], $f->sizes('34 b'));
        $this->assertSame(['2XL'], $f->sizes('Red / XXL'));
        $this->assertSame(['FREE SIZE'], $f->sizes('Free size'));
        $this->assertSame(['45C'], $f->sizes('45C'));
        foreach (['100 ml', '50 G', '3 pcs', 'Strawberry', '10'] as $no) $this->assertSame([], $f->sizes($no), $no);
        $this->assertSame(['Red'], $f->colors('Rose Red / XL'));
        $this->assertSame(['Black', 'Pink'], $f->colors('Black & Light Pink'));
        $this->assertSame([], $f->colors('Bored Tanned'));
    }

    public function test_size_colour_price_stock_and_brand_narrow_the_list(): void
    {
        $lilac = $this->lacySet('Lilac Bloom Lace Set', 1850);
        $this->lacySet('Sky Lace Bralette Set', 1650);
        $this->assertContains($lilac->name_en, $this->names('/c/inner-garments?color[]=Purple'));
        $this->assertNotContains($lilac->name_en, $this->names('/c/inner-garments?color[]=Blue'));

        $v = $lilac->variants()->first();
        $v->update(['label_en' => '3XL']);
        PageCache::flush();
        $this->assertSame([$lilac->name_en], $this->names('/c/inner-garments?size[]=3XL'));

        foreach ($this->get('/c/inner-garments?min=1700&max=2000')->viewData('products') as $p) {
            $this->assertTrue($p->min_price >= 1700 && $p->min_price <= 2000);
        }

        $lilac->update(['total_stock' => 0, 'brand_id' => Brand::create(['name' => 'Clovia', 'slug' => 'clovia'])->id]);
        $this->assertNotContains($lilac->name_en, $this->names('/c/inner-garments?stock=1'));
        $this->assertSame([$lilac->name_en], $this->names('/c/inner-garments?brand[]=Clovia'));
        $this->get('/c/inner-garments?brand[]=Clovia&color[]=Blue')->assertSee('No products match these filters');
    }

    public function test_sidebar_shows_the_open_category_and_odd_input_is_safe(): void
    {
        $this->get('/c/bras')->assertOk()->assertSee('aria-current="page"', false)->assertSee('Inner Garments');
        foreach (['size=x', 'size[a][b]=1', 'min=abc&max[]=2', 'color[]=%3Cscript%3E', 'sort[]=1', 'page=99'] as $q) {
            $this->get('/c/inner-garments?'.$q)->assertOk()->assertDontSee('<script>"', false);
        }
        $this->lacySet('Lilac Bloom Lace Set', 1850);
        $this->get('/search?q=lace&color[]=Purple')->assertOk()->assertSee('Lilac Bloom Lace Set');
    }

    public function test_filtered_pages_are_not_stored_in_the_page_cache(): void
    {
        config(['shop.page_cache' => true, 'shop.page_cache_ttl' => 60]);
        $this->assertNotNull($this->get('/c/bras')->headers->get('X-Page-Cache'));
        $this->assertNull($this->get('/c/bras?color[]=Red')->headers->get('X-Page-Cache'));
    }
}
