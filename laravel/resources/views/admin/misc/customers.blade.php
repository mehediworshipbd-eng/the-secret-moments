@extends('layouts.admin', ['title' => 'Customers'])
@section('content')
<form class="card p-3 mb-4 flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Phone or name" class="inp"><button class="btn-primary">Search</button></form>
<div class="card overflow-x-auto"><table class="tbl min-w-[800px]"><thead><tr><th>Customer</th><th class="text-right">Orders</th><th class="text-right">Delivered</th><th class="text-right">Returned</th><th class="text-right">Spent</th><th>Last order</th><th></th></tr></thead><tbody>
@foreach($customers as $c)
<tr><td>{{ $c->name ?: '—' }} @if($c->is_blocked)<span class="badge bg-[#FCE8E8] text-[#9B1C1C]">Blocked</span>@endif<div class="text-[12px] text-mute">{{ $c->phone }}@if($c->phone_verified_at) · verified @endif</div></td>
<td class="text-right"><a href="{{ route('admin.orders.index', ['q' => $c->phone]) }}">{{ $c->orders_count }}</a></td><td class="text-right text-[#1E6B30]">{{ $c->delivered_count }}</td>
<td class="text-right {{ $c->returned_count ? 'text-[#9A4A10] font-semibold' : '' }}">{{ $c->returned_count }}</td><td class="text-right">{{ tk($c->total_spent) }}</td>
<td class="text-[12px] text-mute">{{ $c->last_order_at?->timezone('Asia/Dhaka')->format('j M Y') }}</td>
<td class="text-right">@if(auth('admin')->user()->hasPermission('customers.edit'))<form method="post" action="{{ route('admin.customers.block', $c) }}" data-confirm="{{ $c->is_blocked ? 'Unblock' : 'Block' }} {{ $c->phone }}?">@csrf<button class="{{ $c->is_blocked ? 'btn' : 'btn-danger' }} px-3">{{ $c->is_blocked ? 'Unblock' : 'Block' }}</button></form>@endif</td></tr>
@endforeach
</tbody></table></div>{{ $customers->links() }}
@endsection
