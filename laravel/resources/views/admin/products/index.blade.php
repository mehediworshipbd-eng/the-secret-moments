@extends('layouts.admin', ['title' => 'Products'])
@section('content')
<form class="card p-3 mb-4 flex flex-wrap gap-2 items-end">
<div class="flex-1 min-w-[200px]"><label class="lbl">Search</label><input name="q" value="{{ request('q') }}" placeholder="Name or SKU" class="inp"></div>
<div><label class="lbl">Category</label><select name="category" class="inp"><option value="">All</option>@foreach($mains as $m)<option value="{{ $m->id }}" @selected(request('category') == $m->id)>{{ $m->name_en }}</option>@endforeach</select></div>
<div><label class="lbl">Status</label><select name="status" class="inp"><option value="">All</option>@foreach(['active', 'draft', 'hidden'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
<div><label class="lbl">Stock</label><select name="stock" class="inp"><option value="">All</option><option value="out" @selected(request('stock') === 'out')>Out of stock</option></select></div>
<button class="btn-primary">Filter</button>
@if(auth('admin')->user()->hasPermission('products.edit'))<a href="{{ route('admin.products.import.index') }}" class="btn ml-auto">Bulk import</a><a href="{{ route('admin.products.create') }}" class="btn-gold">+ Add product</a>@endif
</form>
@php($cost = auth('admin')->user()->hasPermission('products.view_cost'))
<div class="card overflow-x-auto"><table class="tbl min-w-[860px]"><thead><tr><th>Product</th><th>Category</th><th class="text-right">Price</th>@if($cost)<th class="text-right">Cost</th><th class="text-right">Margin</th>@endif<th class="text-right">Stock</th><th class="text-right">Sold</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($products as $p)
@php($v = $p->variants->first())
<tr>
<td><div class="flex items-center gap-3"><img src="{{ $p->img('sm') }}" alt="" class="w-11 h-11 rounded-lg object-cover bg-sand"><div><a href="{{ route('admin.products.edit', $p) }}" class="font-medium text-txt">{{ $p->name_en }}</a><div class="text-[11px] text-mute">{{ $v?->sku }}@if($p->variants->count() > 1) · {{ $p->variants->count() }} variants @endif</div></div></div></td>
<td class="text-[13px]">{{ $p->category?->name_en }}</td>
<td class="text-right">{{ tk($p->min_price) }}@if($p->max_price > $p->min_price)–{{ tk($p->max_price) }}@endif</td>
@if($cost)<td class="text-right text-mute">{{ tk($v?->cost_price) }}</td><td class="text-right text-[#1F6B55]">{{ $v && $v->price > 0 ? round(($v->price - $v->cost_price) / $v->price * 100) : 0 }}%</td>@endif
<td class="text-right"><span class="badge {{ $p->total_stock <= 0 ? 'bg-[#FCE8E8] text-[#9B1C1C]' : ($p->total_stock <= 5 ? 'bg-[#FFF4D6] text-[#8A6100]' : 'bg-[#E4F4E7] text-[#1E6B30]') }}">{{ $p->total_stock }}</span></td>
<td class="text-right">{{ $p->sold_count }}</td>
<td><span class="badge {{ $p->status === 'active' ? 'bg-[#E4F4E7] text-[#1E6B30]' : 'bg-sand text-mute' }}">{{ $p->status }}</span></td>
<td class="text-right whitespace-nowrap"><a href="{{ route('product', $p->slug) }}" target="_blank" class="btn px-2" title="View on site">↗</a> <a href="{{ route('admin.products.edit', $p) }}" class="btn px-3">Edit</a></td>
</tr>
@empty<tr><td colspan="9" class="text-center text-mute py-10">No products.</td></tr>@endforelse
</tbody></table></div>
{{ $products->links() }}
@endsection
