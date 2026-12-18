<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_wordpress_style_category_management(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        $this->get('/admin/categories')->assertOk()->assertSee('Add new category')->assertSee('Quick edit');

        $ig = Category::where('slug', 'inner-garments')->firstOrFail();
        $this->post('/admin/categories', ['name_en' => 'Shapewear', 'parent_id' => $ig->id, 'description_en' => 'Body shapers'])->assertRedirect();
        $shape = Category::where('slug', 'shapewear')->firstOrFail();
        $this->assertSame($ig->path.'/'.$shape->id, $shape->path);
        $this->assertSame(1, (int) $shape->depth);

        $this->post('/admin/categories', ['name_en' => 'Waist Trainer', 'parent_id' => $shape->id]);
        $waist = Category::where('slug', 'waist-trainer')->firstOrFail();
        $this->assertSame(2, (int) $waist->depth);
        // 4th level is refused
        $this->post('/admin/categories', ['name_en' => 'Too Deep', 'parent_id' => $waist->id])->assertSessionHas('err');
        $this->assertNull(Category::where('slug', 'too-deep')->first());

        // move Shapewear (with its child) under Health Care: whole branch re-pathed
        $hc = Category::where('slug', 'health-care')->firstOrFail();
        $this->put("/admin/categories/{$shape->id}", ['name_en' => 'Shapewear', 'slug' => 'shapewear', 'parent_id' => $hc->id, 'is_active' => 1])->assertRedirect();
        $this->assertSame($hc->path.'/'.$shape->id.'/'.$waist->id, $waist->fresh()->path);
        // cannot be put under its own child
        $this->put("/admin/categories/{$shape->id}", ['name_en' => 'Shapewear', 'slug' => 'shapewear', 'parent_id' => $waist->id])->assertSessionHas('err');

        // quick edit + toggle + reorder
        $this->put("/admin/categories/{$waist->id}", ['quick' => 1, 'name_en' => 'Waist Belt', 'slug' => 'waist-belt', 'is_active' => 1])->assertRedirect();
        $this->assertSame('Waist Belt', $waist->fresh()->name_en);
        $this->postJson("/admin/categories/{$waist->id}/toggle", ['field' => 'show_on_home'])->assertJson(['value' => true]);
        $mains = Category::whereNull('parent_id')->orderBy('sort_order')->pluck('id')->reverse()->values()->all();
        $this->postJson('/admin/categories/reorder', ['ids' => $mains])->assertOk();
        $this->assertSame($mains, Category::whereNull('parent_id')->orderBy('sort_order')->pluck('id')->all());
        $this->postJson('/admin/categories/reorder', ['ids' => [$hc->id, $waist->id]])->assertStatus(422);

        // delete a sub-category: its products move to the parent, children move up
        $p = Product::first();
        DB::table('category_product')->insert(['category_id' => $shape->id, 'product_id' => $p->id]);
        $this->delete("/admin/categories/{$shape->id}")->assertRedirect();
        $this->assertNull(Category::find($shape->id));
        $this->assertTrue(DB::table('category_product')->where(['category_id' => $hc->id, 'product_id' => $p->id])->exists());
        $this->assertSame($hc->path.'/'.$waist->id, $waist->fresh()->path);

        // a main category with products needs a target
        $jw = Category::where('slug', 'jewelry')->firstOrFail();
        $this->delete("/admin/categories/{$jw->id}")->assertSessionHas('err');
        $this->assertNotNull(Category::find($jw->id));

        // product form shows the checkbox tree
        $this->get("/admin/products/{$p->id}/edit")->assertOk()->assertSee('data-cat-tree', false)->assertSee('Primary');
        $this->get('/c/health-care')->assertOk();
    }
}
