<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $table = 'shipments';
    protected $guarded = ['id'];
    protected $casts = ['request_payload' => 'array', 'response_payload' => 'array', 'is_active' => 'boolean', 'last_synced_at' => 'datetime', 'delivered_at' => 'datetime'];
    public function order() { return $this->belongsTo(Order::class); }
    public function courier() { return $this->belongsTo(Courier::class); }
    public function events() { return $this->hasMany(ShipmentEvent::class)->latest('id'); }
}
