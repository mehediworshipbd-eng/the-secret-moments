<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 'stock_movements';
    protected $guarded = ['id'];
    const UPDATED_AT = null;
    public function variant() { return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed(); }
    public function admin() { return $this->belongsTo(Admin::class); }
}
