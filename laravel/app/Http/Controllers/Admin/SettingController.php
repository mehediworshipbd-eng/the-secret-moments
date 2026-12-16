<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\Courier;
use App\Models\DeliveryZone;
use App\Services\Courier\CourierManager;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SettingController extends Controller
{
    /** group => [key => [label, type, secret?]] */
    public const GROUPS = [
        'general' => ['title' => 'Store', 'fields' => [
            'site_name' => ['Site name', 'text'], 'site_tagline' => ['Tagline', 'text'], 'site_url' => ['Website address (domain)', 'text'],
            'order_prefix' => ['Order number prefix', 'text'], 'age_gate_enabled' => ['Show 18+ age check popup', 'bool'],
            'seo_meta_title' => ['Home page title (SEO)', 'text'], 'seo_meta_description' => ['Home page description (SEO)', 'textarea'],
        ]],
        'contact' => ['title' => 'Contact', 'fields' => [
            'contact_phone' => ['Customer care phone', 'text'], 'contact_whatsapp' => ['WhatsApp number', 'text'], 'whatsapp_link' => ['WhatsApp link', 'text'],
            'contact_email' => ['Email', 'text'], 'contact_address' => ['Address', 'textarea'], 'hours' => ['Opening hours', 'text'],
            'social_facebook' => ['Facebook page URL', 'text'], 'social_instagram' => ['Instagram URL', 'text'],
        ]],
        'checkout' => ['title' => 'Checkout & delivery', 'fields' => [
            'otp_required_for_cod' => ['Ask phone OTP before placing order', 'bool'], 'otp_required_for_guest' => ['Ask OTP for guests', 'bool'],
            'min_order_amount' => ['Minimum order (৳, 0 = none)', 'number'], 'free_delivery_above' => ['Free delivery above (৳, empty = never)', 'number'],
            'secret_box_discount' => ['Secret Box discount % (bought together)', 'number'],
        ]],
        'payment' => ['title' => 'Payment (SSLCommerz)', 'integration' => true, 'fields' => [
            'cod_enabled' => ['Cash on delivery', 'bool'], 'sslcommerz_enabled' => ['SSLCommerz online payment', 'bool'],
            'sslcommerz_mode' => ['Mode', 'select', ['sandbox' => 'Sandbox (test)', 'live' => 'Live']],
            'sslcommerz_store_id' => ['Store ID', 'secret'], 'sslcommerz_store_password' => ['Store password', 'secret'],
        ]],
        'sms' => ['title' => 'SMS / OTP', 'integration' => true, 'fields' => [
            'sms_provider' => ['SMS provider', 'select', ['' => 'Not connected (codes shown in log / on screen)', 'bulksmsbd' => 'BulkSMSBD', 'smsnetbd' => 'sms.net.bd', 'sslwireless' => 'SSL Wireless']],
            'sms_api_key' => ['API key / token', 'secret'], 'sms_sender_id' => ['Sender ID', 'text'],
        ]],
        'courier' => ['title' => 'Couriers', 'integration' => true, 'fields' => [
            'pickup_name' => ['Pickup / sender name', 'text'], 'pickup_phone' => ['Pickup phone', 'text'], 'pickup_address' => ['Pickup address', 'textarea'],
            'discreet_item_name' => ['Item name printed on parcels', 'text'],
        ]],
    ];

    public function edit(Settings $settings, string $group = 'general')
    {
        abort_unless(isset(self::GROUPS[$group]), 404);
        $this->guard($group);
        $couriers = $group === 'courier' ? Courier::orderBy('id')->get() : collect();
        $zones = $group === 'checkout' ? DeliveryZone::orderBy('sort_order')->get() : collect();
        return view('admin.settings.edit', ['group' => $group, 'groups' => self::GROUPS, 'values' => $settings->all(), 'couriers' => $couriers, 'zones' => $zones]);
    }

    public function update(Request $request, Settings $settings, string $group)
    {
        abort_unless(isset(self::GROUPS[$group]), 404);
        $this->guard($group);
        foreach (self::GROUPS[$group]['fields'] as $key => $f) {
            $type = $f[1];
            if ($type === 'bool') { $settings->set($key, $request->boolean($key), $group); continue; }
            $val = $request->input($key);
            if ($type === 'secret' && ($val === null || $val === '')) continue; // empty = keep the saved secret
            $settings->set($key, $val, $group, $type === 'secret');
        }
        if ($group === 'checkout') {
            foreach ((array) $request->input('zones') as $id => $z) {
                DeliveryZone::whereKey($id)->update(['name_en' => $z['name_en'], 'charge' => (float) $z['charge'], 'estimated_days' => $z['estimated_days'] ?? null, 'is_active' => ! empty($z['is_active'])]);
            }
            if ($request->filled('new_zone.name_en')) DeliveryZone::create(['name_en' => $request->input('new_zone.name_en'), 'charge' => (float) $request->input('new_zone.charge'), 'sort_order' => 9]);
        }
        if ($group === 'courier') {
            foreach (Courier::all() as $c) {
                $in = (array) $request->input("couriers.{$c->id}");
                $c->is_active = ! empty($in['is_active']);
                $c->mode = ($in['mode'] ?? 'sandbox') === 'live' ? 'live' : 'sandbox';
                if (! empty($in['webhook_secret'])) $c->webhook_secret = $in['webhook_secret'];
                $cred = $c->credentials_array;
                foreach ((array) ($in['cred'] ?? []) as $k => $v) if ($v !== null && $v !== '') $cred[$k] = $v;
                if ($cred) $c->setCredentialsArray($cred);
                $c->save();
            }
            if ($request->filled('default_courier')) { Courier::query()->update(['is_default' => 0]); Courier::whereKey($request->input('default_courier'))->update(['is_default' => 1]); }
        }
        PageCache::flush();
        return back()->with('ok', 'Settings saved.');
    }

    public function clearCache()
    {
        PageCache::flush();
        app(Settings::class)->flush();
        Artisan::call('view:clear');
        return back()->with('ok', 'Website cache cleared.');
    }

    private function guard(string $group): void
    {
        if (! empty(self::GROUPS[$group]['integration'])) abort_unless(auth('admin')->user()->hasPermission('settings.integrations'), 403);
    }
}
