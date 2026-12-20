<?php

namespace App\Services\Import;

use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * Finds which of our categories an imported product belongs in.
 * Input is the other site's category text, e.g. "Colour Cosmetics > Lip Makeup > Lipstick"
 * (several paths may be separated by "," or "|"). Order of tries, deepest name first:
 *   1. the text is already one of our paths ("Cosmetic > Lips > Lipstick")
 *   2. config/import_category_map.php
 *   3. our category with the same name inside the main category (e.g. Cosmetic)
 * If the deepest name has no match, its parent's match is used and the row is flagged.
 */
class CategoryMatcher
{
    private Collection $cats;
    private array $byPath = [];
    private array $map = [];
    private ?Category $root;

    public function __construct(?string $rootSlug = null, ?array $map = null)
    {
        $this->cats = Category::orderBy('depth')->orderBy('sort_order')->orderBy('id')->get()->keyBy('id');
        foreach ($this->cats as $c) $this->byPath[$this->key($this->pathName($c))] = $c;
        foreach ($map ?? (array) config('import_category_map', []) as $from => $to) $this->map[$this->key($from)] = $to;
        $this->root = $rootSlug ? $this->cats->firstWhere('slug', $rootSlug) : null;
    }

    /** @return array{category: ?Category, exact: bool, source: string} */
    public function match(string $text): array
    {
        $best = ['category' => null, 'exact' => false, 'source' => '', 'len' => 0];
        foreach (preg_split('/\s*[|,]\s*/', trim($text)) ?: [] as $path) {
            $segments = array_values(array_filter(array_map('trim', preg_split('/\s*(>|»)\s*/u', $path)), 'strlen'));
            if (! $segments) continue;
            $r = $this->matchSegments($segments) + ['len' => count($segments)];
            // the most specific of their categories decides; on a tie an exact match wins, then our deeper category
            $better = $r['category'] && (! $best['category'] || $r['len'] > $best['len']
                || ($r['len'] === $best['len'] && (($r['exact'] && ! $best['exact']) || ($r['exact'] === $best['exact'] && $r['category']->depth > $best['category']->depth))));
            if ($better) $best = $r + ['source' => $path];
        }
        return $best;
    }

    private function matchSegments(array $segments): array
    {
        if (($c = $this->byPath[$this->key(implode(' > ', $segments))] ?? null) && $this->inRoot($c)) return ['category' => $c, 'exact' => true];
        for ($i = count($segments) - 1; $i >= 0; $i--) {
            if ($c = $this->byName($segments[$i])) return ['category' => $c, 'exact' => $i === count($segments) - 1];
        }
        return ['category' => null, 'exact' => false];
    }

    private function byName(string $name): ?Category
    {
        $k = $this->key($name);
        if (isset($this->map[$k])) {
            $c = $this->byPath[$this->key($this->map[$k])] ?? null;
            if ($c && $this->inRoot($c)) return $c;
        }
        $hits = $this->cats->filter(fn ($c) => $this->key($c->name_en) === $k && ! $c->link_to_category_id && $this->inRoot($c));
        // same name twice (e.g. "Lace" under Bras and Panties): only use it when it is unique
        return $hits->count() === 1 ? $hits->first() : null;
    }

    private function inRoot(Category $c): bool
    {
        return ! $this->root || $c->id === $this->root->id || str_starts_with($c->path, $this->root->path.'/');
    }

    public function pathName(Category $c): string
    {
        $ids = array_filter(array_map('intval', explode('/', (string) $c->path)));
        $names = array_map(fn ($id) => $this->cats[$id]->name_en ?? '', $ids ?: [$c->id]);
        return implode(' > ', $names);
    }

    public function findPath(string $path): ?Category
    {
        return $this->byPath[$this->key($path)] ?? null;
    }

    private function key(string $s): string
    {
        $s = mb_strtolower(html_entity_decode($s, ENT_QUOTES));
        $s = str_replace(['&', '+'], ' and ', $s);
        $s = preg_replace('/[^a-z0-9>]+/u', ' ', $s);
        $s = preg_replace('/\s*>\s*/', '>', trim(preg_replace('/\s+/', ' ', $s)));
        // simple plural: "eye brows" == "eyebrows", "concealers" == "concealer"
        return implode('>', array_map(fn ($p) => preg_replace('/s\b/', '', str_replace(' ', '', $p)), explode('>', $s)));
    }
}
