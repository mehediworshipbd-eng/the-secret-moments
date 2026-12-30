<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PageBannerTest extends TestCase
{
    use RefreshDatabase;
    protected bool $seed = true;

    public function test_every_category_page_has_a_banner_with_its_name_and_picture(): void
    {
        foreach (['health-care', 'push-up', 'lipstick', 'rings', 'birds'] as $slug) {
            $c = Category::where('slug', $slug)->firstOrFail();
            $this->get('/c/'.$slug)->assertOk()->assertSee('<h1 class="pb-title">'.e($c->name_en).'</h1>', false)->assertSee('img/banners/'.$slug.'.webp');
        }
        foreach (Category::pluck('slug') as $slug) $this->assertFileExists(public_path("assets/img/banners/$slug.webp"));
    }

    public function test_a_new_sub_category_borrows_its_parents_banner(): void
    {
        $p = Category::where('slug', 'lips')->first();
        $c = Category::create(['name_en' => 'Lip Tint', 'slug' => 'lip-tint', 'parent_id' => $p->id, 'depth' => 2, 'path' => '', 'is_active' => 1]);
        $c->update(['path' => $p->path.'/'.$c->id]);
        $this->get('/c/lip-tint')->assertOk()->assertSee('Lip Tint')->assertSee('img/banners/lips.webp');
    }

    public function test_other_pages_show_a_banner_and_the_top_bar_line(): void
    {
        foreach (['search' => '/search', 'bag' => '/cart', 'wishlist' => '/wishlist', 'track' => '/track', 'account' => '/account', 'info' => '/page/return-refund-policy'] as $img => $url) {
            $this->get($url)->assertOk()->assertSee('img/banners/page-'.$img.'.webp')->assertSee('class="tb-neon"', false)->assertSee(setting('site_tagline'));
        }
    }

    public function test_an_uploaded_banner_replaces_the_ready_made_one_until_removed(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        $c = Category::where('slug', 'lips')->first();
        $data = ['name_en' => $c->name_en, 'slug' => $c->slug, 'parent_id' => $c->parent_id, 'is_active' => 1, 'show_in_menu' => 1];
        $this->put(route('admin.categories.update', $c), $data + ['banner' => UploadedFile::fake()->image('b.png', 1920, 130)])->assertSessionHasNoErrors();
        $path = $c->fresh()->banner;
        try {
            $this->assertNotNull($path);
            $this->get('/c/lips')->assertSee($path)->assertDontSee('img/banners/lips.webp');
            $this->put(route('admin.categories.update', $c), $data + ['remove_banner' => 1]);
            $this->assertNull($c->fresh()->banner);
            $this->get('/c/lips')->assertSee('img/banners/lips.webp');
        } finally {
            if ($path) @unlink(public_path($path));
        }
    }
}
