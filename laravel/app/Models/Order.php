<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Packed', 'shipped' => 'Shipped',
        'delivered' => 'Delivered', 'on_hold' => 'On hold', 'cancelled' => 'Cancelled', 'returned' => 'Returned',
    ];

    /** Allowed status changes (OrderStatusService validates against this). */
    public const FLOW = [
        'pending' => ['confirmed', 'on_hold', 'cancelled'],
        'on_hold' => ['pending', 'confirmed', 'cancelled'],
        'confirmed' => ['processing', 'shipped', 'on_hold', 'cancelled'],
        'processing' => ['shipped', 'on_hold', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    protected $guarded = ['id'];
    protected $casts = [
        'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'manual_discount' => 'decimal:2', 'delivery_charge' => 'decimal:2',
        'total' => 'decimal:2', 'cost_total' => 'decimal:2', 'paid_amount' => 'decimal:2', 'due_amount' => 'decimal:2',
        'is_phone_verified' => 'boolean', 'discreet_packaging' => 'boolean',
        'confirmed_at' => 'datetime', 'shipped_at' => 'datetime', 'delivered_at' => 'datetime', 'cancelled_at' => 'datetime',
    ];

    public function items() { return $this->hasMany(OrderItem::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function zone() { return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id'); }
    public function histories() { return $this->hasMany(OrderStatusHistory::class)->latest('id'); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function shipments() { return $this->hasMany(Shipment::class)->latest('id'); }
    public function activeShipment() { return $this->hasOne(Shipment::class)->where('is_active', 1)->latestOfMany(); }

    public function statusLabel(): string { return self::STATUSES[$this->status] ?? ucfirst($this->status); }
    public function profit(): float { return (float) $this->subtotal - (float) $this->discount_total - (float) $this->cost_total; }
}
