@extends('layouts.admin', ['title' => 'Dashboard'])
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-5">
@foreach([
  ['Today orders', $stats['today_orders'], tk($stats['today_amount']).' value', route('admin.orders.index')],
  ['Pending (call)', $stats['pending'], 'need confirmation', route('admin.orders.index', ['status' => 'pending'])],
  ['Ready to ship', $stats['to_ship'], 'assign courier', route('admin.orders.index', ['status' => 'confirmed'])],
  ['With courier', $stats['in_transit'], tk($stats['cod_due']).' COD to collect', route('admin.orders.index', ['status' => 'shipped'])],
  ['Sales this month', tk($month['net']), $month['orders'].' delivered orders', route('admin.reports.profit')],
  ['Profit this month', tk($month['profit']), $month['margin'].'% margin', route('admin.reports.profit')],
] as [$label, $val, $sub, $href])
<a href="{{ $href }}" class="card p-4 hover:border-gold"><div class="text-[12px] text-mute">{{ $label }}</div><div class="text-[22px] font-semibold mt-1 {{ $loop->last ? 'text-[#1F6B55]' : '' }}">{{ $val }}</div><div class="text-[12px] text-mute">{{ $sub }}</div></a>
@endforeach
</div>
<div class="grid lg:grid-cols-[1fr_340px] gap-5">
<div class="card p-5"><div class="flex justify-between items-center mb-3"><h2 class="font-semibold">Last 14 days</h2><a href="{{ route('admin.reports.profit') }}" class="text-[13px] text-goldd">Full profit &amp; loss →</a></div>
@include('admin.partials.bars', ['days' => $days])
</div>
<div class="card p-5"><h2 class="font-semibold mb-3">Orders by status</h2>
<div class="grid gap-2">@foreach(\App\Models\Order::STATUSES as $k => $label)<a href="{{ route('admin.orders.index', ['status' => $k]) }}" class="flex justify-between items-center text-[14px] text-txt">@include('admin.partials.status', ['s' => $k])<b>{{ $statusCounts[$k] ?? 0 }}</b></a>@endforeach</div>
</div>
</div>
<div class="grid lg:grid-cols-[1fr_1fr] gap-5 mt-5">
<div class="card"><div class="flex justify-between items-center p-4 pb-2"><h2 class="font-semibold">Latest orders</h2><a href="{{ route('admin.orders.index') }}" class="text-[13px] text-goldd">All orders →</a></div>
<table class="tbl"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead><tbody>
@foreach($recent as $o)<tr><td><a href="{{ route('admin.orders.show', $o) }}" class="font-medium text-goldd">{{ $o->order_number }}</a><div class="text-[11px] text-mute">{{ $o->created_at->timezone('Asia/Dhaka')->diffForHumans() }}</div></td><td>{{ $o->name }}<div class="text-[11px] text-mute">{{ $o->phone }}</div></td><td>{{ tk($o->total) }}</td><td>@include('admin.partials.status', ['s' => $o->status])</td></tr>@endforeach
</tbody></table></div>
<div class="grid gap-5 content-start">
<div class="card"><div class="flex justify-between items-center p-4 pb-2"><h2 class="font-semibold">Low stock</h2><a href="{{ route('admin.stock.index', ['filter' => 'low']) }}" class="text-[13px] text-goldd">Stock →</a></div>
<table class="tbl"><tbody>@forelse($low as $v)<tr><td>{{ $v->product->name_en }}@if($v->label_en) <span class="text-mute">· {{ $v->label_en }}</span>@endif<div class="text-[11px] text-mute">{{ $v->sku }}</div></td><td class="text-right"><span class="badge {{ $v->stock_qty <= 0 ? 'bg-[#FCE8E8] text-[#9B1C1C]' : 'bg-[#FFF4D6] text-[#8A6100]' }}">{{ $v->stock_qty }} left</span></td></tr>@empty<tr><td class="text-mute">All good, nothing is low.</td></tr>@endforelse</tbody></table></div>
<div class="card"><div class="p-4 pb-2"><h2 class="font-semibold">Top products (30 days)</h2></div>
<table class="tbl"><thead><tr><th>Product</th><th class="text-right">Sold</th><th class="text-right">Sales</th><th class="text-right">Profit</th></tr></thead><tbody>@foreach($top as $t)<tr><td>{{ $t->product_name }}</td><td class="text-right">{{ $t->qty }}</td><td class="text-right">{{ tk($t->sales) }}</td><td class="text-right text-[#1F6B55]">{{ tk($t->profit) }}</td></tr>@endforeach</tbody></table></div>
</div>
</div>
@endsection
