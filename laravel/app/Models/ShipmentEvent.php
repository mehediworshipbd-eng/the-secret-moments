<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentEvent extends Model
{
    protected $table = 'shipment_events';
    protected $guarded = ['id'];
    const UPDATED_AT = null;
    protected $casts = ['payload' => 'array'];
}
