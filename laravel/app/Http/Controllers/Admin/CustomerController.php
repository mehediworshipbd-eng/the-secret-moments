<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $customers = Customer::when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('phone', 'like', "%$q%")->orWhere('name', 'like', "%$q%")))
            ->orderByDesc('last_order_at')->paginate(30)->withQueryString();
        return view('admin.misc.customers', compact('customers'));
    }

    public function block(Customer $customer)
    {
        $customer->update(['is_blocked' => ! $customer->is_blocked]);
        return back()->with('ok', $customer->phone.($customer->is_blocked ? ' blocked (cannot order).' : ' unblocked.'));
    }
}
