<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Courier;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Services\CheckoutService;
use App\Services\OrderStatusService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/** Local demo only: a demo admin + ~60 orders over the last 30 days so the dashboard has numbers. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        Admin::firstOrCreate(['email' => 'admin@thesecretmoment.com'], ['role_id' => 1, 'name' => 'Mehedi (Super Admin)', 'phone' => '01669242140', 'password' => 'Secret@2026']);
        Admin::firstOrCreate(['email' => 'staff@thesecretmoment.com'], ['role_id' => 3, 'name' => 'Order Staff', 'password' => 'Staff@2026']);
        if (Order::exists()) return;

        mt_srand(7);
        $checkout = app(CheckoutService::class);
        $status = app(OrderStatusService::class);
        $variants = ProductVariant::where('stock_qty', '>', 6)->pluck('id')->all();
        $names = ['Rahim Uddin', 'Nusrat Jahan', 'Sabbir Hossain', 'Farhana Akter', 'Tanvir Ahmed', 'Mitu Rahman', 'Arif Hasan', 'Sumaiya Islam', 'Rakib Khan', 'Jannatul Ferdous', 'Imran Kabir', 'Tania Sultana'];
        $places = [['Dhaka', 'Mirpur 10', 1], ['Dhaka', 'Dhanmondi', 1], ['Dhaka', 'Uttara Sector 7', 1], ['Dhaka', 'Mohammadpur', 1], ['Chattogram', 'Agrabad', 2], ['Sylhet', 'Zindabazar', 2], ['Khulna', 'Sonadanga', 2], ['Rajshahi', 'Shaheb Bazar', 2], ['Gazipur', 'Tongi', 2]];
        $couriers = Courier::pluck('id', 'code');

        $realNow = Carbon::now();
        for ($i = 0; $i < 62; $i++) {
            $daysAgo = $i < 8 ? mt_rand(0, 1) : mt_rand(0, 29);
            $at = $realNow->copy()->subDays($daysAgo)->setTime(mt_rand(9, 23), mt_rand(0, 59));
            if ($at->gt($realNow)) $at = $realNow->copy()->subMinutes(mt_rand(10, 300));
            Carbon::setTestNow($at);
            $items = [];
            foreach ((array) array_rand(array_flip($variants), mt_rand(1, 3)) as $v) $items[] = ['variant_id' => $v, 'qty' => mt_rand(1, 2)];
            [$district, $area, $zone] = $places[array_rand($places)];
            $name = $names[array_rand($names)];
            $order = $checkout->place([
                'name' => $name, 'phone' => '01'.mt_rand(3, 9).str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                'address' => 'House '.mt_rand(1, 90).', Road '.mt_rand(1, 20), 'district' => $district, 'area' => $area,
                'delivery_zone_id' => $zone, 'payment_method' => 'cod', 'items' => $items, 'coupon' => null,
            ], ['ip' => '127.0.0.1', 'source' => 'web', 'verified' => true]);

            // Older orders move further along the flow
            $r = mt_rand(1, 100);
            $path = match (true) {
                $daysAgo <= 1 => $r < 60 ? [] : ($r < 85 ? ['confirmed'] : ['confirmed', 'processing']),
                $daysAgo <= 4 => $r < 15 ? ['confirmed'] : ($r < 80 ? ['confirmed', 'shipped'] : ($r < 92 ? ['confirmed', 'shipped', 'delivered'] : ['cancelled'])),
                default => $r < 78 ? ['confirmed', 'shipped', 'delivered'] : ($r < 88 ? ['confirmed', 'shipped', 'returned'] : ['cancelled']),
            };
            $t = $at->copy();
            foreach ($path as $to) {
                $t->addHours(mt_rand(2, 30));
                if ($t->gt($realNow)) break;
                Carbon::setTestNow($t);
                if ($to === 'shipped') {
                    $code = ['steadfast', 'steadfast', 'pathao', 'redx'][mt_rand(0, 3)];
                    $s = Shipment::create(['order_id' => $order->id, 'courier_id' => $couriers[$code], 'consignment_id' => (string) mt_rand(10000000, 99999999),
                        'tracking_code' => strtoupper(substr($code, 0, 2)).mt_rand(100000, 999999), 'status' => 'in_transit', 'courier_status' => 'In transit', 'cod_amount' => $order->due_amount, 'last_synced_at' => $t]);
                    ShipmentEvent::create(['shipment_id' => $s->id, 'status' => 'created', 'message' => 'Booked (demo)', 'source' => 'admin']);
                }
                $order->refresh();
                $status->change($order, $to, $to === 'cancelled' ? 'Customer cancelled on call' : null, 'system');
                if ($to === 'delivered') $order->activeShipment?->update(['status' => 'delivered', 'courier_status' => 'Delivered', 'delivered_at' => $t, 'courier_charge' => $order->delivery_charge]);
                if ($to === 'returned') $order->activeShipment?->update(['status' => 'returned', 'courier_status' => 'Returned']);
            }
        }
        Carbon::setTestNow();
    }
}
