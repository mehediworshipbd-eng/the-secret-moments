<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $table = 'delivery_zones';
    protected $guarded = ['id'];
    protected $casts = ['districts' => 'array', 'charge' => 'decimal:2', 'free_above' => 'decimal:2', 'is_active' => 'boolean'];
}
