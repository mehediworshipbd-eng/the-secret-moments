@extends('layouts.admin', ['title' => 'Order '.$order->order_number])
@section('content')
<div class="flex flex-wrap items-center gap-3 mb-4">
<a href="{{ route('admin.orders.index') }}" class="btn">← Orders</a>
@include('admin.partials.status', ['s' => $order->status])
<span class="text-mute text-[13px]">Placed {{ $order->created_at->timezone('Asia/Dhaka')->format('j M Y, g:i A') }} · {{ $order->source === 'admin' ? 'Phone order' : 'Website' }}@if($order->is_phone_verified) · <span class="text-[#1E6B30]">Phone verified ✓</span>@endif</span>
<a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn ml-auto">Print invoice / label</a>
</div>
<div class="grid lg:grid-cols-[1fr_380px] gap-5 items-start">
<div class="grid gap-5">
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Product</th><th>SKU</th><th class="text-right">Price</th><th class="text-right">Qty</th><th class="text-right">Total</th>@if(auth('admin')->user()->hasPermission('products.view_cost'))<th class="text-right">Cost</th>@endif</tr></thead><tbody>
@foreach($order->items as $i)
<tr><td class="flex items-center gap-3">@if($i->image)<img src="{{ asset(str_contains($i->image, '.') ? $i->image : $i->image.'-sm.webp') }}" class="w-10 h-10 rounded object-cover" alt="">@endif<div>{{ $i->product_name }}@if($i->variant_label)<div class="text-[12px] text-mute">{{ $i->variant_label }}</div>@endif</div></td><td class="text-[12px] text-mute">{{ $i->sku }}</td><td class="text-right">{{ tk($i->unit_price) }}</td><td class="text-right">{{ $i->quantity }}</td><td class="text-right">{{ tk($i->line_total) }}</td>@if(auth('admin')->user()->hasPermission('products.view_cost'))<td class="text-right text-mute">{{ tk($i->unit_cost * $i->quantity) }}</td>@endif</tr>
@endforeach
</tbody></table>
<div class="p-4 grid gap-1 text-[14px] max-w-xs ml-auto">
<div class="flex justify-between"><span>Subtotal</span><span>{{ tk($order->subtotal) }}</span></div>
@if($order->discount_total > 0)<div class="flex justify-between text-[#1E6B30]"><span>Discount @if($order->coupon_code)({{ $order->coupon_code }})@endif</span><span>−{{ tk($order->discount_total) }}</span></div>@endif
<div class="flex justify-between"><span>Delivery ({{ $order->zone?->name_en }})</span><span>{{ tk($order->delivery_charge) }}</span></div>
<div class="flex justify-between font-semibold text-[16px] border-t border-line pt-1"><span>Total</span><span>{{ tk($order->total) }}</span></div>
<div class="flex justify-between text-mute"><span>Paid</span><span>{{ tk($order->paid_amount) }}</span></div>
<div class="flex justify-between font-semibold"><span>COD to collect</span><span>{{ tk($order->due_amount) }}</span></div>
@if(auth('admin')->user()->hasPermission('reports.profit'))<div class="flex justify-between text-[#1F6B55] mt-1"><span>Profit (product cost only)</span><span>{{ tk($order->profit()) }}</span></div>@endif
</div></div>

<div class="card p-5">
<h2 class="font-semibold mb-3">Courier</h2>
@forelse($order->shipments as $s)
<div class="flex flex-wrap items-center gap-3 p-3 rounded-lg border {{ $s->is_active ? 'border-gold bg-[#FFFCF5]' : 'border-line opacity-60' }} mb-2">
<div class="font-semibold">{{ $s->courier->name }}</div>
<div class="text-[13px]">Consignment <b>{{ $s->consignment_id }}</b>@if($s->tracking_code) · Tracking <b>{{ $s->tracking_code }}</b>@endif</div>
<span class="badge bg-sand text-mute">{{ $s->courier_status ?: $s->status }}</span>
<span class="text-[12px] text-mute">COD {{ tk($s->cod_amount) }}</span>
@if($s->is_active && $s->courier->code !== 'manual')<form method="post" action="{{ route('admin.shipments.sync', $s) }}" class="ml-auto">@csrf<button class="btn px-3">Refresh status</button></form>@endif
</div>
@empty
<p class="text-mute text-[14px] mb-3">Not sent to a courier yet.</p>
@endforelse
@if(in_array($order->status, ['pending', 'confirmed', 'processing']) && auth('admin')->user()->hasPermission('courier.assign'))
<form method="post" action="{{ route('admin.orders.courier', $order) }}" class="grid sm:grid-cols-2 gap-3 mt-3 p-4 rounded-lg bg-[#FBF8F3]">
@csrf
<div><label class="lbl">Courier</label><select name="courier_id" class="inp" data-courier-select>@foreach($couriers as $c)<option value="{{ $c->id }}" data-code="{{ $c->code }}">{{ $c->name }}{{ $c->code !== 'manual' && !$c->credentials ? ' (API keys not set)' : '' }}</option>@endforeach</select></div>
<div data-courier-opt="manual"><label class="lbl">Tracking code (optional)</label><input name="tracking_code" class="inp"></div>
<div data-courier-opt="pathao"><label class="lbl">Pathao city ID / zone ID</label><div class="flex gap-2"><input name="recipient_city" placeholder="City" class="inp"><input name="recipient_zone" placeholder="Zone" class="inp"></div></div>
<div data-courier-opt="redx"><label class="lbl">RedX area ID / name</label><div class="flex gap-2"><input name="delivery_area_id" placeholder="Area ID" class="inp"><input name="delivery_area" placeholder="Area" class="inp"></div></div>
<div data-courier-opt="steadfast pathao redx manual" class="sm:col-span-2"><label class="lbl">Parcel note (printed for courier)</label><input name="note" value="{{ setting('discreet_item_name', 'Personal care items') }} · handle with care" class="inp"></div>
<div class="sm:col-span-2 flex items-center gap-3"><button class="btn-gold">Send to courier</button><span class="text-[12px] text-mute">{{ $order->status === 'pending' ? 'The order will be confirmed first (stock goes out).' : 'Order moves to Shipped.' }}</span></div>
</form>
@endif
</div>

<div class="card p-5"><h2 class="font-semibold mb-3">History</h2>
<ol class="grid gap-2 text-[13px]">
@foreach($order->histories as $h)<li class="flex gap-3"><span class="text-mute w-36 shrink-0">{{ $h->created_at->timezone('Asia/Dhaka')->format('j M, g:i A') }}</span><span>@include('admin.partials.status', ['s' => $h->to_status]) {{ $h->note }} <span class="text-mute">· {{ $h->admin?->name ?? ucfirst($h->changed_by_type) }}</span></span></li>@endforeach
@foreach($order->shipments as $s)@foreach($s->events as $e)<li class="flex gap-3"><span class="text-mute w-36 shrink-0">{{ $e->created_at->timezone('Asia/Dhaka')->format('j M, g:i A') }}</span><span>🚚 {{ $s->courier->name }}: {{ $e->message ?: $e->status }} <span class="text-mute">· {{ $e->source }}</span></span></li>@endforeach @endforeach
</ol></div>
</div>

<div class="grid gap-5">
<div class="card p-5">
<h2 class="font-semibold mb-2">Customer</h2>
<div class="text-[15px] font-medium">{{ $order->name }}</div>
<div class="flex gap-2 mt-1"><a href="tel:+88{{ $order->phone }}" class="btn px-3">📞 {{ $order->phone }}</a><a href="https://wa.me/88{{ $order->phone }}" target="_blank" class="btn px-3">WhatsApp</a></div>
@if($order->alt_phone)<div class="text-[13px] mt-1">Alt: {{ $order->alt_phone }}</div>@endif
<div class="text-[14px] mt-3">{{ $order->address }}<br><span class="text-mute">{{ collect([$order->area, $order->district])->filter()->join(', ') }}</span></div>
@if($order->customer_note)<div class="mt-3 p-2 rounded bg-[#FFF8E6] text-[13px]">Note: {{ $order->customer_note }}</div>@endif
@if($order->customer)
<div class="mt-3 pt-3 border-t border-line text-[13px] grid grid-cols-3 gap-2 text-center">
<div><b class="block text-[16px]">{{ $order->customer->orders_count }}</b>orders</div><div><b class="block text-[16px] text-[#1E6B30]">{{ $order->customer->delivered_count }}</b>delivered</div><div><b class="block text-[16px] text-[#9A4A10]">{{ $order->customer->returned_count }}</b>returned</div>
</div>
@if($order->customer->is_blocked)<div class="mt-2 badge bg-[#FCE8E8] text-[#9B1C1C]">Blocked customer</div>@endif
@endif
</div>

<div class="card p-5">
<h2 class="font-semibold mb-3">Change status</h2>
@php($next = \App\Models\Order::FLOW[$order->status] ?? [])
@if($next)
<form method="post" action="{{ route('admin.orders.status', $order) }}" class="grid gap-2">@csrf
<div class="flex flex-wrap gap-2">@foreach($next as $n)<label class="cursor-pointer"><input type="radio" name="status" value="{{ $n }}" class="peer sr-only" @checked($loop->first)><span class="btn peer-checked:bg-ink peer-checked:text-goldl peer-checked:border-ink">{{ \App\Models\Order::STATUSES[$n] }}</span></label>@endforeach</div>
<input name="note" placeholder="Note (optional, e.g. reason)" class="inp">
<button class="btn-primary">Update status</button>
<p class="text-[12px] text-mute">Confirm = stock goes out. Cancel/return = stock comes back automatically.</p>
</form>
@else<p class="text-mute text-[14px]">This order is closed ({{ $order->statusLabel() }}).</p>@endif
</div>

<div class="card p-5">
<h2 class="font-semibold mb-3">Staff note</h2>
<form method="post" action="{{ route('admin.orders.note', $order) }}" class="grid gap-2">@csrf
<textarea name="admin_note" rows="3" class="inp py-2" placeholder="Only staff can see this">{{ $order->admin_note }}</textarea>
@if($order->status === 'pending')<div><label class="lbl">Extra discount on call (৳)</label><input name="manual_discount" type="number" min="0" step="1" value="{{ (float) $order->manual_discount }}" class="inp"></div>@endif
<button class="btn">Save</button></form>
</div>

@if($prev->count())
<div class="card p-5"><h2 class="font-semibold mb-2">Previous orders</h2>
@foreach($prev as $p)<a href="{{ route('admin.orders.show', $p) }}" class="flex justify-between text-[13px] py-1 text-txt"><span>{{ $p->order_number }}</span>@include('admin.partials.status', ['s' => $p->status])</a>@endforeach</div>
@endif
</div>
</div>
@endsection
