<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function range(Request $r): array
    {
        $preset = $r->query('range', 'this_month');
        $now = now('Asia/Dhaka');
        [$from, $to] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now],
            '7d' => [$now->copy()->subDays(6)->startOfDay(), $now],
            '30d' => [$now->copy()->subDays(29)->startOfDay(), $now],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'custom' => [Carbon::parse($r->query('from', $now->toDateString()), 'Asia/Dhaka'), Carbon::parse($r->query('to', $now->toDateString()), 'Asia/Dhaka')],
            default => [$now->copy()->startOfMonth(), $now],
        };
        return [$from, $to, $preset];
    }

    public function profit(Request $request, ReportService $reports)
    {
        [$from, $to, $preset] = $this->range($request);
        $sum = $reports->profit($from, $to);
        $days = $reports->daily($from, $to);
        $top = $reports->topProducts($from, $to, 10);
        $prevLen = $from->diffInDays($to) + 1;
        $prev = $reports->profit($from->copy()->subDays($prevLen), $from->copy()->subDay());
        if ($request->query('export') === 'csv') {
            $csv = "Date,Orders placed,Delivered,Net sales,Product cost,Gross profit\n";
            foreach ($days as $d) $csv .= "{$d['date']},{$d['placed']},{$d['delivered']},{$d['net']},{$d['cost']},{$d['profit']}\n";
            return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="profit-'.$from->toDateString().'-'.$to->toDateString().'.csv"']);
        }
        return view('admin.reports.profit', compact('sum', 'days', 'top', 'from', 'to', 'preset', 'prev'));
    }

    public function sales(Request $request, ReportService $reports)
    {
        [$from, $to, $preset] = $this->range($request);
        $a = $from->copy()->startOfDay()->utc(); $b = $to->copy()->endOfDay()->utc();
        $byStatus = Order::whereBetween('created_at', [$a, $b])->selectRaw('status, COUNT(*) n, SUM(total) amount')->groupBy('status')->get()->keyBy('status');
        $byPayment = Order::whereBetween('created_at', [$a, $b])->where('status', '!=', 'cancelled')->selectRaw('payment_method, COUNT(*) n, SUM(total) amount')->groupBy('payment_method')->get();
        $byCourier = \DB::table('shipments as s')->join('couriers as c', 'c.id', '=', 's.courier_id')->join('orders as o', 'o.id', '=', 's.order_id')
            ->whereBetween('o.created_at', [$a, $b])->where('s.is_active', 1)
            ->selectRaw("c.name, COUNT(*) n, SUM(s.status='delivered') delivered, SUM(s.status='returned') returned, SUM(s.cod_amount) cod")->groupBy('c.name')->get();
        $byDistrict = Order::whereBetween('created_at', [$a, $b])->where('status', '!=', 'cancelled')->selectRaw('COALESCE(district, "—") district, COUNT(*) n, SUM(total) amount')->groupBy('district')->orderByDesc('n')->limit(10)->get();
        $days = $reports->daily($from, $to);
        return view('admin.reports.sales', compact('byStatus', 'byPayment', 'byCourier', 'byDistrict', 'days', 'from', 'to', 'preset'));
    }
}
