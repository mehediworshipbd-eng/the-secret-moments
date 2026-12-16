<?php

namespace App\Services\Courier\Drivers;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\CourierDriver;
use App\Services\Courier\CourierException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Pathao Courier merchant API (OAuth token, store id, city/zone ids). */
class PathaoDriver extends BaseDriver implements CourierDriver
{
    public static function fields(): array
    {
        return ['client_id' => 'Client ID', 'client_secret' => 'Client Secret', 'username' => 'Username (email)', 'password' => 'Password', 'store_id' => 'Store ID'];
    }

    private function base(): string
    {
        return $this->live() ? 'https://api-hermes.pathao.com' : 'https://courier-api-sandbox.pathao.com';
    }

    private function token(): string
    {
        $this->need(['client_id', 'client_secret', 'username', 'password', 'store_id']);
        return Cache::remember('pathao_token_'.md5($this->cred['client_id'].$this->courier->mode), 3000, function () {
            $res = Http::timeout(20)->acceptJson()->post($this->base().'/aladdin/api/v1/issue-token', [
                'client_id' => $this->cred['client_id'], 'client_secret' => $this->cred['client_secret'],
                'username' => $this->cred['username'], 'password' => $this->cred['password'], 'grant_type' => 'password',
            ]);
            if (! $res->successful() || ! $res->json('access_token')) throw new CourierException('Pathao login failed: '.$res->body());
            return $res->json('access_token');
        });
    }

    public function createParcel(Order $order, array $options = []): array
    {
        $payload = [
            'store_id' => (int) $this->cred['store_id'],
            'merchant_order_id' => $order->order_number,
            'recipient_name' => $order->name,
            'recipient_phone' => $order->phone,
            'recipient_address' => trim($order->address.', '.$order->area.', '.$order->district, ', '),
            'delivery_type' => 48,
            'item_type' => 2,
            'item_quantity' => (int) $order->items->sum('quantity'),
            'item_weight' => max(0.5, (float) ($options['weight_kg'] ?? 0.5)),
            'amount_to_collect' => (int) round($this->cod($order)),
            'item_description' => $options['note'] ?? $this->itemNote($order),
        ];
        foreach (['recipient_city', 'recipient_zone', 'recipient_area'] as $k) if (! empty($options[$k])) $payload[$k] = (int) $options[$k];
        $res = Http::timeout(20)->acceptJson()->withToken($this->token())->post($this->base().'/aladdin/api/v1/orders', $payload);
        if (! $res->successful()) throw new CourierException('Pathao: '.($res->json('message') ?? $res->body()));
        $d = $res->json('data') ?? [];
        return ['consignment_id' => (string) ($d['consignment_id'] ?? ''), 'tracking_code' => $d['consignment_id'] ?? null,
            'status' => 'created', 'courier_status' => $d['order_status'] ?? 'Pending', 'request' => $payload, 'raw' => $res->json()];
    }

    public function status(Shipment $shipment): array
    {
        $res = Http::timeout(20)->acceptJson()->withToken($this->token())->get($this->base().'/aladdin/api/v1/orders/'.$shipment->consignment_id.'/info');
        $raw = (string) ($res->json('data.order_status') ?? 'unknown');
        return ['status' => self::map($raw, ['partial' => 'partial', 'delivered' => 'delivered', 'return' => 'returned', 'cancel' => 'cancelled', 'pickup' => 'picked', 'pending' => 'created']), 'courier_status' => $raw];
    }
}
