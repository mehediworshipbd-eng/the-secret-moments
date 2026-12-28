<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = [
        'min_price' => 'decimal:2', 'max_price' => 'decimal:2', 'compare_price' => 'decimal:2',
        'has_variants' => 'boolean', 'is_featured' => 'boolean', 'is_new_arrival' => 'boolean',
        'is_best_seller' => 'boolean', 'is_adult' => 'boolean', 'published_at' => 'datetime',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function categories() { return $this->belongsToMany(Category::class, 'category_product'); }
    public function brand() { return $this->belongsTo(Brand::class); }
    public function variants() { return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id'); }
    public function images() { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
    public function reviews() { return $this->hasMany(Review::class); }
    public function related()
    {
        return $this->belongsToMany(Product::class, 'product_relations', 'product_id', 'related_product_id')
            ->withPivot('type', 'sort_order')->orderByPivot('sort_order');
    }

    public function scopeActive($q) { return $q->where('status', 'active'); }

    public function defaultVariant(): ?ProductVariant
    {
        return $this->variants->firstWhere('is_default', true) ?? $this->variants->first();
    }

    /** thumbnail is stored as "assets/img/p1" style base (no extension); -sm.webp is the small size. */
    public function img(string $size = 'md'): string
    {
        $base = $this->thumbnail ?: 'assets/img/ph-none';
        if (str_ends_with($base, '.webp') || str_ends_with($base, '.jpg') || str_ends_with($base, '.png')) return asset($base);
        return asset($base.($size === 'sm' ? '-sm' : '').'.webp');
    }

    /** Photo addresses with their widths, so phones load a small file and big screens a sharp one. */
    public function srcset(?string $base = null, int $full = 1080): string
    {
        $base ??= $this->thumbnail ?: 'assets/img/ph-none';
        if (str_contains($base, '.')) return '';
        $u = asset($base);
        return self::isTall($base) ? "$u-sm.webp 480w, $u.webp 800w".($full > 800 ? ", $u-lg.webp {$full}w" : '') : "$u-sm.webp 420w, $u.webp 800w";
    }

    /** Tall photos (4:5 and the like) are saved with a name ending in "_p", see ImageStore. */
    public static function isTall(?string $base): bool { return str_ends_with((string) $base, '_p'); }

    /** Imported shops often write names in all capitals or all small letters; show those in normal case. */
    public function getDisplayNameAttribute(): string
    {
        $n = trim($this->name_en);
        if (mb_strtoupper($n) !== $n && mb_strtolower($n) !== $n) return $n;
        $n = mb_convert_case($n, MB_CASE_TITLE);
        return preg_replace_callback('/(\d)\s?(Ml|G|Gm|Kg|Mg|Pcs|Oz|Cm|Mm)\b/', fn ($m) => $m[1].' '.strtolower($m[2]), $n);
    }

    public function getUrlAttribute(): string { return route('product', $this->slug); }

    public function getDiscountPercentAttribute(): int
    {
        $old = (float) $this->compare_price;
        return $old > 0 && $old > (float) $this->min_price ? (int) round((1 - $this->min_price / $old) * 100) : 0;
    }

    /** Recalculate cached price range + stock from variants. */
    public function refreshCache(): void
    {
        $v = $this->variants()->where('is_active', 1)->get();
        $this->min_price = $v->min('price') ?? 0;
        $this->max_price = $v->max('price') ?? 0;
        $this->compare_price = $v->sortBy('price')->first()?->compare_price;
        $this->total_stock = $v->sum('stock_qty');
        $this->has_variants = $v->count() > 1;
        $this->saveQuietly();
    }
}
