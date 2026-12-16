<?php

namespace App\Services\Courier\Drivers;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\CourierDriver;

/** Manual courier: staff type the tracking code themselves (works without any API key). */
class ManualDriver extends BaseDriver implements CourierDriver
{
    public static function fields(): array { return []; }

    public function createParcel(Order $order, array $options = []): array
    {
        $code = $options['tracking_code'] ?? null;
        return ['consignment_id' => $code ?: 'M-'.$order->order_number, 'tracking_code' => $code,
            'status' => 'created', 'courier_status' => 'Booked manually', 'request' => $options, 'raw' => []];
    }

    public function status(Shipment $shipment): array
    {
        return ['status' => $shipment->status, 'courier_status' => $shipment->courier_status];
    }
}
