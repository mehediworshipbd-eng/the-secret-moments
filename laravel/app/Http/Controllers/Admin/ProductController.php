<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Import\ImageStore;
use App\Http\Middleware\PageCache;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $products = Product::with(['category', 'variants'])
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name_en', 'like', "%$q%")->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', "%$q%"))))
            ->when($request->query('category'), fn ($x, $c) => $x->whereHas('categories', fn ($y) => $y->whereIn('categories.id', Category::find($c)?->subtreeIds() ?? [])))
            ->when($request->query('status'), fn ($x, $s) => $x->where('status', $s))
            ->when($request->query('stock') === 'out', fn ($x) => $x->where('total_stock', '<=', 0))
            ->latest('id')->paginate(25)->withQueryString();
        $mains = Category::whereNull('parent_id')->orderBy('sort_order')->get();
        return view('admin.products.index', compact('products', 'mains'));
    }

    public function create()
    {
        return $this->form(new Product(['status' => 'active']));
    }

    public function edit(Product $product)
    {
        return $this->form($product->load('variants', 'categories', 'images', 'related'));
    }

    private function form(Product $product)
    {
        $cats = CategoryController::tree(Category::orderBy('sort_order')->orderBy('id')->get());
        $all = Product::where('id', '!=', $product->id ?? 0)->orderBy('name_en')->get(['id', 'name_en']);
        return view('admin.products.form', ['product' => $product, 'cats' => $cats, 'brands' => Brand::orderBy('name')->get(), 'all' => $all]);
    }

    public function store(Request $request, StockService $stock)
    {
        $product = DB::transaction(fn () => $this->save(new Product(['created_by' => auth('admin')->id()]), $request, $stock));
        return redirect()->route('admin.products.edit', $product)->with('ok', 'Product created.');
    }

    public function update(Request $request, Product $product, StockService $stock)
    {
        DB::transaction(fn () => $this->save($product, $request, $stock));
        return redirect()->route('admin.products.edit', $product)->with('ok', 'Product saved.');
    }

    public function destroy(Product $product)
    {
        $product->update(['status' => 'hidden']);
        $product->delete();
        PageCache::flush();
        return redirect()->route('admin.products.index')->with('ok', 'Product deleted (old orders keep their data).');
    }

    private function save(Product $product, Request $request, StockService $stock): Product
    {
        $data = $request->validate([
            'name_en' => 'required|string|max:200',
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('products', 'slug')->ignore($product->id)],
            'category_id' => 'required|exists:categories,id',
            'extra_categories' => 'nullable|array', 'brand_id' => 'nullable|exists:brands,id',
            'short_description_en' => 'nullable|string|max:500', 'description_en' => 'nullable|string', 'how_to_use_en' => 'nullable|string',
            'status' => 'required|in:draft,active,hidden',
            'is_featured' => 'nullable', 'is_new_arrival' => 'nullable', 'is_best_seller' => 'nullable', 'is_adult' => 'nullable',
            'discreet_name' => 'nullable|string|max:100', 'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500',
            'related' => 'nullable|array', 'image' => 'nullable|image|max:6144', 'gallery.*' => 'nullable|image|max:6144',
            'variants' => 'required|array|min:1',
            'variants.*.id' => 'nullable|integer', 'variants.*.label_en' => 'nullable|string|max:120', 'variants.*.sku' => 'required|string|max:64',
            'variants.*.price' => 'required|numeric|min:0', 'variants.*.compare_price' => 'nullable|numeric|min:0', 'variants.*.cost_price' => 'nullable|numeric|min:0',
            'variants.*.stock_qty' => 'nullable|integer', 'variants.*.low_stock_threshold' => 'nullable|integer|min:0',
        ], ['variants.*.sku.required' => 'Every variant needs a SKU.']);

        $product->fill([
            'name_en' => $data['name_en'], 'slug' => $data['slug'] ?: Str::slug($data['name_en']).($product->exists ? '' : '-'.Str::lower(Str::random(4))),
            'category_id' => $data['category_id'], 'brand_id' => $data['brand_id'] ?? null,
            'short_description_en' => $data['short_description_en'] ?? null, 'description_en' => $data['description_en'] ?? null, 'how_to_use_en' => $data['how_to_use_en'] ?? null,
            'status' => $data['status'], 'is_featured' => $request->boolean('is_featured'), 'is_new_arrival' => $request->boolean('is_new_arrival'),
            'is_best_seller' => $request->boolean('is_best_seller'), 'is_adult' => $request->boolean('is_adult'), 'discreet_name' => $data['discreet_name'] ?? null,
            'meta_title' => $data['meta_title'] ?? null, 'meta_description' => $data['meta_description'] ?? null,
        ]);
        if ($data['status'] === 'active') $product->published_at ??= now();
        if ($request->hasFile('image')) $product->thumbnail = $this->storeImage($request->file('image'));
        $product->save();
        if ($request->hasFile('image')) $product->images()->create(['path' => $product->thumbnail, 'alt_en' => $product->name_en, 'sort_order' => 0]);
        foreach ((array) $request->file('gallery') as $i => $f) $product->images()->create(['path' => $this->storeImage($f), 'alt_en' => $product->name_en, 'sort_order' => $i + 1]);

        // categories: primary + its parents + extras (so it shows on every level page)
        $cat = Category::find($data['category_id']);
        $ids = array_map('intval', explode('/', $cat->path));
        $product->categories()->sync(array_unique(array_merge($ids, array_map('intval', $data['extra_categories'] ?? []))));
        $product->related()->sync(collect($data['related'] ?? [])->mapWithKeys(fn ($id, $i) => [(int) $id => ['type' => 'together', 'sort_order' => $i]])->all());

        // variants: price/cost/stock. Stock changes go through the stock ledger.
        $keep = [];
        foreach (array_values($data['variants']) as $i => $v) {
            $variant = ! empty($v['id']) ? $product->variants()->find($v['id']) : null;
            $variant ??= new ProductVariant(['product_id' => $product->id, 'stock_qty' => 0]);
            $newStock = (int) ($v['stock_qty'] ?? 0);
            $variant->fill([
                'label_en' => $v['label_en'] ?? null, 'sku' => $v['sku'], 'price' => $v['price'], 'compare_price' => $v['compare_price'] ?: null,
                'cost_price' => $v['cost_price'] ?? 0, 'low_stock_threshold' => $v['low_stock_threshold'] ?? 5, 'is_default' => $i === 0, 'sort_order' => $i, 'is_active' => 1,
            ]);
            $isNew = ! $variant->exists;
            $variant->save();
            $diff = $newStock - $variant->stock_qty;
            if ($diff !== 0) $stock->move($variant, $diff, $isNew ? 'opening' : 'adjustment', ['note' => $isNew ? 'Opening stock' : 'Edited on product page']);
            $keep[] = $variant->id;
        }
        $product->variants()->whereNotIn('id', $keep)->delete();
        $product->refresh()->refreshCache();
        PageCache::flush();
        return $product;
    }

    /** Save upload as WebP in two sizes (800px and 420px "-sm"); returns base path without extension. */
    private function storeImage(UploadedFile $file): string
    {
        $dir = 'uploads/products/'.date('Y/m');
        @mkdir(public_path($dir), 0775, true);
        $base = $dir.'/'.Str::lower(Str::random(16));
        $src = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $src) { $file->move(public_path($dir), basename($base).'.'.$file->extension()); return $base.'.'.$file->extension(); }
        $w = imagesx($src); $h = imagesy($src);
        if ($w / $h <= 0.9) return app(ImageStore::class)->fromFile($file->getRealPath()); // tall photos are not cropped
        foreach (['' => 800, '-sm' => 420] as $suffix => $size) {
            $side = min($w, $h);
            $dst = imagecreatetruecolor($size, $size);
            imagecopyresampled($dst, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
            imagewebp($dst, public_path($base.$suffix.'.webp'), 80);
            imagedestroy($dst);
        }
        imagedestroy($src);
        return $base;
    }
}
