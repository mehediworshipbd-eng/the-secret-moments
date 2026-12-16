<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index() { return view('admin.misc.coupons', ['coupons' => Coupon::latest('id')->paginate(30), 'edit' => null]); }
    public function create() { return view('admin.misc.coupons', ['coupons' => Coupon::latest('id')->paginate(30), 'edit' => new Coupon(['type' => 'percent', 'is_active' => true])]); }
    public function edit(Coupon $coupon) { return view('admin.misc.coupons', ['coupons' => Coupon::latest('id')->paginate(30), 'edit' => $coupon]); }

    private function data(Request $r, ?Coupon $c = null): array
    {
        $d = $r->validate([
            'code' => 'required|alpha_dash|max:40|unique:coupons,code'.($c ? ','.$c->id : ''), 'description' => 'nullable|string|max:255',
            'type' => 'required|in:percent,fixed,free_shipping', 'value' => 'nullable|numeric|min:0', 'max_discount' => 'nullable|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0', 'usage_limit' => 'nullable|integer|min:1', 'usage_per_customer' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date',
        ]);
        $d['value'] = $d['value'] ?? 0;
        return $d + ['is_active' => $r->boolean('is_active'), 'first_order_only' => $r->boolean('first_order_only'), 'combine_with_flash_sale' => $r->boolean('combine_with_flash_sale')];
    }

    public function store(Request $r) { Coupon::create($this->data($r)); return redirect()->route('admin.coupons.index')->with('ok', 'Coupon created.'); }
    public function update(Request $r, Coupon $coupon) { $coupon->update($this->data($r, $coupon)); return redirect()->route('admin.coupons.index')->with('ok', 'Coupon saved.'); }
    public function destroy(Coupon $coupon) { $coupon->delete(); return back()->with('ok', 'Coupon deleted.'); }
}
