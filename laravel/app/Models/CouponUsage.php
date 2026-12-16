<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouponUsage extends Model
{
    protected $table = 'coupon_usages';
    protected $guarded = ['id'];
    const UPDATED_AT = null;
}
