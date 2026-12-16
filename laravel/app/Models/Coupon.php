<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $table = 'coupons';
    protected $guarded = ['id'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'first_order_only' => 'boolean'];
    public function usages() { return $this->hasMany(CouponUsage::class); }
    public function setCodeAttribute($v) { $this->attributes['code'] = strtoupper(trim($v)); }
}
