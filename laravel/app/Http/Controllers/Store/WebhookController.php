<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\Shipment;
use App\Services\Courier\CourierManager;
use App\Services\Courier\Drivers\BaseDriver;
use Illuminate\Http\Request;

/** Courier status webhooks. Each courier's webhook secret is set in Settings > Couriers. */
class WebhookController extends Controller
{
    public function handle(Request $request, string $code, CourierManager $couriers)
    {
        $courier = Courier::where('code', $code)->firstOrFail();
        $secret = $courier->webhook_secret;
        $given = $request->bearerToken() ?: $request->header('X-Webhook-Secret') ?: $request->query('secret');
        if (! $secret || ! hash_equals($secret, (string) $given)) abort(401);

        $id = $request->input('consignment_id') ?? $request->input('tracking_id') ?? $request->input('tracking_code') ?? $request->input('invoice');
        $raw = (string) ($request->input('status') ?? $request->input('order_status') ?? $request->input('delivery_status') ?? '');
        $shipment = Shipment::where('courier_id', $courier->id)->where(fn ($q) => $q->where('consignment_id', $id)->orWhere('tracking_code', $id))->first();
        if ($shipment && $raw !== '') {
            $status = BaseDriver::map($raw, ['partial' => 'partial', 'delivered' => 'delivered', 'return' => 'returned', 'cancel' => 'returned', 'pick' => 'picked', 'pending' => 'created']);
            $couriers->applyStatus($shipment, $status, $raw, 'webhook');
        }
        return response()->json(['status' => 'success']);
    }
}
