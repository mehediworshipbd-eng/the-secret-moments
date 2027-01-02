<?php

namespace App\Services;

use App\Http\Middleware\PageCache;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/** Every stock change goes through here and writes one stock_movements row (the ledger). */
class StockService
{
    public function move(ProductVariant $variant, int $qty, string $type, array $ref = []): StockMovement
    {
        return DB::transaction(function () use ($variant, $qty, $type, $ref) {
            $v = ProductVariant::whereKey($variant->id)->lockForUpdate()->first();
            $v->stock_qty += $qty;
            $v->save();
            $m = StockMovement::create([
                'variant_id' => $v->id,
                'type' => $type,
                'quantity' => $qty,
                'balance_after' => $v->stock_qty,
                'unit_cost' => $ref['unit_cost'] ?? $v->cost_price,
                'reference_type' => $ref['reference_type'] ?? 'manual',
                'reference_id' => $ref['reference_id'] ?? null,
                'note' => $ref['note'] ?? null,
                'admin_id' => $ref['admin_id'] ?? auth('admin')->id(),
            ]);
            $v->product?->refreshCache();
            if ($v->stock_qty <= 0 && $v->stock_qty - $qty > 0) DB::afterCommit(fn () => PageCache::flush()); // sold out: show it at once
            return $m;
        });
    }
}
