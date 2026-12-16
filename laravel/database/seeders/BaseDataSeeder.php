<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BaseDataSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('roles')->exists()) return;
        DB::unprepared(file_get_contents(database_path('sql/seed.sql')));

        // Extra settings used by the app (keys/API secrets left empty: add from the dashboard later)
        $now = now();
        $extra = [
            ['contact', 'whatsapp_link', 'https://wa.me/8801669242140', 'string', 0],
            ['contact', 'hours', '10 AM to 10 PM, every day', 'string', 0],
            ['payment', 'sslcommerz_note', '', 'string', 0],
            ['courier', 'pickup_name', '', 'string', 0],
            ['courier', 'pickup_phone', '01669242140', 'string', 0],
            ['courier', 'pickup_address', '', 'text', 0],
            ['courier', 'discreet_item_name', 'Personal care items', 'string', 0],
            ['seo', 'meta_description', 'Condoms, lubricants, intimate care, lingerie, cosmetics, jewelry and pet food with discreet packaging and cash on delivery all over Bangladesh.', 'text', 0],
        ];
        foreach ($extra as [$g, $k, $v, $t, $e]) {
            DB::table('settings')->insertOrIgnore(['group' => $g, 'key' => $k, 'value' => $v, 'type' => $t, 'is_encrypted' => $e, 'updated_at' => $now]);
        }
        // seed.sql uses short keys inside groups; the app reads these names
        $rename = ['phone' => 'contact_phone', 'email' => 'contact_email', 'whatsapp' => 'contact_whatsapp', 'address' => 'contact_address',
            'provider' => 'sms_provider', 'api_key' => 'sms_api_key', 'sender_id' => 'sms_sender_id', 'meta_title' => 'seo_meta_title',
            'meta_description' => 'seo_meta_description', 'facebook' => 'social_facebook', 'instagram' => 'social_instagram'];
        foreach ($rename as $from => $to) DB::table('settings')->where('key', $from)->update(['key' => $to]);
        DB::table('settings')->insertOrIgnore(['group' => 'delivery', 'key' => 'free_delivery_above', 'value' => '', 'type' => 'int', 'is_encrypted' => 0]);
        // Couriers are listed for assignment; API ones show "keys missing" until set up in Settings.
        DB::table('couriers')->whereIn('code', ['steadfast', 'pathao', 'redx'])->update(['is_active' => 1]);
        DB::table('couriers')->where('code', 'manual')->update(['name' => 'Manual / own delivery']);
    }
}
