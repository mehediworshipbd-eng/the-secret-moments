<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function index(ReportService $reports)
    {
        $today = now('Asia/Dhaka')->startOfDay();
        $todayUtc = $today->copy()->utc();
        $todayOrders = Order::where('created_at', '>=', $todayUtc);
        $stats = [
            'today_orders' => (clone $todayOrders)->count(),
            'today_amount' => (float) (clone $todayOrders)->where('status', '!=', 'cancelled')->sum('total'),
            'pending' => Order::where('status', 'pending')->count(),
            'to_ship' => Order::whereIn('status', ['confirmed', 'processing'])->count(),
            'in_transit' => Order::where('status', 'shipped')->count(),
            'cod_due' => (float) Order::where('status', 'shipped')->sum('due_amount'),
        ];
        $month = $reports->profit(now('Asia/Dhaka')->startOfMonth(), now('Asia/Dhaka'));
        $days = $reports->daily(now('Asia/Dhaka')->subDays(13)->startOfDay(), now('Asia/Dhaka'));
        $statusCounts = Order::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');
        $low = ProductVariant::with('product')->whereHas('product', fn ($q) => $q->whereNull('deleted_at'))
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')->where('is_active', 1)->orderBy('stock_qty')->limit(8)->get();
        $recent = Order::latest('id')->limit(8)->get();
        $top = $reports->topProducts(now('Asia/Dhaka')->subDays(29), now('Asia/Dhaka'), 5);
        return view('admin.dashboard', compact('stats', 'month', 'days', 'statusCounts', 'low', 'recent', 'top'));
    }
}
