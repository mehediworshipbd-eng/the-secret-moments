<?php

namespace App\Services\Courier;

use App\Models\Order;
use App\Models\Shipment;

interface CourierDriver
{
    /** Book a parcel. Returns ['consignment_id'=>..., 'tracking_code'=>..., 'status'=>..., 'raw'=>[...]]. Throws CourierException. */
    public function createParcel(Order $order, array $options = []): array;

    /** Current normalised status: created, picked, in_transit, delivered, partial, returned, cancelled (+ raw text). */
    public function status(Shipment $shipment): array;

    /** Which credential fields this courier needs (shown in Settings > Couriers). */
    public static function fields(): array;
}
