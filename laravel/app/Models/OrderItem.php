<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['unit_price' => 'decimal:2', 'regular_price' => 'decimal:2', 'unit_cost' => 'decimal:2', 'line_total' => 'decimal:2'];

    public function order() { return $this->belongsTo(Order::class); }
    public function variant() { return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed(); }
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
}
