<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_storefront_pages_load(): void
    {
        foreach (['/', '/c/health-care', '/c/bras', '/p/amber-attar-perfume', '/search?q=condom', '/cart', '/checkout', '/track', '/page/return-refund-policy', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_checkout_needs_otp_then_places_order_with_server_prices(): void
    {
        $v = ProductVariant::where('stock_qty', '>', 5)->first();
        $payload = ['name' => 'Test', 'phone' => '01711000111', 'address' => 'House 1, Road 2, Mirpur', 'delivery_zone_id' => 1,
            'payment_method' => 'cod', 'items' => [['variant_id' => $v->id, 'qty' => 2]]];

        $this->postJson('/api/v1/checkout', $payload)->assertStatus(409)->assertJson(['otp_required' => true]);

        $code = $this->postJson('/api/v1/otp/send', ['phone' => '01711000111', 'purpose' => 'checkout'])->assertOk()->json('dev_code');
        $this->postJson('/api/v1/otp/verify', ['phone' => '01711000111', 'purpose' => 'checkout', 'code' => $code])->assertOk();
        $res = $this->postJson('/api/v1/checkout', $payload)->assertOk();

        $order = Order::where('order_number', $res->json('order_number'))->firstOrFail();
        $this->assertEquals($v->price * 2, (float) $order->subtotal);
        $this->assertEquals($v->price * 2 + 60, (float) $order->total);
        $this->assertEquals($v->cost_price * 2, (float) $order->cost_total);
        $this->assertSame('pending', $order->status);
    }

    public function test_live_site_never_shows_the_login_code_without_an_sms_provider(): void
    {
        $this->app['env'] = 'production';
        config(['shop.otp_dev_bypass' => true]);
        $otp = app(\App\Services\OtpService::class);
        $r = $otp->send('01711000111', 'login');
        $available = $otp->available();
        $this->app['env'] = 'testing';

        $this->assertFalse($r['ok']);
        $this->assertArrayNotHasKey('dev_code', $r);
        $this->assertFalse($available);
        $this->assertDatabaseCount('otp_codes', 0);
    }

    public function test_confirm_takes_stock_and_cancel_returns_it(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        $order = Order::where('status', 'pending')->with('items')->firstOrFail();
        $item = $order->items->first();
        $before = ProductVariant::find($item->variant_id)->stock_qty;

        app(OrderStatusService::class)->change($order, 'confirmed');
        $this->assertSame($before - $item->quantity, ProductVariant::find($item->variant_id)->stock_qty);

        app(OrderStatusService::class)->change($order->fresh(), 'cancelled', 'test');
        $this->assertSame($before, ProductVariant::find($item->variant_id)->stock_qty);
    }

    public function test_courier_without_keys_gives_clear_error_and_manual_works(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        $order = Order::where('status', 'pending')->firstOrFail();
        $this->post("/admin/orders/{$order->id}/courier", ['courier_id' => 1])->assertSessionHas('err');
        $this->post("/admin/orders/{$order->id}/courier", ['courier_id' => 4, 'tracking_code' => 'X1'])->assertSessionHas('ok');
        $this->assertSame('shipped', $order->fresh()->status);
    }

    public function test_dashboard_pages_load_for_admin(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/stock', '/admin/reports/profit', '/admin/reports/sales', '/admin/settings/courier', '/admin/customers', '/admin/categories'] as $url) {
            $this->get($url)->assertOk();
        }
        auth('admin')->logout();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_home_sections_show_their_full_banners(): void
    {
        $this->lacySet('Lilac Bloom Lace Set', 1850); // a section with no products is hidden
        $home = app(\App\Services\HomeBuilder::class);
        $banners = array_map(fn ($n) => "cb-$n-sm.webp", ['hot-products', 'featured-products', 'health-care', 'inner-garments', 'cosmetic', 'jewelry', 'pets-food']);
        $this->get('/')->assertOk()->assertSeeInOrder($banners, false);

        // a home page published before the banners existed gets them from the migration
        $old = array_filter($home->defaults(), fn ($s) => $s['title'] !== 'Health Care');
        $old = array_map(fn ($s) => ['image' => '', 'banner' => 'split'] + $s, $old);
        $home->publish($old);
        $this->get('/')->assertDontSee('class="lead-full"', false);
        foreach (['000001_home_category_banners', '000002_more_home_banners'] as $name) {
            $migration = require database_path("migrations/2026_12_28_$name.php");
            $migration->up();
            $migration->up(); // safe to run twice
        }
        $this->get('/')->assertSeeInOrder($banners, false);
        $this->assertCount(count($old) + 1, $home->published());
    }
}
