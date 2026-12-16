<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Sales / profit numbers (v1 profit = delivered net sales − product cost). */
class ReportService
{
    /** Totals for delivered orders between two Dhaka dates (inclusive). */
    public function profit(Carbon $from, Carbon $to): array
    {
        [$a, $b] = $this->range($from, $to);
        $r = Order::where('status', 'delivered')->whereBetween('delivered_at', [$a, $b])
            ->selectRaw('COUNT(*) orders, COALESCE(SUM(subtotal),0) gross, COALESCE(SUM(discount_total),0) discounts, COALESCE(SUM(delivery_charge),0) delivery, COALESCE(SUM(cost_total),0) cost')
            ->first();
        $net = $r->gross - $r->discounts;
        $returns = Order::where('status', 'returned')->whereBetween('updated_at', [$a, $b])->count();
        return [
            'orders' => (int) $r->orders, 'gross' => (float) $r->gross, 'discounts' => (float) $r->discounts,
            'net' => (float) $net, 'cost' => (float) $r->cost, 'profit' => (float) ($net - $r->cost),
            'margin' => $net > 0 ? round(($net - $r->cost) / $net * 100, 1) : 0, 'delivery' => (float) $r->delivery,
            'returns' => $returns,
        ];
    }

    /** Per-day rows for charts/tables. */
    public function daily(Carbon $from, Carbon $to): array
    {
        [$a, $b] = $this->range($from, $to);
        $rows = Order::where('status', 'delivered')->whereBetween('delivered_at', [$a, $b])
            ->selectRaw("DATE(CONVERT_TZ(delivered_at,'+00:00','+06:00')) d, COUNT(*) orders, SUM(subtotal-discount_total) net, SUM(cost_total) cost")
            ->groupBy('d')->get()->keyBy('d');
        $placed = Order::whereBetween('created_at', [$a, $b])
            ->selectRaw("DATE(CONVERT_TZ(created_at,'+00:00','+06:00')) d, COUNT(*) n, SUM(total) amt")->groupBy('d')->get()->keyBy('d');
        $out = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $k = $d->toDateString();
            $r = $rows[$k] ?? null; $p = $placed[$k] ?? null;
            $out[] = ['date' => $k, 'placed' => (int) ($p->n ?? 0), 'placed_amount' => (float) ($p->amt ?? 0), 'delivered' => (int) ($r->orders ?? 0),
                'net' => (float) ($r->net ?? 0), 'cost' => (float) ($r->cost ?? 0), 'profit' => (float) (($r->net ?? 0) - ($r->cost ?? 0))];
        }
        return $out;
    }

    public function topProducts(Carbon $from, Carbon $to, int $limit = 8): array
    {
        [$a, $b] = $this->range($from, $to);
        return DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.status', 'delivered')->whereBetween('o.delivered_at', [$a, $b])->whereNull('o.deleted_at')
            ->selectRaw('i.product_name, SUM(i.quantity) qty, SUM(i.line_total) sales, SUM(i.line_total - i.unit_cost*i.quantity) profit')
            ->groupBy('i.product_name')->orderByDesc('sales')->limit($limit)->get()->all();
    }

    private function range(Carbon $from, Carbon $to): array
    {
        return [$from->copy()->startOfDay()->shiftTimezone('Asia/Dhaka')->utc(), $to->copy()->endOfDay()->shiftTimezone('Asia/Dhaka')->utc()];
    }
}
