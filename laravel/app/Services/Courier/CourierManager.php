<?php

namespace App\Services\Courier;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Services\OrderStatusService;
use Illuminate\Support\Facades\DB;

class CourierManager
{
    public const DRIVERS = [
        'steadfast' => Drivers\SteadfastDriver::class,
        'pathao' => Drivers\PathaoDriver::class,
        'redx' => Drivers\RedxDriver::class,
        'manual' => Drivers\ManualDriver::class,
    ];

    public function __construct(private OrderStatusService $status) {}

    public function driver(Courier $courier): CourierDriver
    {
        $class = self::DRIVERS[$courier->code] ?? Drivers\ManualDriver::class;
        return new $class($courier);
    }

    /** Book the order with a courier; marks old shipment inactive and moves order to "shipped". */
    public function assign(Order $order, Courier $courier, array $options = []): Shipment
    {
        if (! in_array($order->status, ['confirmed', 'processing'], true)) {
            throw new CourierException('Confirm the order before sending it to a courier.');
        }
        $order->loadMissing('items');
        $result = $this->driver($courier)->createParcel($order, $options);

        return DB::transaction(function () use ($order, $courier, $result, $options) {
            $order->shipments()->update(['is_active' => 0]);
            $s = Shipment::create([
                'order_id' => $order->id, 'courier_id' => $courier->id,
                'consignment_id' => $result['consignment_id'], 'tracking_code' => $result['tracking_code'],
                'courier_status' => $result['courier_status'] ?? null, 'status' => $result['status'] ?? 'created',
                'cod_amount' => $order->due_amount, 'weight_grams' => $options['weight_grams'] ?? null,
                'recipient_city_id' => $options['recipient_city'] ?? null, 'recipient_zone_id' => $options['recipient_zone'] ?? null,
                'is_active' => 1, 'request_payload' => $result['request'] ?? null, 'response_payload' => $result['raw'] ?? null,
                'assigned_by' => auth('admin')->id(), 'last_synced_at' => now(),
            ]);
            ShipmentEvent::create(['shipment_id' => $s->id, 'status' => $s->status, 'message' => 'Booked with '.$courier->name, 'source' => 'admin']);
            $order->unsetRelation('activeShipment');
            $this->status->change($order, 'shipped', 'Sent with '.$courier->name.($s->tracking_code ? ' · '.$s->tracking_code : ''));
            return $s;
        });
    }

    /** Pull the latest status from the courier API and move the order forward when delivered/returned. */
    public function sync(Shipment $shipment): Shipment
    {
        $r = $this->driver($shipment->courier)->status($shipment);
        $this->applyStatus($shipment, $r['status'], $r['courier_status'] ?? null, 'api');
        return $shipment;
    }

    public function applyStatus(Shipment $shipment, string $status, ?string $raw, string $source): void
    {
        $changed = $shipment->status !== $status;
        $shipment->fill(['status' => $status, 'courier_status' => $raw, 'last_synced_at' => now()]);
        if ($status === 'delivered') $shipment->delivered_at ??= now();
        $shipment->save();
        if ($changed) ShipmentEvent::create(['shipment_id' => $shipment->id, 'status' => $status, 'message' => $raw, 'source' => $source]);

        $order = $shipment->order;
        if ($status === 'delivered' && $order->status === 'shipped') $this->status->change($order, 'delivered', 'Courier: delivered', 'courier');
        if ($status === 'returned' && in_array($order->status, ['shipped', 'delivered'], true)) $this->status->change($order, 'returned', 'Courier: returned', 'courier');
    }
}
