<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Status changes + side effects (stock, counters, history). */
class OrderStatusService
{
    public function __construct(private StockService $stock, private SmsService $sms) {}

    public function canMove(Order $order, string $to): bool
    {
        return in_array($to, Order::FLOW[$order->status] ?? [], true);
    }

    public function change(Order $order, string $to, ?string $note = null, string $by = 'admin'): Order
    {
        if ($order->status === $to) return $order;
        if (! $this->canMove($order, $to)) {
            throw new InvalidArgumentException("Order can't move from {$order->statusLabel()} to ".(Order::STATUSES[$to] ?? $to).'.');
        }

        return DB::transaction(function () use ($order, $to, $note, $by) {
            $from = $order->status;
            $stockTaken = in_array($from, ['confirmed', 'processing', 'shipped', 'delivered'], true);
            $ref = ['reference_type' => 'order', 'reference_id' => $order->id];

            if ($to === 'confirmed' && ! $stockTaken) {
                foreach ($order->items as $item) {
                    if ($item->variant) $this->stock->move($item->variant, -$item->quantity, 'sale', $ref + ['unit_cost' => $item->unit_cost, 'note' => $order->order_number]);
                }
                $order->confirmed_at = now();
            }
            if ($to === 'cancelled' && $stockTaken) {
                foreach ($order->items as $item) {
                    if ($item->variant) $this->stock->move($item->variant, $item->quantity, 'cancel', $ref + ['note' => $order->order_number]);
                }
            }
            if ($to === 'returned') {
                foreach ($order->items as $item) {
                    if ($item->variant) $this->stock->move($item->variant, $item->quantity, 'return', $ref + ['note' => $order->order_number]);
                    $item->returned_qty = $item->quantity; $item->save();
                }
                $order->customer?->increment('returned_count');
            }
            if ($to === 'cancelled') { $order->cancelled_at = now(); $order->cancel_reason = $note; }
            if ($to === 'shipped') $order->shipped_at ??= now();
            if ($to === 'delivered') {
                $order->delivered_at = now();
                if ($order->payment_method === 'cod') {
                    $order->paid_amount = $order->total; $order->due_amount = 0; $order->payment_status = 'paid';
                }
                foreach ($order->items as $item) $item->product?->increment('sold_count', $item->quantity);
                if ($c = $order->customer) {
                    $c->increment('delivered_count');
                    $c->increment('total_spent', (float) $order->total);
                }
            }

            $order->status = $to;
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id, 'from_status' => $from, 'to_status' => $to, 'note' => $note,
                'changed_by_type' => $by, 'admin_id' => $by === 'admin' ? auth('admin')->id() : null,
            ]);

            if (in_array($to, ['confirmed', 'shipped', 'delivered'], true)) {
                $msg = match ($to) {
                    'confirmed' => "Your order {$order->order_number} is confirmed. Total ".tk($order->total).'. Thank you! - '.setting('site_name'),
                    'shipped' => "Your order {$order->order_number} has been sent with the courier".($order->activeShipment?->tracking_code ? ' (tracking '.$order->activeShipment->tracking_code.')' : '').'.',
                    'delivered' => "Order {$order->order_number} delivered. Thank you for shopping with ".setting('site_name').'.',
                };
                $this->sms->send($order->phone, $msg, 'order_'.$to, $order->id);
            }

            return $order;
        });
    }
}
