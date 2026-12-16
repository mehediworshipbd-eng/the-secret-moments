@extends('layouts.admin', ['title' => 'Stock'])
@section('content')
@php($cost = auth('admin')->user()->hasPermission('products.view_cost'))
<div class="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-5">
<div class="card p-4"><div class="text-[12px] text-mute">Items (SKUs)</div><div class="text-[22px] font-semibold">{{ $summary['skus'] }}</div></div>
<div class="card p-4"><div class="text-[12px] text-mute">Units in stock</div><div class="text-[22px] font-semibold">{{ number_format($summary['units']) }}</div></div>
@if($cost)<div class="card p-4"><div class="text-[12px] text-mute">Stock value (cost)</div><div class="text-[22px] font-semibold">{{ tk($summary['value_cost']) }}</div></div>@endif
<div class="card p-4"><div class="text-[12px] text-mute">Stock value (sale price)</div><div class="text-[22px] font-semibold">{{ tk($summary['value_sale']) }}</div></div>
<a href="{{ route('admin.stock.index', ['filter' => 'low']) }}" class="card p-4 hover:border-gold"><div class="text-[12px] text-mute">Low stock</div><div class="text-[22px] font-semibold text-[#8A6100]">{{ $summary['low'] }}</div></a>
<a href="{{ route('admin.stock.index', ['filter' => 'out']) }}" class="card p-4 hover:border-gold"><div class="text-[12px] text-mute">Out of stock</div><div class="text-[22px] font-semibold text-[#9B1C1C]">{{ $summary['out'] }}</div></a>
</div>
<form class="card p-3 mb-4 flex flex-wrap gap-2 items-end">
<div class="flex-1 min-w-[200px]"><label class="lbl">Search</label><input name="q" value="{{ request('q') }}" placeholder="Product or SKU" class="inp"></div>
<div><label class="lbl">Show</label><select name="filter" class="inp"><option value="">All</option><option value="low" @selected($filter === 'low')>Low stock</option><option value="out" @selected($filter === 'out')>Out of stock</option></select></div>
<button class="btn-primary">Filter</button><a href="{{ route('admin.stock.history') }}" class="btn ml-auto">Stock history (ledger)</a>
</form>
<div class="card overflow-x-auto"><table class="tbl min-w-[900px]"><thead><tr><th>Product</th><th>SKU</th><th class="text-right">In stock</th><th class="text-right">Reserved</th>@if($cost)<th class="text-right">Cost</th>@endif<th class="text-right">Price</th>@if(auth('admin')->user()->hasPermission('stock.edit'))<th>Stock in / adjust</th>@endif</tr></thead><tbody>
@foreach($variants as $v)
<tr>
<td><div class="flex items-center gap-2"><img src="{{ $v->product->img('sm') }}" class="w-9 h-9 rounded object-cover" alt="">{{ $v->product->name_en }}@if($v->label_en) <span class="text-mute">· {{ $v->label_en }}</span>@endif</div></td>
<td class="text-[12px] text-mute"><a href="{{ route('admin.stock.history', ['variant' => $v->id]) }}" class="text-mute underline">{{ $v->sku }}</a></td>
<td class="text-right"><span class="badge {{ $v->stock_qty <= 0 ? 'bg-[#FCE8E8] text-[#9B1C1C]' : ($v->isLow() ? 'bg-[#FFF4D6] text-[#8A6100]' : 'bg-[#E4F4E7] text-[#1E6B30]') }}">{{ $v->stock_qty }}</span></td>
<td class="text-right text-mute">{{ $v->reserved_qty }}</td>
@if($cost)<td class="text-right">{{ tk($v->cost_price) }}</td>@endif
<td class="text-right">{{ tk($v->price) }}</td>
@if(auth('admin')->user()->hasPermission('stock.edit'))
<td><form method="post" action="{{ route('admin.stock.adjust') }}" class="flex gap-1">@csrf<input type="hidden" name="variant_id" value="{{ $v->id }}">
<select name="type" class="inp w-auto min-h-[32px] text-[12px]"><option value="purchase">Stock in (+)</option><option value="adjustment">Adjust (±)</option><option value="damage">Damaged (−)</option><option value="return">Return (+)</option></select>
<input name="quantity" type="number" required placeholder="Qty" class="inp w-16 min-h-[32px]">@if($cost)<input name="unit_cost" type="number" step="0.01" placeholder="Cost" class="inp w-20 min-h-[32px]">@endif
<button class="btn px-3 min-h-[32px]">Save</button></form></td>
@endif
</tr>
@endforeach
</tbody></table></div>
{{ $variants->links() }}
@endsection
