@extends('layouts.admin', ['title' => 'Profit & loss'])
@section('content')
@include('admin.reports._range')
@php($chg = fn($a, $b) => $b > 0 ? round(($a - $b) / $b * 100) : null)
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-5">
@foreach([['Net sales', $sum['net'], $prev['net'], ''], ['Product cost', $sum['cost'], $prev['cost'], ''], ['Gross profit', $sum['profit'], $prev['profit'], 'text-[#1F6B55]'], ['Margin', null, null, ''], ['Delivered orders', null, null, '']] as $i => [$l, $v, $p, $cls])
<div class="card p-4"><div class="text-[12px] text-mute">{{ $l }}</div>
@if($i === 3)<div class="text-[22px] font-semibold">{{ $sum['margin'] }}%</div><div class="text-[12px] text-mute">of net sales</div>
@elseif($i === 4)<div class="text-[22px] font-semibold">{{ $sum['orders'] }}</div><div class="text-[12px] text-mute">{{ $sum['returns'] }} returned</div>
@else<div class="text-[22px] font-semibold {{ $cls }}">{{ tk($v) }}</div>@php($c = $chg($v, $p))<div class="text-[12px] {{ $c === null ? 'text-mute' : ($c >= 0 ? 'text-[#1E6B30]' : 'text-[#9B1C1C]') }}">{{ $c === null ? 'no data before' : ($c >= 0 ? '▲ ' : '▼ ').abs($c).'% vs previous period' }}</div>@endif
</div>
@endforeach
</div>
<div class="grid lg:grid-cols-[1fr_360px] gap-5 items-start">
<div class="card p-5"><h2 class="font-semibold mb-3">Sales and profit by day</h2>@include('admin.partials.bars', ['days' => count($days) > 45 ? array_slice($days, -45) : $days])</div>
<div class="card p-5 text-[14px] grid gap-2"><h2 class="font-semibold mb-1">Statement</h2>
<div class="flex justify-between"><span>Gross sales (delivered)</span><span>{{ tk($sum['gross']) }}</span></div>
<div class="flex justify-between text-mute"><span>− Discounts &amp; coupons</span><span>{{ tk($sum['discounts']) }}</span></div>
<div class="flex justify-between font-semibold border-t border-line pt-2"><span>Net sales</span><span>{{ tk($sum['net']) }}</span></div>
<div class="flex justify-between text-mute"><span>− Product cost</span><span>{{ tk($sum['cost']) }}</span></div>
<div class="flex justify-between font-semibold text-[16px] border-t border-line pt-2 {{ $sum['profit'] >= 0 ? 'text-[#1F6B55]' : 'text-[#9B1C1C]' }}"><span>Gross {{ $sum['profit'] >= 0 ? 'profit' : 'loss' }}</span><span>{{ tk($sum['profit']) }}</span></div>
<div class="flex justify-between text-mute text-[12px] mt-2"><span>Delivery charges collected (goes to courier)</span><span>{{ tk($sum['delivery']) }}</span></div>
<p class="text-[12px] text-mute mt-2">Counted on delivered orders. Cost comes from each order's saved cost price, so later price changes don't change old profit. Ads, salary and courier fees can be added in phase 2.</p>
</div>
</div>
<div class="grid lg:grid-cols-2 gap-5 mt-5">
<div class="card overflow-x-auto"><div class="p-4 pb-2 flex justify-between"><h2 class="font-semibold">Daily table</h2><a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn px-3">Download CSV</a></div>
<table class="tbl"><thead><tr><th>Date</th><th class="text-right">Placed</th><th class="text-right">Delivered</th><th class="text-right">Net sales</th><th class="text-right">Cost</th><th class="text-right">Profit</th></tr></thead><tbody>
@foreach(array_reverse($days) as $d)<tr><td>{{ \Carbon\Carbon::parse($d['date'])->format('D, j M') }}</td><td class="text-right">{{ $d['placed'] }}</td><td class="text-right">{{ $d['delivered'] }}</td><td class="text-right">{{ tk($d['net']) }}</td><td class="text-right text-mute">{{ tk($d['cost']) }}</td><td class="text-right {{ $d['profit'] < 0 ? 'text-[#9B1C1C]' : 'text-[#1F6B55]' }}">{{ tk($d['profit']) }}</td></tr>@endforeach
</tbody></table></div>
<div class="card overflow-x-auto"><div class="p-4 pb-2"><h2 class="font-semibold">Profit by product</h2></div>
<table class="tbl"><thead><tr><th>Product</th><th class="text-right">Qty</th><th class="text-right">Sales</th><th class="text-right">Profit</th><th class="text-right">Margin</th></tr></thead><tbody>
@forelse($top as $t)<tr><td>{{ $t->product_name }}</td><td class="text-right">{{ $t->qty }}</td><td class="text-right">{{ tk($t->sales) }}</td><td class="text-right text-[#1F6B55]">{{ tk($t->profit) }}</td><td class="text-right">{{ $t->sales > 0 ? round($t->profit / $t->sales * 100) : 0 }}%</td></tr>@empty<tr><td colspan="5" class="text-mute text-center py-6">No delivered orders in this period.</td></tr>@endforelse
</tbody></table></div>
</div>
@endsection
