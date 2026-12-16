<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CouponUsage;
use App\Models\DeliveryZone;
use App\Models\FlashSaleItem;
use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Builds and saves the order in one DB transaction (TRD 5.1). */
class CheckoutService
{
    public function __construct(private CartService $cart, private SmsService $sms) {}

    public function place(array $data, array $meta = []): Order
    {
        $phone = bd_phone($data['phone']);
        $zone = DeliveryZone::where('is_active', 1)->find($data['delivery_zone_id']);
        if (! $zone) throw ValidationException::withMessages(['delivery_zone_id' => 'Please choose a delivery area.']);

        if (Customer::where('phone', $phone)->where('is_blocked', 1)->exists()) {
            throw ValidationException::withMessages(['phone' => 'We cannot take orders from this number. Please call customer care.']);
        }

        $order = DB::transaction(function () use ($data, $phone, $zone, $meta) {
            $priced = $this->cart->price($data['items'], lock: true);
            if (! $priced['lines']) throw ValidationException::withMessages(['items' => $priced['errors'][0] ?? 'Your bag is empty.']);
            $min = (float) setting('min_order_amount', 0);
            if ($min && $priced['subtotal'] < $min) throw ValidationException::withMessages(['items' => 'Minimum order is '.tk($min).'.']);

            $subtotal = $priced['subtotal'];
            $coupon = $this->cart->coupon($data['coupon'] ?? null, $subtotal, $phone, $priced['lines']);
            $boxDiscount = $this->cart->boxDiscount($priced['lines'], $data['boxes'] ?? []);
            $discount = min($subtotal, ($coupon['ok'] ? $coupon['discount'] : 0) + $boxDiscount);
            $delivery = ($coupon['free_shipping'] ?? false) ? 0 : $this->cart->deliveryCharge($zone, $subtotal);
            $total = max(0, $subtotal - $discount + $delivery);
            $cost = collect($priced['lines'])->sum(fn ($l) => $l['cost'] * $l['qty']);

            $customer = Customer::firstOrCreate(['phone' => $phone], ['name' => $data['name']]);
            if (! $customer->name) $customer->name = $data['name'];
            if (! empty($meta['verified'])) $customer->phone_verified_at ??= now();
            $customer->orders_count++;
            $customer->last_order_at = now();
            $customer->save();

            $order = Order::create([
                'order_number' => $this->nextNumber(),
                'customer_id' => $customer->id,
                'name' => $data['name'], 'phone' => $phone, 'alt_phone' => bd_phone($data['alt_phone'] ?? null),
                'email' => $data['email'] ?? null, 'district' => $data['district'] ?? null, 'area' => $data['area'] ?? null,
                'address' => $data['address'], 'delivery_zone_id' => $zone->id, 'customer_note' => $data['note'] ?? null,
                'subtotal' => $subtotal, 'discount_total' => $discount,
                'coupon_id' => $coupon['ok'] ? $coupon['coupon']->id : null, 'coupon_code' => $coupon['ok'] ? $coupon['coupon']->code : null,
                'delivery_charge' => $delivery, 'total' => $total, 'cost_total' => $cost,
                'paid_amount' => 0, 'due_amount' => $total,
                'payment_method' => $data['payment_method'], 'payment_status' => 'unpaid', 'status' => 'pending',
                'is_phone_verified' => ! empty($meta['verified']), 'source' => $meta['source'] ?? 'web',
                'ip' => $meta['ip'] ?? null, 'user_agent' => mb_substr((string) ($meta['ua'] ?? ''), 0, 255),
            ]);

            foreach ($priced['lines'] as $l) {
                $order->items()->create([
                    'product_id' => $l['product_id'], 'variant_id' => $l['variant_id'], 'flash_sale_id' => $l['flash_sale_id'],
                    'product_name' => $l['name'], 'variant_label' => $l['variant'], 'sku' => $l['sku'], 'image' => $l['thumbnail'],
                    'unit_price' => $l['price'], 'regular_price' => $l['regular_price'], 'unit_cost' => $l['cost'],
                    'quantity' => $l['qty'], 'line_total' => $l['line_total'],
                ]);
                if ($l['flash_sale_id']) {
                    FlashSaleItem::where('flash_sale_id', $l['flash_sale_id'])->where('product_id', $l['product_id'])->increment('sold_qty', $l['qty']);
                }
                // Online payment: hold stock until paid. COD: stock goes out when staff confirm.
                if ($data['payment_method'] === 'sslcommerz') {
                    \App\Models\ProductVariant::whereKey($l['variant_id'])->increment('reserved_qty', $l['qty']);
                }
            }

            if ($coupon['ok']) {
                CouponUsage::create(['coupon_id' => $coupon['coupon']->id, 'order_id' => $order->id, 'customer_id' => $customer->id, 'phone' => $phone, 'discount' => $discount]);
                $coupon['coupon']->increment('used_count');
            }

            OrderStatusHistory::create(['order_id' => $order->id, 'to_status' => 'pending', 'note' => 'Order placed', 'changed_by_type' => $meta['source'] === 'admin' ? 'admin' : 'customer', 'admin_id' => $meta['admin_id'] ?? null]);
            IncompleteOrder::where('phone', $phone)->where('status', 'open')->update(['status' => 'converted', 'converted_order_id' => $order->id]);

            return $order;
        });

        $this->sms->send($order->phone, "Thank you! Order {$order->order_number} received. Total ".tk($order->total).'. We will call you to confirm. - '.setting('site_name'), 'order_placed', $order->id);

        return $order;
    }

    /** TSM + YYMMDD + 4-digit daily counter, row-locked so two orders never get the same number. */
    private function nextNumber(): string
    {
        $day = now('Asia/Dhaka')->format('ymd');
        $key = 'order_counter_'.$day;
        $row = Setting::where('key', $key)->lockForUpdate()->first();
        if (! $row) {
            Setting::insertOrIgnore(['group' => 'system', 'key' => $key, 'value' => '0', 'type' => 'int']);
            $row = Setting::where('key', $key)->lockForUpdate()->first();
        }
        $n = (int) $row->value + 1;
        $row->value = (string) $n;
        $row->save();
        return setting('order_prefix', 'TSM').$day.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
