<?php

namespace App\Services\Courier\Drivers;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\CourierDriver;
use App\Services\Courier\CourierException;
use Illuminate\Support\Facades\Http;

/** Steadfast (packzy) API: https://portal.packzy.com/api/v1 */
class SteadfastDriver extends BaseDriver implements CourierDriver
{
    private const BASE = 'https://portal.packzy.com/api/v1';

    public static function fields(): array { return ['api_key' => 'API Key', 'secret_key' => 'Secret Key']; }

    private function http()
    {
        $this->need(['api_key', 'secret_key']);
        return Http::timeout(20)->acceptJson()->withHeaders(['Api-Key' => $this->cred['api_key'], 'Secret-Key' => $this->cred['secret_key']]);
    }

    public function createParcel(Order $order, array $options = []): array
    {
        $payload = [
            'invoice' => $order->order_number,
            'recipient_name' => $order->name,
            'recipient_phone' => $order->phone,
            'recipient_address' => trim($order->address.', '.$order->area.', '.$order->district, ', '),
            'cod_amount' => $this->cod($order),
            'note' => $options['note'] ?? $this->itemNote($order),
        ];
        $res = $this->http()->post(self::BASE.'/create_order', $payload);
        $j = $res->json() ?? [];
        if (! $res->successful() || ($j['status'] ?? 0) != 200) {
            throw new CourierException('Steadfast: '.($j['message'] ?? $res->body()));
        }
        $c = $j['consignment'] ?? [];
        return ['consignment_id' => (string) ($c['consignment_id'] ?? ''), 'tracking_code' => $c['tracking_code'] ?? null,
            'status' => 'created', 'courier_status' => $c['status'] ?? 'in_review', 'request' => $payload, 'raw' => $j];
    }

    public function status(Shipment $shipment): array
    {
        $res = $this->http()->get(self::BASE.'/status_by_cid/'.$shipment->consignment_id);
        $raw = (string) ($res->json('delivery_status') ?? 'unknown');
        return ['status' => self::map($raw, ['partial' => 'partial', 'delivered' => 'delivered', 'cancel' => 'returned', 'hold' => 'in_transit', 'pending' => 'created', 'in_review' => 'created']), 'courier_status' => $raw];
    }
}
