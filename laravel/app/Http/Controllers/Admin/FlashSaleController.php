<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\FlashSale;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FlashSaleController extends Controller
{
    public function index() { return view('admin.misc.flash-sales', ['sales' => FlashSale::withCount('items')->latest('id')->get(), 'edit' => null, 'products' => collect()]); }
    public function create() { return $this->form(new FlashSale(['is_active' => true, 'show_on_home' => true, 'starts_at' => now(), 'ends_at' => now()->addDays(3)])); }
    public function edit(FlashSale $flash_sale) { return $this->form($flash_sale->load('items')); }

    private function form(FlashSale $sale)
    {
        return view('admin.misc.flash-sales', ['sales' => FlashSale::withCount('items')->latest('id')->get(), 'edit' => $sale, 'products' => Product::active()->orderBy('name_en')->get(['id', 'name_en', 'min_price'])]);
    }

    private function save(Request $r, FlashSale $sale)
    {
        $d = $r->validate(['title_en' => 'required|string|max:150', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at',
            'items' => 'nullable|array', 'items.*.discount_value' => 'nullable|numeric|min:0', 'items.*.discount_type' => 'nullable|in:percent,fixed']);
        $sale->fill(['title_en' => $d['title_en'], 'slug' => $sale->slug ?: Str::slug($d['title_en']).'-'.Str::lower(Str::random(4)),
            'starts_at' => now('Asia/Dhaka')->parse($d['starts_at'])->utc(), 'ends_at' => now('Asia/Dhaka')->parse($d['ends_at'])->utc(),
            'is_active' => $r->boolean('is_active'), 'show_on_home' => $r->boolean('show_on_home')])->save();
        $sale->items()->delete();
        foreach ($d['items'] ?? [] as $pid => $it) {
            if (! empty($it['on']) || ! empty($r->input("items.$pid.on"))) {
                $sale->items()->create(['product_id' => (int) $pid, 'discount_type' => $it['discount_type'] ?? 'percent', 'discount_value' => $it['discount_value'] ?? 10]);
            }
        }
        PageCache::flush();
        return redirect()->route('admin.flash-sales.index')->with('ok', 'Flash sale saved.');
    }

    public function store(Request $r) { return $this->save($r, new FlashSale()); }
    public function update(Request $r, FlashSale $flash_sale) { return $this->save($r, $flash_sale); }
    public function destroy(FlashSale $flash_sale) { $flash_sale->items()->delete(); $flash_sale->delete(); PageCache::flush(); return back()->with('ok', 'Deleted.'); }
}
