<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Import\CategoryMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_supplier_categories_map_to_our_cosmetic_tree(): void
    {
        $m = new CategoryMatcher('cosmetic');
        $path = fn ($t) => ($r = $m->match($t))['category'] ? $m->pathName($r['category']).($r['exact'] ? '' : ' ~') : null;

        $this->assertSame('Cosmetic > Lips > Lipstick', $path('Colour Cosmetics > Lip Makeup > Lipstick'));
        $this->assertSame('Cosmetic > Lips > Lip Gloss & Lip Lacquer', $path('Colour Cosmetics > Lip Makeup > Lip Gloss'));
        $this->assertSame('Cosmetic > Eye Makeup > Eyebrows', $path('Colour Cosmetics > Makeup > Eye Brows'));
        $this->assertSame('Cosmetic > Eye Makeup > Eye Shadow', $path('Colour Cosmetics > Makeup > Eye shadow'));
        $this->assertSame('Cosmetic > Face Makeup > Concealers', $path('Colour Cosmetics > Face Makeup > Concealer & Corrector'));
        $this->assertSame('Cosmetic > Face Makeup ~', $path('Colour Cosmetics > Face Makeup > Highlighter'));
        $this->assertSame('Cosmetic > Hair Care > Hair Oil', $path('Colour Cosmetics > Hair Care > Hair Oil'));
        $this->assertSame('Cosmetic > Bath & Body > Shampoo & Conditioner', $path('Colour Cosmetics > Hair Care > Shampoo & Conditioner'));
        $this->assertSame('Cosmetic > Skin Care > Night Cream', $path('Colour Cosmetics > Skin care > Night Cream'));
        // several paths: the deepest exact match wins
        $this->assertSame('Cosmetic > Lips > Lipstick', $path('Colour Cosmetics | Colour Cosmetics > Lip Makeup | Colour Cosmetics > Lip Makeup > Lipstick'));
        // our own path written directly
        $this->assertSame('Cosmetic > Brushes > Eye Brushes', $path('Cosmetic > Brushes > Eye Brushes'));
    }

    public function test_csv_upload_imports_products_variants_photos_and_updates_by_sku(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg==');
        Http::fake(['img.test/*' => Http::response($png, 200, ['Content-Type' => 'image/png'])]);

        $csv = "\xEF\xBB\xBFname,sku,category,price,regular_price,cost_price,stock,brand,short_description,description,images,status,variant_label,parent_sku,in_stock\n"
            ."Ruby Matte Lipstick,LF-1,Colour Cosmetics > Lip Makeup > Lipstick,450,550,,,Maybelline,Matte,<p onclick=x>Nice</p><script>bad()</script>,https://img.test/a.png | https://img.test/b.png,,,,yes\n"
            ."Glow Highlighter,LF-2,Colour Cosmetics > Face Makeup > Highlighter,650,,300,,,,,,,,,no\n"
            ."Face Powder,LF-3,Colour Cosmetics > Face Makeup > Face Powder,700,,,,,,,,,,,yes\n"
            ."Face Powder,LF-3-L,,700,,,,,,,,,Light,LF-3,yes\n"
            ."Face Powder,LF-3-D,,720,,,4,,,,,,Dark,LF-3,yes\n"
            ."No Price Item,LF-4,Colour Cosmetics,,,,,,,,,,,,yes\n";

        $res = $this->post('/admin/products/import/upload', [
            'file' => UploadedFile::fake()->createWithContent('lace.csv', $csv),
            'root' => 'cosmetic', 'status' => 'draft', 'default_stock' => 10, 'images' => 1, 'update' => 1,
        ]);
        $res->assertRedirect();
        $token = basename(parse_url($res->headers->get('Location'), PHP_URL_PATH));
        $this->get("/admin/products/import/{$token}")->assertOk()->assertSee('Cosmetic &gt; Lips &gt; Lipstick', false)->assertSee('nearest');

        for ($offset = 0, $all = []; ; ) {
            $j = $this->postJson("/admin/products/import/{$token}/run", ['offset' => $offset])->assertOk()->json();
            $all = array_merge($all, $j['results']);
            $offset = $j['next'];
            if ($j['done']) break;
        }
        $by = collect($all)->countBy("result");
        $this->assertSame(3, $by['created']);
        $this->assertSame(2, $by['variant']);
        $this->assertSame(1, $by['skipped']);

        $lip = ProductVariant::where('sku', 'LF-1')->first()->product;
        $this->assertSame('Lipstick', $lip->category->name_en);
        $this->assertSame('draft', $lip->status);
        $this->assertEquals(450, $lip->min_price);
        $this->assertEquals(550, $lip->compare_price);
        $this->assertSame(10, $lip->total_stock);
        $this->assertSame('Maybelline', $lip->brand->name);
        $this->assertSame(2, $lip->images()->count());
        $this->assertNotNull($lip->thumbnail);
        $this->assertFileExists(public_path($lip->thumbnail.'-sm.webp'));
        $this->assertStringNotContainsString('script', $lip->description_en);
        $this->assertStringNotContainsString('onclick', $lip->description_en);
        // shows on Lips and Cosmetic pages too
        $this->assertEqualsCanonicalizing(['Cosmetic', 'Lips', 'Lipstick'], $lip->categories->pluck('name_en')->all());

        $hl = ProductVariant::where('sku', 'LF-2')->first()->product;
        $this->assertSame('Face Makeup', $hl->category->name_en);
        $this->assertSame(0, $hl->total_stock); // sold out at the source
        $this->assertEquals(300, $hl->variants->first()->cost_price);

        $powder = ProductVariant::where('sku', 'LF-3-L')->first()->product;
        $this->assertSame(['Light', 'Dark'], $powder->variants->pluck('label_en')->all());
        $this->assertEquals(700, $powder->min_price);
        $this->assertEquals(720, $powder->max_price);
        $this->assertSame(14, $powder->total_stock);

        // run the same file again with a new price: updates, no duplicates, stock kept
        ProductVariant::where('sku', 'LF-1')->first()->update(['stock_qty' => 3]);
        $count = Product::count();
        $csv2 = "name,sku,category,price\nRuby Matte Lipstick,LF-1,Colour Cosmetics > Lip Makeup > Lipstick,480\nFace Powder,LF-3,Colour Cosmetics > Face Makeup,700\n";
        $res = $this->post('/admin/products/import/upload', ['file' => UploadedFile::fake()->createWithContent('again.csv', $csv2), 'root' => 'cosmetic', 'update' => 1, 'images' => 1]);
        $token = basename(parse_url($res->headers->get('Location'), PHP_URL_PATH));
        $j = $this->postJson("/admin/products/import/{$token}/run", ['offset' => 0])->json();
        $this->assertSame(['updated', 'updated'], array_column($j['results'], 'result'));
        $this->assertSame($count, Product::count());
        $this->assertEquals(480, $lip->fresh()->min_price);
        $this->assertSame(3, ProductVariant::where('sku', 'LF-1')->first()->stock_qty);
        $this->assertSame(2, $lip->images()->count());
        $this->assertSame(['Light', 'Dark'], $powder->fresh()->variants->pluck('label_en')->all()); // real options kept
    }

    public function test_shop_category_link_is_read_into_a_csv(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        Http::fake([
            'shop.test/wp-json/wc/store/v1/products/categories*' => Http::response([
                ['id' => 1, 'name' => 'Colour Cosmetics', 'slug' => 'colour-cosmetics', 'parent' => 0, 'count' => 2],
                ['id' => 2, 'name' => 'Lip Makeup', 'slug' => 'lip-makeup', 'parent' => 1, 'count' => 1],
                ['id' => 3, 'name' => 'Lipstick', 'slug' => 'lipstick', 'parent' => 2, 'count' => 1],
            ]),
            'shop.test/wp-json/wc/store/v1/products*' => Http::response([
                ['id' => 77, 'name' => 'Velvet &amp; Rose Lipstick', 'sku' => '', 'permalink' => 'https://shop.test/p/77', 'type' => 'simple', 'is_in_stock' => true,
                    'prices' => ['price' => '45000', 'regular_price' => '50000', 'currency_minor_unit' => 2],
                    'images' => [['src' => 'https://shop.test/a.jpg']], 'categories' => [['id' => 1], ['id' => 3]],
                    'short_description' => '<p>Soft</p>', 'description' => '<p>Long</p>'],
            ]),
        ]);
        $j = $this->postJson('/admin/products/import/fetch', ['url' => 'https://shop.test/product-category/colour-cosmetics/', 'root' => 'cosmetic'])
            ->assertOk()->json();
        $this->assertFalse($j['more']);
        $this->assertSame(1, $j['rows']);
        $rows = \App\Services\Import\ProductImporter::readCsv(storage_path('app/imports/'.$j['token'].'.csv'));
        $this->assertSame('Velvet & Rose Lipstick', $rows[0]['name']);
        $this->assertSame('SH-77', $rows[0]['sku']);
        $this->assertSame('450', $rows[0]['price']);
        $this->assertSame('500', $rows[0]['regular_price']);
        $this->assertStringContainsString('Colour Cosmetics > Lip Makeup > Lipstick', $rows[0]['category']);
        $this->get($j['done_url'])->assertOk()->assertSee('Cosmetic &gt; Lips &gt; Lipstick', false);
    }

    public function test_clovia_pages_become_rows_with_sizes_and_taka_prices(): void
    {
        $list = '<script type="application/ld+json">{"@type":"CollectionPage","mainEntity":{"numberOfItems":"1","itemListElement":[{"item":{"@type":"Product","name":"Lace Push Up Bra","url":"https://www.clovia.com/product/lace-push-up/","sku":"BR1"}}]}}</script>';
        $prod = '<script type="application/ld+json">{"@type":"Product","name":"Lace Push Up Bra","color":"Red","image":["https://image.clovia.com/a.jpg","https://image.clovia.com/b.jpg"],"offers":{"price":500,"availability":"https://schema.org/InStock","priceSpecification":{"price":1000}}}</script>'
            .'<li id="DescriptionTab"><div class="prdetail"><p>Item Code : X</p></div><div class="prdetail"><p>Soft <b>lace</b></p><ul><li>Padded</li></ul></div><section class="mnfData">'
            .'<span class="sizeText ">32B</span><span class="sizeText ">34B</span>';
        Http::fake(['www.clovia.com/bras/push-up-bra/s/*' => Http::response($list), 'www.clovia.com/product/*' => Http::response($prod), '*' => Http::response('')]);

        $c = new \App\Services\Import\CloviaClient(1.28, 0);
        $picked = $c->pick(null, 0, ['Push Up']);
        $this->assertSame(['BR1'], array_keys($picked));
        $rows = $c->productRows($picked['BR1']['url'], $picked['BR1']['category'], 'BR1');
        $this->assertCount(3, $rows);
        $this->assertSame(['CL-BR1', 'Inner Garments > Bras > Push Up', '640', '1280', 'Clovia'], [$rows[0]['sku'], $rows[0]['category'], $rows[0]['price'], $rows[0]['regular_price'], $rows[0]['brand']]);
        $this->assertStringContainsString('Padded', $rows[0]['description']);
        $this->assertStringNotContainsString('Item Code', $rows[0]['description']);
        $this->assertSame(['32B', '34B'], [$rows[1]['variant_label'], $rows[2]['variant_label']]);
        $this->assertSame('CL-BR1', $rows[2]['parent_sku']);
        $this->assertSame('Push Up', (new CategoryMatcher('inner-garments'))->match($rows[0]['category'])['category']->name_en);
    }

    public function test_photo_cleanup_drops_badge_and_copies_and_sets_best_main_photo(): void
    {
        $store = new \App\Services\Import\ImageStore;
        $photo = function (bool $badge, int $seed) use ($store) {
            $im = imagecreatetruecolor(400, 600);
            imagefill($im, 0, 0, imagecolorallocate($im, 150, 160, 175));
            mt_srand($seed);
            for ($i = 0; $i < 400; $i++) imagefilledellipse($im, mt_rand(0, 400), mt_rand(0, 600), mt_rand(5, 60), mt_rand(5, 60), imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
            if ($badge) { // pink heart-like badge with white text, top right
                imagefilledellipse($im, 345, 100, 80, 70, imagecolorallocate($im, 255, 40, 140));
                imagefilledrectangle($im, 325, 92, 365, 108, imagecolorallocate($im, 255, 255, 255)); // its "30K" text
            }
            ob_start(); imagejpeg($im, null, 92); $bytes = ob_get_clean();
            return $store->fromBytes($bytes);
        };
        $p = Product::first();
        $p->images()->delete();
        $a = $photo(true, 1); $b = $photo(false, 2); $c = $photo(false, 2); $d = $photo(false, 3);
        foreach ([$a, $b, $c, $d] as $i => $path) $p->images()->create(['path' => $path, 'sort_order' => $i]);
        $p->update(['thumbnail' => $a]);

        $res = app(\App\Services\PhotoCleanup::class)->product($p->fresh(), true);
        $this->assertNotNull($res);
        $this->assertEqualsCanonicalizing([$a, $c], array_column($res['removed'], 'path'));
        $this->assertSame($b, $p->fresh()->thumbnail);
        $this->assertSame([$b, $d], $p->images()->orderBy('sort_order')->pluck('path')->all());
        $this->assertFileDoesNotExist(public_path($a.'.webp'));
        // running again changes nothing
        $this->assertNull(app(\App\Services\PhotoCleanup::class)->product($p->fresh(), true));
    }

    public function test_shape_lingerie_products_keep_colours_sizes_and_sharp_tall_photos(): void
    {
        $im = imagecreatetruecolor(1080, 1350); ob_start(); imagejpeg($im); $jpg = ob_get_clean();
        $src = fn ($n) => "https://cdn.shopify.com/s/files/1/0590/7375/7383/files/$n.jpg?v=1";
        $v = fn ($id, $c, $s, $img, $ok) => ['id' => $id, 'option1' => $c, 'option2' => $s, 'option3' => null, 'price' => '1940.00', 'compare_at_price' => null, 'available' => $ok, 'featured_image' => ['src' => $src($img)]];
        Http::fake(['shapelingerie.com/products.json*' => Http::response(['products' => [[
            'id' => 77, 'title' => 'Softline Bra', 'handle' => 'softline-bra', 'vendor' => 'SHAPE Lingerie',
            'body_html' => '<p>Visit any SHAPE store</p><table><tr><td>Fabric</td><td>Nylon</td></tr><tr><td>Colours</td><td>Brown</td></tr></table>',
            'images' => [['src' => $src('small'), 'width' => 400, 'height' => 500], ['src' => $src('brown'), 'width' => 1080, 'height' => 1350], ['src' => $src('black'), 'width' => 1080, 'height' => 1350]],
            'variants' => [$v(1, 'Brown', 'M (32-34)', 'brown', true), $v(2, 'Brown', 'L (34-36)', 'brown', false), $v(3, 'Black', 'M (32-34)', 'black', true)],
        ]]]), 'shapelingerie.com/cdn/*' => Http::response($jpg)]);

        $client = new \App\Services\Import\ShapeLingerieClient;
        $importer = new \App\Services\Import\ProductImporter(app(\App\Services\StockService::class), app(\App\Services\Import\ImageStore::class), ['status' => 'active', 'default_stock' => 3, 'max_images' => 24]);
        foreach ($client->rows($client->products()[0]) as $row) $this->assertContains($importer->importRow($row)['result'], ['created', 'variant']);

        $p = \App\Models\Product::where('name_en', 'Softline Bra')->with('images', 'variants')->firstOrFail();
        $this->assertCount(2, $p->images); // the small photo is left out, a colour's photo is not saved twice
        $this->assertSame(['Brown / M (32-34)', 'Black / M (32-34)'], $p->images->map(fn ($i) => $p->variants->firstWhere('id', $i->variant_id)->label_en)->all());
        $this->assertSame([3, 0, 3], $p->variants->pluck('stock_qty')->map(fn ($n) => (int) $n)->all());
        $this->assertSame([1080, 1350], array_slice(getimagesize(public_path($p->thumbnail.'-lg.webp')), 0, 2));
        $this->assertStringNotContainsString('SHAPE', $p->description_en);
        $this->get('/p/'.$p->slug)->assertOk()->assertSee('data-opt-color="Black"', false)->assertSee('data-opt-size="L (34-36)"', false)->assertSee('-lg.webp 1080w', false);
        foreach ($p->images as $i) foreach (['-sm', '', '-lg'] as $s) @unlink(public_path($i->path.$s.'.webp'));
    }

    public function test_kalyani_sets_get_clean_names_taka_prices_and_their_own_category(): void
    {
        $v = fn ($id, $o1, $o2) => ['id' => $id, 'option1' => $o1, 'option2' => $o2, 'price' => '649.00', 'compare_at_price' => '679.00', 'available' => true];
        $p = fn ($id, $title, $v) => ['id' => $id, 'title' => $title, 'handle' => "p$id", 'images' => [], 'variants' => $v];
        Http::fake(['kalyaniinnerwear.com/*' => Http::response(['products' => [
            $p(1, 'Della Everyday Padded Lingerie Set-DARK VOILET', [$v(11, 'DARK VOILET', '30B'), $v(12, 'DARK VOILET', '32C')]),
            $p(2, 'Nyra Minimalistic Lace Set | L.Wine', [$v(21, '32B', null), $v(22, '34B', null)]),
        ]])]);
        $client = new \App\Services\Import\KalyaniClient(1.28);
        $importer = new \App\Services\Import\ProductImporter(app(\App\Services\StockService::class), app(\App\Services\Import\ImageStore::class), ['status' => 'active']);
        foreach ($client->products() as $x) foreach ($client->rows($x) as $row) $this->assertContains($importer->importRow($row)['result'], ['created', 'variant']);

        $d = \App\Models\Product::where('name_en', 'Della Everyday Padded Bra & Panty Set, Dark Violet')->with('variants', 'category')->firstOrFail();
        $this->assertSame('bra-and-panty-sets', $d->category->slug);
        $this->assertSame([831.0, 869.0], [(float) $d->min_price, (float) $d->compare_price]);
        $this->assertSame(['30B', '32C'], $d->variants->pluck('label_en')->all());
        $this->get('/c/bra-and-panty-sets')->assertOk()->assertSee('Nyra Lace Trim Bra &amp; Panty Set, Light Wine', false);

        // a shop from before this category gets it once, right after Bras
        \App\Models\Category::where('slug', 'bra-and-panty-sets')->update(['slug' => 'old']);
        $m = require database_path('migrations/2026_12_29_000001_bra_and_panty_sets_category.php');
        $m->up(); $m->up();
        $this->assertSame(1, \App\Models\Category::where('slug', 'bra-and-panty-sets')->count());
    }

    public function test_kalyani_panties_get_pack_names_sizes_and_the_model_photo_first(): void
    {
        $id = array_key_first(config('import_kalyani.feature'));
        $img = fn ($n) => ['src' => 'https://cdn.shopify.com/s/files/1/0/2/files/'.$n.'?v=1'];
        $v = fn ($id, $o1, $o2, $was) => ['id' => $id, 'option1' => $o1, 'option2' => $o2, 'price' => '518.00', 'compare_at_price' => $was, 'available' => true];
        $client = new \App\Services\Import\KalyaniClient(1.28, 'panties');

        [$main, $s] = $client->rows(['id' => $id, 'title' => 'Vami High Coverage | Pack of 3-COFFEE ORANGE RUST COFFEE', 'handle' => 'a', 'images' => [$img('pack.jpg'), $img(config("import_kalyani.feature.$id"))],
            'options' => [['name' => 'Selected Color', 'values' => ['COFFEE ORANGE RUST COFFEE']], ['name' => 'Size', 'values' => ['S']]], 'variants' => [$v(1, 'COFFEE ORANGE RUST COFFEE', 'S', '499.00')]]);
        $this->assertSame('Vami High Waist Hipster Panties (Pack of 3), Coffee / Orange Rust', $main['name']);
        $this->assertSame(['663', '', 'S'], [$main['price'], $main['regular_price'], $s['variant_label']]); // a "was" price below the price is dropped
        $this->assertStringContainsString(config("import_kalyani.feature.$id"), explode(' | ', $main['images'])[0]);

        [$main, $s] = $client->rows(['id' => 5, 'title' => 'Kalyani 6072 Low Waist Bikini | Pack of 6', 'handle' => 'b', 'images' => [],
            'options' => [['name' => 'Size', 'values' => ['M']], ['name' => 'Color', 'values' => ['ASSORTED']]], 'variants' => [$v(2, 'M', 'ASSORTED', '744.00')]]);
        $this->assertSame(['Printed Cotton Bikini Panties 6072 (Pack of 6)', 'Inner Garments > Panties > Bikini', 'M'], [$main['name'], $main['category'], $s['variant_label']]);
    }
}
