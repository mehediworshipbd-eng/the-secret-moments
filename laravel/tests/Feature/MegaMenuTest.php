<?php

namespace Tests\Feature;

use App\Http\Middleware\PageCache;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\MenuPhotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MegaMenuTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_menu_links_every_visible_category(): void
    {
        PageCache::flush();
        $html = $this->get('/')->assertOk()->getContent();
        $nav = substr($html, $a = strpos($html, 'data-mega>'), strpos($html, '</nav>', $a) - $a);
        foreach (Category::where('is_active', 1)->pluck('slug') as $slug) $this->assertStringContainsString('href="'.route('category', $slug).'"', $nav);
    }

    public function test_group_photo_is_a_product_photo_or_the_dashboard_image(): void
    {
        $lips = Category::where('slug', 'lips')->first();
        $this->assertArrayNotHasKey($lips->id, app(MenuPhotos::class)->all());

        $p = Product::active()->first();
        $p->update(['thumbnail' => 'uploads/products/menu-test_p', 'is_featured' => 1]);
        $p->categories()->attach(Category::where('slug', 'lipstick')->value('id')); // one level below Lips
        PageCache::flush();
        $this->assertSame(asset('uploads/products/menu-test_p-sm.webp'), app(MenuPhotos::class)->all()[$lips->id]);

        $lips->update(['image' => 'uploads/categories/lips.webp']);
        PageCache::flush();
        $this->assertSame(asset('uploads/categories/lips.webp'), app(MenuPhotos::class)->all()[$lips->id]);
    }

    public function test_contact_number_is_a_whatsapp_link(): void
    {
        $this->get('/')->assertSee('https://wa.me/8801669242140')->assertSee('WhatsApp: 01669242140')->assertDontSee('href="tel:', false);
        $this->assertSame(0, Page::where('content_en', 'like', '%tel:%')->count());

        // a different WhatsApp number in Settings changes the links, and the phone number stays as a call link
        DB::table('settings')->where('key', 'contact_whatsapp')->update(['value' => '01711000000']);
        PageCache::flush();
        $this->app->forgetInstance(\App\Services\Settings::class);
        \Illuminate\Support\Facades\Cache::flush();
        $this->get('/')->assertSee('https://wa.me/8801711000000')->assertSee('Call: 01669242140');
    }
}
