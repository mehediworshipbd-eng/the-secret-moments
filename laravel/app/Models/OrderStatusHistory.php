<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_histories';
    protected $guarded = ['id'];
    const UPDATED_AT = null;
    public function admin() { return $this->belongsTo(Admin::class); }
}
