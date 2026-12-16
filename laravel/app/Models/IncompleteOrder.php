<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncompleteOrder extends Model
{
    protected $table = 'incomplete_orders';
    protected $guarded = ['id'];
    protected $casts = ['cart' => 'array'];
}
