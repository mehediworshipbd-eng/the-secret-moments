@extends('layouts.admin', ['title' => 'Orders'])
@section('content')
<div class="flex flex-wrap gap-2 mb-4">
<a href="{{ route('admin.orders.index') }}" class="btn {{ !$status ? 'bg-ink text-goldl border-ink' : '' }}">All <span class="text-mute">{{ $counts->sum() }}</span></a>
@foreach(\App\Models\Order::STATUSES as $k => $label)<a href="{{ route('admin.orders.index', ['status' => $k]) }}" class="btn {{ $status === $k ? 'bg-ink text-goldl border-ink' : '' }}">{{ $label }} <span class="{{ $status === $k ? 'text-gold' : 'text-mute' }}">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
<a href="{{ route('admin.orders.create') }}" class="btn-gold ml-auto">+ Phone order</a>
</div>
<form class="card p-3 mb-4 flex flex-wrap gap-2 items-end">
@if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
<div class="flex-1 min-w-[200px]"><label class="lbl">Search</label><input name="q" value="{{ request('q') }}" placeholder="Order no., phone or name" class="inp"></div>
<div><label class="lbl">From</label><input type="date" name="from" value="{{ request('from') }}" class="inp"></div>
<div><label class="lbl">To</label><input type="date" name="to" value="{{ request('to') }}" class="inp"></div>
<button class="btn-primary">Filter</button>
</form>
<form method="post" action="{{ route('admin.orders.bulk') }}" class="card overflow-x-auto">
@csrf
<div class="flex flex-wrap items-center gap-2 p-3 border-b border-line">
<span class="text-[13px] text-mute">With selected:</span>
<select name="action" class="inp w-auto"><option value="confirmed">Mark confirmed</option><option value="processing">Mark packed</option><option value="delivered">Mark delivered</option><option value="cancelled">Cancel</option>
<optgroup label="Send to courier">@foreach($couriers as $c)<option value="courier:{{ $c->id }}">Send to {{ $c->name }}</option>@endforeach</optgroup></select>
<button class="btn-primary" data-confirm="Apply to the selected orders?">Apply</button>
</div>
<table class="tbl min-w-[900px]">
<thead><tr><th class="w-8"><input type="checkbox" data-check-all aria-label="Select all"></th><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Courier</th><th>Status</th><th></th></tr></thead>
<tbody>
@forelse($orders as $o)
<tr>
<td><input type="checkbox" name="ids[]" value="{{ $o->id }}" data-check aria-label="Select {{ $o->order_number }}"></td>
<td><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-goldd">{{ $o->order_number }}</a><div class="text-[11px] text-mute">{{ $o->created_at->timezone('Asia/Dhaka')->format('j M, g:i A') }}@if($o->source === 'admin') · phone order @endif</div></td>
<td>{{ $o->name }}<div class="text-[12px] text-mute">{{ $o->phone }} · {{ $o->district ?: '—' }}</div></td>
<td class="text-[13px]">{{ $o->items->sum('quantity') }} pcs<div class="text-[11px] text-mute truncate max-w-[180px]">{{ $o->items->pluck('product_name')->join(', ') }}</div></td>
<td class="font-semibold">{{ tk($o->total) }}</td>
<td class="text-[12px]">{{ strtoupper($o->payment_method) }}<div class="{{ $o->payment_status === 'paid' ? 'text-[#1E6B30]' : 'text-mute' }}">{{ ucfirst($o->payment_status) }}</div></td>
<td class="text-[12px]">@if($o->activeShipment){{ $o->activeShipment->courier->name }}<div class="text-mute">{{ $o->activeShipment->tracking_code }}</div>@else<span class="text-mute">—</span>@endif</td>
<td>@include('admin.partials.status', ['s' => $o->status])</td>
<td class="text-right"><a href="{{ route('admin.orders.show', $o) }}" class="btn px-3">Open</a></td>
</tr>
@empty
<tr><td colspan="9" class="text-center text-mute py-10">No orders found.</td></tr>
@endforelse
</tbody></table>
</form>
{{ $orders->links() }}
@endsection
