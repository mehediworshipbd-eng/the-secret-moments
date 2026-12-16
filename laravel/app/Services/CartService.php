<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\FlashSaleItem;
use App\Models\ProductVariant;

/**
 * The cart lives in the browser (localStorage) so every page can be cached.
 * The browser sends [{variant_id, qty}] and this class re-prices it from the database.
 */
class CartService
{
    /** @return array{lines: array, subtotal: float, errors: array} */
    public function price(array $items, bool $lock = false): array
    {
        $qtys = [];
        foreach ($items as $it) {
            $id = (int) ($it['variant_id'] ?? 0);
            $q = max(0, min(50, (int) ($it['qty'] ?? 0)));
            if ($id && $q) $qtys[$id] = ($qtys[$id] ?? 0) + $q;
        }
        $query = ProductVariant::with('product')->whereIn('id', array_keys($qtys))->where('is_active', 1);
        if ($lock) $query->lockForUpdate();
        $variants = $query->get()->keyBy('id');
        $flash = $this->flashItems($variants->pluck('product_id')->all());

        $lines = []; $errors = []; $subtotal = 0;
        foreach ($qtys as $id => $q) {
            $v = $variants[$id] ?? null;
            if (! $v || ! $v->product || $v->product->status !== 'active') { $errors[] = 'An item in your bag is no longer available.'; continue; }
            if (! $v->allow_backorder && $v->available() < $q) {
                if ($v->available() <= 0) { $errors[] = "{$v->product->name_en} is out of stock."; continue; }
                $errors[] = "Only {$v->available()} of {$v->product->name_en} left; quantity updated.";
                $q = $v->available();
            }
            $regular = (float) $v->price;
            $price = $regular; $flashId = null;
            if ($f = ($flash[$v->id] ?? $flash['p'.$v->product_id] ?? null)) {
                $price = $f->discount_type === 'percent' ? round($regular * (1 - $f->discount_value / 100)) : max(0, $regular - (float) $f->discount_value);
                $flashId = $f->flash_sale_id;
            }
            $lines[] = [
                'variant_id' => $v->id, 'product_id' => $v->product_id, 'name' => $v->product->name_en,
                'variant' => $v->product->has_variants ? $v->label_en : null, 'sku' => $v->sku,
                'slug' => $v->product->slug, 'image' => $v->product->img('sm'), 'thumbnail' => $v->product->thumbnail,
                'qty' => $q, 'price' => $price, 'regular_price' => $regular, 'cost' => (float) $v->cost_price,
                'line_total' => $price * $q, 'flash_sale_id' => $flashId, 'stock' => $v->available(),
            ];
            $subtotal += $price * $q;
        }
        return ['lines' => $lines, 'subtotal' => $subtotal, 'errors' => $errors];
    }

    private function flashItems(array $productIds): array
    {
        if (! $productIds) return [];
        $rows = FlashSaleItem::whereIn('product_id', $productIds)
            ->whereHas('sale', fn ($q) => $q->running())->get();
        $out = [];
        foreach ($rows as $r) $out[$r->variant_id ?: 'p'.$r->product_id] = $r;
        return $out;
    }

    /**
     * "Secret Box": items added together from a product page get a % off (Settings: secret_box_discount)
     * on one unit of each item, when every item of the box is still in the bag.
     */
    public function boxDiscount(array $lines, array $boxes): float
    {
        $pct = (float) setting('secret_box_discount', 10);
        if ($pct <= 0) return 0;
        $byVariant = collect($lines)->keyBy('variant_id');
        $used = [];
        $discount = 0;
        foreach ($boxes as $box) {
            $ids = array_values(array_unique(array_map('intval', (array) $box)));
            if (count($ids) < 2) continue;
            if (array_filter($ids, fn ($id) => ! $byVariant->has($id) || ($used[$id] ?? 0) >= $byVariant[$id]['qty'])) continue;
            foreach ($ids as $id) { $used[$id] = ($used[$id] ?? 0) + 1; $discount += $byVariant[$id]['price'] * $pct / 100; }
        }
        return round($discount);
    }

    public function deliveryCharge(?DeliveryZone $zone, float $subtotal): float
    {
        if (! $zone) return 0;
        $free = $zone->free_above ?: setting('free_delivery_above');
        if ($free && $subtotal >= (float) $free) return 0;
        return (float) $zone->charge;
    }

    /** @return array{ok:bool, discount:float, message:string, coupon?:Coupon, free_shipping?:bool} */
    public function coupon(?string $code, float $subtotal, ?string $phone = null, array $lines = []): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') return ['ok' => false, 'discount' => 0, 'message' => ''];
        $c = Coupon::where('code', $code)->where('is_active', 1)->first();
        if (! $c || ($c->starts_at && $c->starts_at->isFuture()) || ($c->ends_at && $c->ends_at->isPast())) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This promo code is not valid.'];
        }
        if ($c->usage_limit && $c->used_count >= $c->usage_limit) return ['ok' => false, 'discount' => 0, 'message' => 'This promo code has been fully used.'];
        if ($c->min_order_amount && $subtotal < (float) $c->min_order_amount) {
            return ['ok' => false, 'discount' => 0, 'message' => 'Add '.tk($c->min_order_amount - $subtotal).' more to use this code.'];
        }
        if ($phone && $c->usage_per_customer && $c->usages()->where('phone', $phone)->count() >= $c->usage_per_customer) {
            return ['ok' => false, 'discount' => 0, 'message' => 'You have already used this code.'];
        }
        if ($phone && $c->first_order_only && \App\Models\Order::where('phone', $phone)->where('status', '!=', 'cancelled')->exists()) {
            return ['ok' => false, 'discount' => 0, 'message' => 'This code is for your first order only.'];
        }
        if (! $c->combine_with_flash_sale && collect($lines)->whereNotNull('flash_sale_id')->isNotEmpty()) {
            return ['ok' => false, 'discount' => 0, 'message' => 'Promo codes cannot be used with flash sale items.'];
        }
        $discount = match ($c->type) {
            'percent' => round($subtotal * $c->value / 100),
            'fixed' => min($subtotal, (float) $c->value),
            default => 0,
        };
        if ($c->max_discount) $discount = min($discount, (float) $c->max_discount);
        return ['ok' => true, 'discount' => $discount, 'coupon' => $c, 'free_shipping' => $c->type === 'free_shipping',
            'message' => $c->type === 'free_shipping' ? 'Free delivery applied.' : tk($discount).' discount applied.'];
    }
}
