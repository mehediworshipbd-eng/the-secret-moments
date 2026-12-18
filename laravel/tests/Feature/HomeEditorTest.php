<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeEditorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_draft_is_private_until_published(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        $this->get('/admin/home-editor')->assertOk()->assertSee('Home page editor');
        $this->get('/admin/home-editor/preview')->assertOk()->assertSee('data-hs=', false);

        $sections = $this->get('/admin/home-editor')->viewData('sections');
        $ids = Product::active()->limit(2)->pluck('id')->all();
        foreach ($sections as &$s) {
            if ($s['title'] === 'Featured Products') { $s['title'] = 'Winter Picks'; $s['source'] = 'manual'; $s['product_ids'] = $ids; }
            if ($s['title'] === 'Jewelry') { $s['active'] = false; }
        }
        unset($s);
        $sections[] = ['type' => 'info', 'title' => '<b>Free delivery</b>', 'text' => 'Over 2000'];
        $this->postJson('/admin/home-editor/draft', ['sections' => $sections])->assertOk()->assertJsonPath('hasDraft', true);

        $this->get('/admin/home-editor/preview')->assertSee('Winter Picks');
        auth('admin')->logout();
        $this->get('/')->assertOk()->assertDontSee('Winter Picks')->assertDontSee('data-hs=', false);
        $this->get('/admin/home-editor/preview')->assertRedirect('/admin/login');

        $this->actingAs(Admin::first(), 'admin');
        $this->postJson('/admin/home-editor/publish')->assertOk();
        auth('admin')->logout();
        $home = $this->get('/')->assertOk()->assertSee('Winter Picks')->assertSee('Free delivery')->assertDontSee('<b>Free delivery</b>', false);
        foreach (Product::whereIn('id', $ids)->get() as $p) $home->assertSee($p->name_en);
        $this->assertStringNotContainsString('font-display font-bold text-[26px] md:text-[44px] leading-none text-transparent bg-clip-text" style="background-image:linear-gradient(100deg,#B27E2B,#F9E380 35%,#FFF18D 50%,#C9A24A 75%,#996B28)" >Jewelry', $home->getContent());
    }
}
