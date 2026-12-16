<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** SSLCommerz hosted payment (bKash, Nagad, cards). Keys come from Settings > Payment. */
class SslCommerzService
{
    public function enabled(): bool
    {
        $s = app(Settings::class);
        return $s->bool('sslcommerz_enabled') && setting('sslcommerz_store_id') && setting('sslcommerz_store_password');
    }

    private function base(): string
    {
        return setting('sslcommerz_mode', 'sandbox') === 'live' ? 'https://securepay.sslcommerz.com' : 'https://sandbox.sslcommerz.com';
    }

    /** Returns the gateway URL to redirect the customer to, or null when it fails. */
    public function init(Order $order): ?string
    {
        $tran = $order->order_number.'-'.Str::upper(Str::random(5));
        $payment = Payment::create(['order_id' => $order->id, 'method' => 'sslcommerz', 'transaction_id' => $tran, 'amount' => $order->total, 'status' => 'initiated']);
        $res = Http::asForm()->timeout(25)->post($this->base().'/gwprocess/v4/api.php', [
            'store_id' => setting('sslcommerz_store_id'), 'store_passwd' => setting('sslcommerz_store_password'),
            'total_amount' => number_format((float) $order->total, 2, '.', ''), 'currency' => 'BDT', 'tran_id' => $tran,
            'success_url' => route('payment.ssl.success'), 'fail_url' => route('payment.ssl.fail'),
            'cancel_url' => route('payment.ssl.cancel'), 'ipn_url' => route('payment.ssl.ipn'),
            'cus_name' => $order->name, 'cus_phone' => $order->phone, 'cus_email' => $order->email ?: 'customer@thesecretmoment.com',
            'cus_add1' => $order->address, 'cus_city' => $order->district ?: 'Dhaka', 'cus_country' => 'Bangladesh',
            'shipping_method' => 'Courier', 'ship_name' => $order->name, 'ship_add1' => $order->address, 'ship_city' => $order->district ?: 'Dhaka', 'ship_country' => 'Bangladesh', 'ship_postcode' => '1000',
            'product_name' => 'Order '.$order->order_number, 'product_category' => 'General', 'product_profile' => 'general',
            'num_of_item' => $order->items->sum('quantity'),
        ]);
        $payment->gateway_response = $res->json();
        $payment->save();
        return $res->json('status') === 'SUCCESS' ? $res->json('GatewayPageURL') : null;
    }

    /** Validate with the SSLCommerz validation API; idempotent. */
    public function validate(string $tranId, ?string $valId): ?Order
    {
        if (! $valId) return null;
        return DB::transaction(function () use ($tranId, $valId) {
            $p = Payment::where('transaction_id', $tranId)->lockForUpdate()->first();
            if (! $p) return null;
            $order = $p->order;
            if ($p->status === 'success') return $order;

            $res = Http::timeout(25)->get($this->base().'/validator/api/validationserverAPI.php', [
                'val_id' => $valId, 'store_id' => setting('sslcommerz_store_id'), 'store_passwd' => setting('sslcommerz_store_password'), 'format' => 'json',
            ]);
            $j = $res->json() ?? [];
            $ok = in_array($j['status'] ?? '', ['VALID', 'VALIDATED'], true)
                && abs((float) ($j['amount'] ?? 0) - (float) $p->amount) < 1 && ($j['currency'] ?? 'BDT') === 'BDT';
            $p->fill(['gateway_val_id' => $valId, 'bank_tran_id' => $j['bank_tran_id'] ?? null, 'card_type' => $j['card_type'] ?? null, 'gateway_response' => $j]);
            if (! $ok) { $p->status = 'failed'; $p->save(); return null; }

            $p->status = 'success'; $p->paid_at = now(); $p->save();
            foreach ($order->items as $i) ProductVariant::whereKey($i->variant_id)->where('reserved_qty', '>=', $i->quantity)->decrement('reserved_qty', $i->quantity);
            $order->update(['payment_status' => 'paid', 'paid_amount' => $order->total, 'due_amount' => 0]);
            return $order;
        });
    }

    public function fail(string $tranId, string $status = 'failed'): ?Order
    {
        $p = Payment::where('transaction_id', $tranId)->first();
        if (! $p || $p->status === 'success') return $p?->order;
        $p->update(['status' => $status]);
        return $p->order;
    }
}
