<?php

namespace App\Services;

use App\Models\Product;

/**
 * Splits option names like "Brown / M (32-34)" into colours and sizes for the product page.
 * Returns null when the names are not that regular: the page then shows one plain list of options.
 */
class VariantOptions
{
    public function __construct(private ProductFilter $filter) {}

    /** @return array{colors: array, sizes: array}|null colors: [name => hex], sizes: [name => small text] */
    public function split(Product $product): ?array
    {
        $labels = $product->variants->where('is_active', true)->pluck('label_en');
        if ($labels->count() < 2 || $labels->contains(fn ($l) => ! $l)) return null;
        $parts = $labels->map(fn ($l) => explode(' / ', $l));
        if ($parts->contains(fn ($p) => count($p) !== count($parts[0]) || count($p) > 2)) return null;

        $first = $parts->pluck(0)->unique()->values();
        $hex = $this->shades($first);
        if (count($parts[0]) === 2) return $hex ? ['colors' => $hex, 'sizes' => $this->sizes($parts->pluck(1)->unique())] : null;
        if ($hex) return ['colors' => $hex, 'sizes' => []];
        return $first->every(fn ($s) => $this->filter->sizes($s)) ? ['colors' => [], 'sizes' => $this->sizes($first)] : null;
    }

    /** A circle for every colour, or null when a name is not a colour or two would look the same (lipstick shades). */
    private function shades($names): ?array
    {
        $out = [];
        foreach ($names as $name) {
            $family = $this->filter->colors($name)[0] ?? null;
            $hex = config('shop_filters.shades')[mb_strtolower($name)] ?? ($family ? config("shop_filters.colors.$family.hex") : null);
            if (! $hex || in_array($hex, $out, true)) return null;
            $out[$name] = $hex;
        }
        return $out;
    }

    /** "M (32-34)" => big "M", small "32-34". */
    private function sizes($names): array
    {
        return $names->mapWithKeys(fn ($s) => [$s => preg_match('/^(.+?)\s*\((.+)\)$/', $s, $m) ? [$m[1], $m[2]] : [$s, '']])->all();
    }
}
