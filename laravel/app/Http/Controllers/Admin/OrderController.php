<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Courier;
use App\Models\DeliveryZone;
use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Services\CheckoutService;
use App\Services\Courier\CourierException;
use App\Services\Courier\CourierManager;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q'));
        $orders = Order::with(['activeShipment.courier', 'items'])
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('order_number', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%")))
            ->when($request->query('from'), fn ($x, $d) => $x->where('created_at', '>=', now('Asia/Dhaka')->parse($d)->startOfDay()->utc()))
            ->when($request->query('to'), fn ($x, $d) => $x->where('created_at', '<=', now('Asia/Dhaka')->parse($d)->endOfDay()->utc()))
            ->latest('id')->paginate(25)->withQueryString();
        $counts = Order::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');
        $couriers = Courier::where('is_active', 1)->get();
        return view('admin.orders.index', compact('orders', 'counts', 'status', 'couriers'));
    }

    public function show(Order $order)
    {
        $order->load(['items.variant', 'histories.admin', 'shipments.courier', 'shipments.events', 'customer', 'zone', 'payments']);
        $couriers = Courier::where('is_active', 1)->orderByDesc('is_default')->get();
        $prev = $order->customer ? Order::where('customer_id', $order->customer_id)->where('id', '!=', $order->id)->latest('id')->limit(5)->get() : collect();
        return view('admin.orders.show', compact('order', 'couriers', 'prev'));
    }

    public function status(Request $request, Order $order, OrderStatusService $svc)
    {
        $data = $request->validate(['status' => 'required|in:'.implode(',', array_keys(Order::STATUSES)), 'note' => 'nullable|string|max:255']);
        try {
            $svc->change($order, $data['status'], $data['note'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('err', $e->getMessage());
        }
        $this->log('order.status', $order, "{$order->order_number} → {$data['status']}");
        return back()->with('ok', "Order {$order->order_number} is now ".$order->statusLabel().'.');
    }

    public function note(Request $request, Order $order)
    {
        $data = $request->validate(['admin_note' => 'nullable|string|max:2000', 'manual_discount' => 'nullable|numeric|min:0']);
        $order->admin_note = $data['admin_note'] ?? null;
        if (isset($data['manual_discount']) && $order->status === 'pending') {
            $diff = (float) $data['manual_discount'] - (float) $order->manual_discount;
            $order->manual_discount = $data['manual_discount'];
            $order->discount_total = max(0, $order->discount_total + $diff);
            $order->total = max(0, $order->subtotal - $order->discount_total + $order->delivery_charge);
            $order->due_amount = max(0, $order->total - $order->paid_amount);
        }
        $order->save();
        return back()->with('ok', 'Saved.');
    }

    public function courier(Request $request, Order $order, CourierManager $couriers)
    {
        $data = $request->validate(['courier_id' => 'required|exists:couriers,id', 'tracking_code' => 'nullable|string|max:60', 'note' => 'nullable|string|max:200',
            'recipient_city' => 'nullable', 'recipient_zone' => 'nullable', 'recipient_area' => 'nullable', 'delivery_area_id' => 'nullable', 'delivery_area' => 'nullable', 'weight_grams' => 'nullable|integer']);
        $courier = Courier::findOrFail($data['courier_id']);
        try {
            if ($order->status === 'pending') app(OrderStatusService::class)->change($order, 'confirmed', 'Confirmed while sending to courier');
            $s = $couriers->assign($order, $courier, array_filter($data));
        } catch (CourierException|\InvalidArgumentException $e) {
            return back()->with('err', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('err', $courier->name.' did not accept the parcel: '.$e->getMessage());
        }
        $this->log('order.courier', $order, "{$order->order_number} → {$courier->name}");
        return back()->with('ok', "Sent to {$courier->name}".($s->tracking_code ? " · tracking {$s->tracking_code}" : '').'.');
    }

    /** Bulk: change status or send many confirmed orders to one courier. */
    public function bulk(Request $request, OrderStatusService $svc, CourierManager $couriers)
    {
        $ids = array_map('intval', (array) $request->input('ids'));
        $action = (string) $request->input('action');
        if (! $ids) return back()->with('err', 'Select at least one order.');
        $ok = 0; $fail = [];
        foreach (Order::whereIn('id', $ids)->get() as $o) {
            try {
                if (str_starts_with($action, 'courier:')) {
                    $c = Courier::findOrFail((int) substr($action, 8));
                    if ($o->status === 'pending') $svc->change($o, 'confirmed', 'Bulk confirmed');
                    $couriers->assign($o, $c);
                } else {
                    $svc->change($o, $action);
                }
                $ok++;
            } catch (\Throwable $e) {
                $fail[] = $o->order_number.': '.$e->getMessage();
            }
        }
        return back()->with($fail ? 'err' : 'ok', "$ok orders updated.".($fail ? ' Problems: '.implode(' | ', array_slice($fail, 0, 3)) : ''));
    }

    public function sync(Shipment $shipment, CourierManager $couriers)
    {
        try { $couriers->sync($shipment); } catch (\Throwable $e) { return back()->with('err', $e->getMessage()); }
        return back()->with('ok', 'Courier status updated: '.($shipment->courier_status ?: $shipment->status));
    }

    public function invoice(Order $order)
    {
        $order->load('items', 'activeShipment.courier');
        return view('admin.orders.invoice', compact('order'));
    }

    public function create()
    {
        $products = Product::active()->with(['variants' => fn ($q) => $q->where('is_active', 1)])->orderBy('name_en')->get();
        return view('admin.orders.create', ['products' => $products, 'zones' => DeliveryZone::where('is_active', 1)->get()]);
    }

    /** Phone order taken by staff. */
    public function store(Request $request, CheckoutService $checkout)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'phone' => 'required|string', 'address' => 'required|string|max:500',
            'district' => 'nullable|string|max:60', 'delivery_zone_id' => 'required|integer', 'note' => 'nullable|string|max:500',
            'items' => 'required|array', 'coupon' => 'nullable|string',
        ]);
        if (! bd_phone($data['phone'])) return back()->withInput()->with('err', 'Invalid phone number.');
        $data['items'] = collect($data['items'])->filter(fn ($i) => ! empty($i['variant_id']) && ($i['qty'] ?? 0) > 0)->values()->all();
        $data['payment_method'] = 'cod';
        try {
            $order = $checkout->place($data, ['source' => 'admin', 'admin_id' => auth('admin')->id(), 'ip' => $request->ip(), 'verified' => true]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->with('err', collect($e->errors())->flatten()->first());
        }
        return redirect()->route('admin.orders.show', $order)->with('ok', "Order {$order->order_number} created.");
    }

    public function incomplete()
    {
        $rows = IncompleteOrder::where('status', 'open')->latest('updated_at')->paginate(30);
        return view('admin.orders.incomplete', compact('rows'));
    }

    private function log(string $action, $subject, string $desc): void
    {
        ActivityLog::create(['admin_id' => auth('admin')->id(), 'action' => $action, 'subject_type' => get_class($subject), 'subject_id' => $subject->id, 'description' => $desc, 'ip' => request()->ip()]);
    }
}
