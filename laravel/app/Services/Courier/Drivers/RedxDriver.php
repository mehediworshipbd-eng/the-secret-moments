<?php

namespace App\Services\Courier\Drivers;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\CourierDriver;
use App\Services\Courier\CourierException;
use Illuminate\Support\Facades\Http;

/** RedX open API (Bearer access token, delivery area id). */
class RedxDriver extends BaseDriver implements CourierDriver
{
    public static function fields(): array { return ['access_token' => 'API Access Token', 'default_area_id' => 'Default delivery area ID', 'default_area' => 'Default delivery area name']; }

    private function http()
    {
        $this->need(['access_token']);
        $base = $this->live() ? 'https://openapi.redx.com.bd/v1.0.0-beta' : 'https://sandbox.redx.com.bd/v1.0.0-beta';
        return [Http::timeout(20)->acceptJson()->withHeaders(['API-ACCESS-TOKEN' => 'Bearer '.$this->cred['access_token']]), $base];
    }

    public function createParcel(Order $order, array $options = []): array
    {
        [$http, $base] = $this->http();
        $payload = [
            'customer_name' => $order->name,
            'customer_phone' => $order->phone,
            'delivery_area' => $options['delivery_area'] ?? ($this->cred['default_area'] ?? $order->district ?? 'Dhaka'),
            'delivery_area_id' => (int) ($options['delivery_area_id'] ?? ($this->cred['default_area_id'] ?? 0)),
            'customer_address' => trim($order->address.', '.$order->area.', '.$order->district, ', '),
            'merchant_invoice_id' => $order->order_number,
            'cash_collection_amount' => (string) round($this->cod($order)),
            'parcel_weight' => (int) ($options['weight_grams'] ?? 500),
            'value' => (string) round((float) $order->total),
            'instruction' => $options['note'] ?? $this->itemNote($order),
        ];
        $res = $http->post($base.'/parcel', $payload);
        if (! $res->successful() || ! $res->json('tracking_id')) throw new CourierException('RedX: '.($res->json('message') ?? $res->body()));
        return ['consignment_id' => (string) $res->json('tracking_id'), 'tracking_code' => $res->json('tracking_id'),
            'status' => 'created', 'courier_status' => 'pickup-pending', 'request' => $payload, 'raw' => $res->json()];
    }

    public function status(Shipment $shipment): array
    {
        [$http, $base] = $this->http();
        $res = $http->get($base.'/parcel/info/'.$shipment->consignment_id);
        $raw = (string) ($res->json('parcel.status') ?? 'unknown');
        return ['status' => self::map($raw, ['delivered' => 'delivered', 'return' => 'returned', 'cancel' => 'cancelled', 'pickup-pending' => 'created', 'picked' => 'picked']), 'courier_status' => $raw];
    }
}
