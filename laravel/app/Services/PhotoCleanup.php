<?php

namespace App\Services;

use App\Http\Middleware\PageCache;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;

/**
 * Per product: removes photos that look bad (copies of another photo, blurry, another shop's
 * promo badge) and puts the best full product shot first, so the main photo is never a colour
 * swatch, texture close-up, label or text-heavy picture. A product always keeps at least one photo.
 */
class PhotoCleanup
{
    public function __construct(private PhotoAudit $audit) {}

    /**
     * @return array{product: int, name: string, before: array, after: array, removed: array, notes: array}|null
     *         null when nothing changes
     */
    public function product(Product $product, bool $apply): ?array
    {
        $images = $product->images()->get()->filter(fn ($i) => str_starts_with($i->path, 'uploads/') && is_file(public_path($i->path.'.webp')))->values();
        if ($images->isEmpty()) return null;

        $rows = [];
        foreach ($images as $pos => $img) {
            $m = $this->audit->measure(public_path($img->path.'.webp'));
            if (! $m) continue;
            $flags = [];
            if ($m['badge']) $flags[] = 'promo badge';
            if ($m['sharp'] < 40 && $m['detail'] < 8) $flags[] = 'blurry';
            if ($m['colors'] <= 25 && $m['detail'] < 15) $flags[] = 'swatch / close-up';
            if ($m['detail'] > 70 && $m['sharp'] > 6000) $flags[] = 'label / text';
            if ($m['object'] > 0.9 && $m['ring_std'] < 25 && $m['colors'] < 40) $flags[] = 'swatch / close-up';
            $rows[] = ['img' => $img, 'm' => $m, 'pos' => $pos, 'flags' => array_values(array_unique($flags))];
        }
        if (! $rows) return null;
        $best = max(array_map(fn ($r) => $r['m']['sharp'], $rows));
        foreach ($rows as &$r) if (count($rows) > 1 && $r['m']['sharp'] < 0.15 * $best && $r['m']['sharp'] < 150 && $r['m']['white'] < 0.5 && ! in_array('blurry', $r['flags'], true)) $r['flags'][] = 'blurry';
        unset($r);

        // copies: keep the first (or sharper) of photos that look the same
        foreach ($rows as $i => &$a) {
            for ($j = 0; $j < $i; $j++) {
                $b = $rows[$j];
                if (in_array('copy', $b['flags'], true)) continue;
                if (PhotoAudit::distance($a['m']['hash'], $b['m']['hash']) <= 12) { $a['flags'][] = 'copy'; break; }
            }
        }
        unset($a);

        // remove: copies, blurry and promo-badge photos, but never the last good one
        $removable = fn ($r) => (bool) array_intersect($r['flags'], ['copy', 'blurry', 'promo badge']);
        $keep = array_values(array_filter($rows, fn ($r) => ! $removable($r)));
        $remove = array_values(array_filter($rows, $removable));
        if (! $keep) { // every photo has a problem: keep the best of them
            usort($remove, fn ($x, $y) => $this->score($y) <=> $this->score($x));
            $keep = [array_shift($remove)];
        }

        // order: best full product shot first; otherwise keep the shop's own order
        usort($keep, fn ($x, $y) => $this->score($y) <=> $this->score($x) ?: $x['pos'] <=> $y['pos']);

        $before = array_map(fn ($r) => $r['img']->path, $rows);
        $after = array_map(fn ($r) => $r['img']->path, $keep);
        if ($before === $after && ! $remove) return null;

        if ($apply) {
            DB::transaction(function () use ($product, $keep, $remove) {
                foreach ($keep as $i => $r) $r['img']->update(['sort_order' => $i]);
                $product->thumbnail = $keep[0]['img']->path;
                $product->saveQuietly();
                foreach ($remove as $r) {
                    $path = $r['img']->path;
                    $r['img']->delete();
                    if (! ProductImage::where('path', $path)->exists() && ! Product::withTrashed()->where('thumbnail', $path)->exists()) {
                        @unlink(public_path($path.'.webp'));
                        @unlink(public_path($path.'-sm.webp'));
                        @unlink(public_path($path.'-lg.webp'));
                    }
                }
            });
        }

        return [
            'product' => $product->id, 'name' => $product->name_en,
            'before' => $before, 'after' => $after,
            'removed' => array_map(fn ($r) => ['path' => $r['img']->path, 'why' => implode(', ', array_intersect($r['flags'], ['copy', 'blurry', 'promo badge']))], $remove),
            'notes' => array_map(fn ($r) => $r['img']->path.': '.implode(', ', $r['flags']), array_filter($rows, fn ($r) => $r['flags'])),
        ];
    }

    /** Higher = better main photo. */
    private function score(array $r): float
    {
        $f = $r['flags']; $m = $r['m'];
        $s = 100 - 6 * $r['pos'];
        if (in_array('promo badge', $f, true)) $s -= 80;
        if (in_array('swatch / close-up', $f, true)) $s -= 60;
        if (in_array('label / text', $f, true)) $s -= 30;
        if (in_array('blurry', $f, true)) $s -= 50;
        return $s + min($m['sharp'], 1500) / 300;
    }
}
