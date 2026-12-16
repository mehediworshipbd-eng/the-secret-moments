<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';
    protected $guarded = ['id'];
    protected $casts = ['gateway_response' => 'array', 'paid_at' => 'datetime'];
    public function order() { return $this->belongsTo(Order::class); }
}
