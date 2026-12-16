<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['price' => 'decimal:2', 'compare_price' => 'decimal:2', 'cost_price' => 'decimal:2', 'is_default' => 'boolean', 'is_active' => 'boolean', 'allow_backorder' => 'boolean'];

    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
    public function movements() { return $this->hasMany(StockMovement::class, 'variant_id')->latest('id'); }

    public function available(): int { return max(0, $this->stock_qty - $this->reserved_qty); }
    public function isLow(): bool { return $this->stock_qty <= $this->low_stock_threshold; }
}
