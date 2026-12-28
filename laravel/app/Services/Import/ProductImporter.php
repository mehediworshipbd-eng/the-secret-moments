<?php

namespace App\Services\Import;

use App\Http\Middleware\PageCache;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bulk product import from CSV rows (our template or a WooCommerce product export).
 * One row = one product, or one variant when parent_sku is filled.
 * Products are matched by SKU, so running the same file again updates instead of duplicating.
 */
class ProductImporter
{
    /** Our template columns. Other names on the right are accepted too (WooCommerce export etc.). */
    public const COLUMNS = [
        'name' => ['name', 'product name', 'title', 'name_en'],
        'sku' => ['sku', 'code', 'product code'],
        'category' => ['category', 'categories', 'category path'],
        'price' => ['price', 'selling price', 'sale price'],
        'regular_price' => ['regular price', 'compare_price', 'compare price', 'old price', 'mrp'],
        'cost_price' => ['cost_price', 'cost price', 'cost', 'buying price', 'purchase price'],
        'stock' => ['stock', 'stock_qty', 'quantity', 'qty'],
        'brand' => ['brand', 'brands'],
        'short_description' => ['short_description', 'short description', 'summary'],
        'description' => ['description', 'details', 'long description'],
        'images' => ['images', 'image', 'image url', 'image urls', 'photos'],
        'status' => ['status'],
        'published' => ['published'],
        'weight_grams' => ['weight_grams', 'weight (g)', 'weight grams'],
        'variant_label' => ['variant_label', 'variant', 'attribute 1 value(s)', 'option'],
        'parent_sku' => ['parent_sku', 'parent', 'parent sku'],
        'type' => ['type'],
        'in_stock' => ['in_stock', 'in stock?', 'in stock'],
    ];

    public const TEMPLATE_HEADER = ['name', 'sku', 'category', 'price', 'regular_price', 'cost_price', 'stock', 'brand', 'short_description', 'description', 'images', 'status', 'variant_label', 'parent_sku'];

    private CategoryMatcher $matcher;
    private ?Category $fallback;
    /** photo address => saved photo id, for the product being imported: a colour row can point at a photo its product already has */
    private array $saved = [];

    /**
     * @param array{root?: ?string, fallback?: ?string, status?: string, default_stock?: int, images?: bool, update?: bool, max_images?: int} $opt
     */
    public function __construct(private StockService $stock, private ImageStore $images, private array $opt = [])
    {
        $this->opt += ['root' => null, 'fallback' => null, 'status' => 'draft', 'default_stock' => 0, 'images' => true, 'update' => true, 'max_images' => 5, 'skip_unmatched' => false, 'adult' => false];
        $this->matcher = new CategoryMatcher($this->opt['root']);
        $this->fallback = $this->opt['fallback'] ? Category::find($this->opt['fallback']) : ($this->opt['root'] ? Category::where('slug', $this->opt['root'])->first() : null);
    }

    /** Read a CSV file into rows keyed by our column names. */
    public static function readCsv(string $file): array
    {
        $fh = fopen($file, 'r');
        $first = (string) fgets($fh);
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
        $head = array_map(fn ($h) => self::column($h), str_getcsv($first, $delim, '"', ''));
        $rows = [];
        while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
            if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) continue;
            $row = [];
            foreach ($head as $i => $col) if ($col && ! isset($row[$col])) $row[$col] = trim((string) ($r[$i] ?? ''));
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

    public static function column(string $header): ?string
    {
        $h = strtolower(trim($header));
        foreach (self::COLUMNS as $col => $names) if ($h === $col || in_array($h, $names, true)) return $col;
        return null;
    }

    /**
     * Import one row. Returns ['result' => created|updated|variant|skipped|error, 'message' => ..., 'category' => ...].
     */
    public function importRow(array $row): array
    {
        $name = trim($row['name'] ?? '');
        $type = strtolower($row['type'] ?? '');
        if ($name === '' && empty($row['parent_sku'])) return ['result' => 'skipped', 'message' => 'No product name'];
        [$price, $compare] = $this->prices($row);

        try {
            return DB::transaction(function () use ($row, $name, $type, $price, $compare) {
                if (! empty($row['parent_sku']) || $type === 'variation') return $this->importVariant($row, $price, $compare);
                if ($price === null && $type === 'variable') $price = 0.0; // WooCommerce export: prices are on the variation rows
                if ($price === null) return ['result' => 'skipped', 'message' => "No price for \"{$name}\""];
                return $this->importProduct($row, $name, $price ?? 0, $compare);
            });
        } catch (\Throwable $e) {
            report($e);
            return ['result' => 'error', 'message' => ($name ?: ($row['sku'] ?? 'row')).': '.Str::limit($e->getMessage(), 180)];
        }
    }

    private function importProduct(array $row, string $name, float $price, ?float $compare): array
    {
        $sku = $this->cleanSku($row['sku'] ?? '') ?: null;
        $variant = $sku ? $this->findSku($sku) : null;
        $product = $variant ? Product::withTrashed()->find($variant->product_id) : null;
        if ($product && ! $this->opt['update']) return ['result' => 'skipped', 'message' => "{$name}: SKU {$sku} already exists"];

        $match = $this->matcher->match($row['category'] ?? '');
        if (! $match['category'] && $this->opt['skip_unmatched']) return ['result' => 'skipped', 'message' => "{$name}: no matching category (".Str::limit($row['category'] ?? '', 80).')'];
        $cat = $match['category'] ?? $this->fallback;
        if (! $cat) return ['result' => 'error', 'message' => "{$name}: category \"".($row['category'] ?? '')."\" not found and no fallback category chosen"];

        $isNew = ! $product;
        $product ??= new Product(['created_by' => auth('admin')->id(), 'slug' => $this->uniqueSlug($name)]);
        if ($product->trashed()) $product->restore();
        $status = strtolower($row['status'] ?? '');
        if (! in_array($status, ['draft', 'active', 'hidden'], true)) $status = $isNew ? $this->opt['status'] : $product->status;
        if (($row['published'] ?? '') === '-1' || ($row['published'] ?? '') === '0') $status = 'draft';

        $product->fill(array_filter([
            'name_en' => Str::limit($name, 200, ''),
            'category_id' => $cat->id,
            'brand_id' => $this->brandId($row['brand'] ?? ''),
            'short_description_en' => $this->shortText($row['short_description'] ?? '') ?: null,
            'description_en' => $this->cleanHtml($row['description'] ?? '') ?: null,
            'weight_grams' => is_numeric($row['weight_grams'] ?? null) ? (int) $row['weight_grams'] : null,
        ], fn ($v) => $v !== null) + ['status' => $status]);
        if ($status === 'active') $product->published_at ??= now();
        // --adult: sexual-wellness items; the parcel and SMS show the discreet name, not the product name
        if ($this->opt['adult']) { $product->is_adult = 1; $product->discreet_name = $product->discreet_name ?: 'Personal care item'; }
        $product->save();

        $ids = array_map('intval', explode('/', $cat->path));
        $product->categories()->syncWithoutDetaching($ids);
        if (! $isNew && $product->category_id !== $cat->id) $product->categories()->sync($ids);

        $sku ??= $this->autoSku($product);
        $variant = $product->variants()->withTrashed()->where('sku', $sku)->first();
        $only = $isNew ? null : $product->variants()->get();
        if (! $variant && $only && $only->count() === 1 && ! $only->first()->label_en) $variant = $only->first();
        // a product that already has real variants (added by variant rows) keeps them; its own row only updates the product info
        if ($variant || $isNew || $only->isEmpty()) {
            $this->saveVariant($product, $variant, [
                'sku' => $sku, 'label_en' => null, 'price' => $price, 'compare_price' => $compare,
                'cost_price' => $row['cost_price'] ?? null, 'stock' => $row['stock'] ?? null, 'out' => $this->soldOut($row), 'is_default' => 1,
            ]);
        }

        $imgCount = $this->images($product, $row['images'] ?? '');
        $product->refresh()->refreshCache();
        PageCache::flush();

        $note = $match['category'] ? ($match['exact'] ? '' : ' (nearest category)') : ' (fallback category)';
        return ['result' => $isNew ? 'created' : 'updated', 'message' => $name.($imgCount ? " · {$imgCount} photo(s)" : ''),
            'category' => $this->matcher->pathName($cat).$note, 'exact' => (bool) $match['exact'], 'product_id' => $product->id];
    }

    private function importVariant(array $row, ?float $price, ?float $compare): array
    {
        $parentSku = $this->cleanSku($row['parent_sku'] ?? '');
        $parent = $parentSku ? $this->findSku($parentSku)?->product : null;
        if (! $parent) return ['result' => 'error', 'message' => "Variant row: parent SKU \"{$parentSku}\" not found (put the main product row above its variants)"];
        if ($price === null) return ['result' => 'skipped', 'message' => "Variant of {$parent->name_en}: no price"];
        $label = Str::limit(trim($row['variant_label'] ?? '') ?: trim($row['name'] ?? ''), 120, '');
        $sku = $this->cleanSku($row['sku'] ?? '') ?: $parentSku.'-'.Str::upper(Str::slug($label ?: Str::random(4)));

        // the main row's own single variant is a stand-in: once real variants arrive it is removed
        $placeholder = $parent->variants()->where('sku', $parentSku)->first();
        if ($placeholder) {
            $main = Str::limit($parentSku, 59, '').'~main';
            // an earlier run already parked a stand-in under that SKU: move it aside so the names do not clash
            ProductVariant::withTrashed()->where('sku', $main)->where('id', '!=', $placeholder->id)->get()
                ->each(fn ($old) => $old->forceFill(['sku' => Str::limit($parentSku, 50, '').'~old'.$old->id])->saveQuietly());
            $placeholder->update(['sku' => $main, 'is_active' => 0]); $placeholder->delete();
        }

        $variant = ProductVariant::withTrashed()->where('sku', $sku)->first();
        $variant = $this->saveVariant($parent, $variant, ['sku' => $sku, 'label_en' => $label, 'price' => $price, 'compare_price' => $compare,
            'cost_price' => $row['cost_price'] ?? null, 'stock' => $row['stock'] ?? null, 'out' => $this->soldOut($row), 'is_default' => $parent->variants()->count() === 0 ? 1 : 0]);
        $this->images($parent, $row['images'] ?? '', append: true, variant: $variant);
        $parent->refresh()->refreshCache();
        return ['result' => 'variant', 'message' => "{$parent->name_en} · {$label}", 'product_id' => $parent->id];
    }

    /** Variant by SKU, also the main row's stand-in variant that was replaced by real options ("SKU~main"). */
    private function findSku(string $sku): ?ProductVariant
    {
        return ProductVariant::withTrashed()->where('sku', $sku)->first()
            ?? ProductVariant::withTrashed()->where('sku', $sku.'~main')->first();
    }

    private function saveVariant(Product $product, ?ProductVariant $variant, array $v): ProductVariant
    {
        $isNew = ! $variant;
        $variant ??= new ProductVariant(['product_id' => $product->id, 'stock_qty' => 0]);
        if ($variant->trashed()) $variant->restore();
        $variant->fill([
            'product_id' => $product->id, 'sku' => $v['sku'], 'label_en' => $v['label_en'] ?? $variant->label_en,
            'price' => $v['price'], 'compare_price' => $v['compare_price'], 'is_active' => 1,
            'is_default' => $v['is_default'] ?? $variant->is_default ?? 0,
            'sort_order' => $variant->sort_order ?? $product->variants()->count(),
        ]);
        if (is_numeric($v['cost_price'] ?? null)) $variant->cost_price = (float) $v['cost_price'];
        $variant->save();

        // stock: column value when given; new products get the default opening stock (0 if sold out at the source).
        // Existing products keep their stock unless the file has a stock number. All changes go through the stock ledger.
        $target = is_numeric($v['stock'] ?? null) ? (int) $v['stock'] : ($isNew ? (! empty($v['out']) ? 0 : (int) $this->opt['default_stock']) : null);
        if ($target !== null && $target !== (int) $variant->stock_qty) {
            $this->stock->move($variant, $target - (int) $variant->stock_qty, $isNew ? 'opening' : 'adjustment', ['note' => 'Bulk import']);
        }
        return $variant;
    }

    /** Download photos (comma or | separated URLs). Skips when the product already has photos. */
    private function images(Product $product, string $urls, bool $append = false, ?ProductVariant $variant = null): int
    {
        if (! $this->opt['images'] || trim($urls) === '') return 0;
        $has = $product->images()->count();
        if ($has && ! $append) return 0;
        $list = array_slice(array_values(array_unique(array_filter(array_map('trim', preg_split('/\s*[|,]\s*(?=https?:)|\s*\|\s*/', $urls))))), 0, $append ? 1 : $this->opt['max_images']);
        $n = 0;
        foreach ($list as $i => $url) {
            if ($variant && ($id = $this->saved[$product->id][$url] ?? null)) { // same photo: only note which colour it shows
                $product->images()->whereKey($id)->whereNull('variant_id')->update(['variant_id' => $variant->id]);
                continue;
            }
            $path = $this->images->fromUrl($url);
            if (! $path) continue;
            $size = @getimagesize(public_path($path.(str_ends_with($path, '_p') ? '-lg' : '').'.webp'));
            $im = $product->images()->create(['path' => $path, 'alt_en' => $product->name_en, 'sort_order' => $has + $i, 'variant_id' => $variant?->id, 'width' => $size[0] ?? null, 'height' => $size[1] ?? null]);
            $this->saved[$product->id][$url] = $im->id;
            if (! $product->thumbnail) $product->thumbnail = $path;
            $n++;
        }
        if ($n) $product->saveQuietly();
        return $n;
    }

    /** "in stock = no" from the source shop: a new product starts at 0 instead of the default opening stock. */
    private function soldOut(array $row): bool
    {
        return in_array(strtolower($row['in_stock'] ?? ''), ['no', '0', 'false'], true);
    }

    /** @return array{0: ?float, 1: ?float} [selling price, old price] */
    private function prices(array $row): array
    {
        $num = fn ($v) => is_numeric($v = str_replace([',', '৳', 'Tk', 'BDT', ' '], '', (string) $v)) ? (float) $v : null;
        $price = $num($row['price'] ?? null);
        $regular = $num($row['regular_price'] ?? null);
        if ($price === null) return [$regular, null];
        return [$price, $regular !== null && $regular > $price ? $regular : null];
    }

    private function brandId(string $name): ?int
    {
        $name = trim(explode(',', $name)[0]);
        if ($name === '') return null;
        $slug = Str::slug($name);
        return Brand::firstOrCreate(['slug' => $slug], ['name' => Str::limit($name, 120, '')])->id;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'product', 200, '');
        $slug = $base; $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->exists()) $slug = $base.'-'.$i++;
        return $slug;
    }

    private function autoSku(Product $product): string
    {
        return 'TSM-'.str_pad((string) $product->id, 5, '0', STR_PAD_LEFT);
    }

    private function cleanSku(string $sku): string
    {
        return Str::limit(trim($sku), 64, '');
    }

    private function shortText(string $s): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES))), 500, '');
    }

    /** Keep simple formatting only; drop scripts, styles, inline attributes and links to the other site. */
    private function cleanHtml(string $html): string
    {
        $html = str_replace(['\\n', "\r"], ["\n", ''], $html);
        $html = preg_replace('#<(script|style|iframe)[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags($html, '<p><br><ul><ol><li><strong><b><em><i><h2><h3><h4><table><tr><td><th><tbody><thead>');
        $html = preg_replace('#<(\w+)\s[^>]*>#', '<$1>', $html);
        return trim($html);
    }
}
