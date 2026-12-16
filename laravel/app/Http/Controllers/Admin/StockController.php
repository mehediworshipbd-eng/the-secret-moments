<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $filter = $request->query('filter');
        $variants = ProductVariant::with('product')->whereHas('product')
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('sku', 'like', "%$q%")->orWhereHas('product', fn ($p) => $p->where('name_en', 'like', "%$q%"))))
            ->when($filter === 'low', fn ($x) => $x->whereColumn('stock_qty', '<=', 'low_stock_threshold')->where('stock_qty', '>', 0))
            ->when($filter === 'out', fn ($x) => $x->where('stock_qty', '<=', 0))
            ->orderBy('stock_qty')->paginate(40)->withQueryString();
        $all = ProductVariant::whereHas('product');
        $summary = [
            'skus' => (clone $all)->count(),
            'units' => (int) (clone $all)->sum('stock_qty'),
            'value_cost' => (float) (clone $all)->selectRaw('SUM(GREATEST(stock_qty,0) * cost_price) v')->value('v'),
            'value_sale' => (float) (clone $all)->selectRaw('SUM(GREATEST(stock_qty,0) * price) v')->value('v'),
            'low' => (clone $all)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->where('stock_qty', '>', 0)->count(),
            'out' => (clone $all)->where('stock_qty', '<=', 0)->count(),
        ];
        return view('admin.misc.stock', compact('variants', 'summary', 'filter'));
    }

    public function adjust(Request $request, StockService $stock)
    {
        $data = $request->validate(['variant_id' => 'required|exists:product_variants,id', 'type' => 'required|in:purchase,adjustment,damage,return',
            'quantity' => 'required|integer|not_in:0', 'unit_cost' => 'nullable|numeric|min:0', 'note' => 'nullable|string|max:255']);
        $v = ProductVariant::findOrFail($data['variant_id']);
        $qty = in_array($data['type'], ['damage'], true) ? -abs($data['quantity']) : ($data['type'] === 'adjustment' ? (int) $data['quantity'] : abs($data['quantity']));
        if ($data['type'] === 'purchase' && ! empty($data['unit_cost'])) {
            // weighted average cost so profit stays accurate
            $old = max(0, $v->stock_qty);
            $v->cost_price = round(($old * $v->cost_price + $qty * $data['unit_cost']) / max(1, $old + $qty), 2);
            $v->save();
        }
        $stock->move($v, $qty, $data['type'], ['note' => $data['note'] ?? null, 'unit_cost' => $data['unit_cost'] ?? $v->cost_price]);
        PageCache::flush();
        return back()->with('ok', "Stock updated: {$v->sku} ".($qty > 0 ? '+' : '').$qty.'.');
    }

    public function history(Request $request)
    {
        $rows = StockMovement::with(['variant.product', 'admin'])
            ->when($request->query('variant'), fn ($x, $v) => $x->where('variant_id', $v))
            ->when($request->query('type'), fn ($x, $t) => $x->where('type', $t))
            ->latest('id')->paginate(50)->withQueryString();
        return view('admin.misc.stock-history', compact('rows'));
    }
}
