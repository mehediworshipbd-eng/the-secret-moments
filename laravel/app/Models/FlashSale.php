<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlashSale extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'show_on_home' => 'boolean'];

    public function items() { return $this->hasMany(FlashSaleItem::class); }

    public function scopeRunning($q)
    {
        return $q->where('is_active', 1)->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }
}
