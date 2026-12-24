{{-- filter sidebar + products, used by the category and search pages. $keep = hidden fields to carry along, $reset = this page without filters --}}
@php($pk = $filter['picked'])
@php($q = request()->query())
@php($drop = function ($key, $value = null) use ($q, $reset) {
    $n = \Illuminate\Support\Arr::except($q, ['page']);
    if ($value === null) { foreach ((array) $key as $k) unset($n[$k]); } else { $n[$key] = array_values(array_diff((array) ($n[$key] ?? []), [$value])); }
    return strtok($reset, '?').(($s = http_build_query($n)) ? '?'.$s : '');
})
@php($pills = array_merge(
    ...array_map(fn ($k) => array_map(fn ($v) => [$v, $drop($k, $v)], $pk[$k]), ['size', 'color', 'brand']),
    ...[array_values(array_filter([
        $pk['min'] !== null || $pk['max'] !== null ? [($pk['min'] !== null ? tk($pk['min']) : tk(0)).($pk['max'] !== null ? ' to '.tk($pk['max']) : ' and up'), $drop(['min', 'max'])] : null,
        $pk['stock'] ? ['In stock', $drop('stock')] : null, $pk['sale'] ? ['On sale', $drop('sale')] : null]))]))
@php($sec = 'border-t border-line py-1')
@php($sum = 'flex items-center justify-between min-h-[48px] cursor-pointer text-[16px] font-medium list-none')
<section class="shell py-6 md:py-10 lg:grid lg:grid-cols-[264px_1fr] lg:gap-12 lg:items-start" data-shop>
<div class="shop-side" data-shop-side>
<div class="absolute inset-0 bg-black/50 lg:hidden" data-side-close></div>
<form method="get" action="{{ strtok($reset, '?') }}" class="shop-panel" aria-label="Filter products" data-filter>
@foreach($keep ?? [] as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
@if($sort !== $defaultSort)<input type="hidden" name="sort" value="{{ $sort }}">@endif
<div class="lg:hidden flex items-center justify-between -mr-2 pb-2"><span class="font-display text-[26px]">Filter</span><button type="button" class="w-11 h-11 grid place-items-center" aria-label="Close filter" data-side-close><x-icon name="x"/></button></div>

<nav aria-label="Categories" class="pb-4">
<h2 class="text-[16px] font-medium min-h-[40px]">Categories</h2>
<ul class="text-[15px]">
@foreach($tree as $m)
<li><a href="{{ route('category', $m['slug']) }}" class="side-link {{ $m['open'] ? 'text-txt font-medium' : '' }}" @if($m['current']) aria-current="page" @endif><span>{{ $m['name'] }}</span><span class="side-n">{{ $m['count'] }}</span></a>
@if($m['children'])
<ul class="pl-3 mb-2 ml-1 border-l border-line">
@foreach($m['children'] as $g)
<li>
@if($g['children'])
<details @if($g['open']) open @endif><summary class="side-link cursor-pointer list-none {{ $g['open'] ? 'text-txt' : '' }}"><span>{{ $g['name'] }}</span><span class="side-sign" aria-hidden="true"></span></summary>
<ul class="pl-3 mb-1">
<li><a href="{{ route('category', $g['slug']) }}" class="side-link" @if($g['current']) aria-current="page" @endif><span>All {{ $g['name'] }}</span><span class="side-n">{{ $g['count'] }}</span></a></li>
@foreach($g['children'] as $s)<li><a href="{{ route('category', $s['slug']) }}" class="side-link" @if($s['current']) aria-current="page" @endif><span>{{ $s['name'] }}</span><span class="side-n">{{ $s['count'] }}</span></a></li>@endforeach
</ul></details>
@else
<a href="{{ route('category', $g['slug']) }}" class="side-link" @if($g['current']) aria-current="page" @endif><span>{{ $g['name'] }}</span><span class="side-n">{{ $g['count'] }}</span></a>
@endif
</li>
@endforeach
</ul>
@endif
</li>
@endforeach
</ul></nav>

@if($filter['price']['max'] > $filter['price']['min'])
<details class="{{ $sec }}" open><summary class="{{ $sum }}">Price<span class="side-sign" aria-hidden="true"></span></summary>
<div class="flex items-center gap-2 pb-4">
<input type="number" name="min" min="0" inputmode="numeric" value="{{ $pk['min'] !== null ? $pk['min'] + 0 : '' }}" placeholder="{{ tk($filter['price']['min']) }}" aria-label="Lowest price" class="field !min-h-[44px] !px-3 min-w-0">
<span class="text-mute">to</span>
<input type="number" name="max" min="0" inputmode="numeric" value="{{ $pk['max'] !== null ? $pk['max'] + 0 : '' }}" placeholder="{{ tk($filter['price']['max']) }}" aria-label="Highest price" class="field !min-h-[44px] !px-3 min-w-0">
</div></details>
@endif

@if(count($filter['groups']['color']) > 1 || $pk['color'])
<details class="{{ $sec }}" open><summary class="{{ $sum }}">Colour<span class="side-sign" aria-hidden="true"></span></summary>
<div class="grid grid-cols-2 gap-x-3 pb-3">
@foreach($filter['groups']['color'] as $o)<label class="tick {{ $o['count'] || $o['on'] ? '' : 'is-none' }}"><input type="checkbox" name="color[]" value="{{ $o['value'] }}" class="sr-only" @checked($o['on']) @disabled(!$o['count'] && !$o['on'])><span class="swatch" style="background:{{ config('shop_filters.colors')[$o['value']]['hex'] }}"></span><span>{{ $o['value'] }}</span><span class="side-n">{{ $o['count'] }}</span></label>@endforeach
</div></details>
@endif

@if(count($filter['groups']['size']) > 1 || $pk['size'])
<details class="{{ $sec }}" open><summary class="{{ $sum }}">Size<span class="side-sign" aria-hidden="true"></span></summary>
<div class="grid grid-cols-4 gap-2 p-1 -m-1 mb-3 max-h-[256px] overflow-y-auto side-scroll">
@foreach($filter['groups']['size'] as $o)<label class="size-box {{ $o['count'] || $o['on'] ? '' : 'is-none' }} {{ strlen($o['value']) > 4 ? 'col-span-2' : '' }}"><input type="checkbox" name="size[]" value="{{ $o['value'] }}" class="sr-only" @checked($o['on']) @disabled(!$o['count'] && !$o['on'])>{{ $o['value'] === 'FREE SIZE' ? 'Free size' : $o['value'] }}</label>@endforeach
</div></details>
@endif

@if(count($filter['groups']['brand']) > 1 || $pk['brand'])
<details class="{{ $sec }}" open><summary class="{{ $sum }}">Brand<span class="side-sign" aria-hidden="true"></span></summary>
<div class="pb-3 max-h-[256px] overflow-y-auto side-scroll">
@foreach($filter['groups']['brand'] as $o)<label class="tick {{ $o['count'] || $o['on'] ? '' : 'is-none' }}"><input type="checkbox" name="brand[]" value="{{ $o['value'] }}" class="tick-box" @checked($o['on']) @disabled(!$o['count'] && !$o['on'])><span>{{ $o['value'] }}</span><span class="side-n">{{ $o['count'] }}</span></label>@endforeach
</div></details>
@endif

<div class="{{ $sec }} pt-3">
<label class="tick"><input type="checkbox" name="stock" value="1" class="tick-box" @checked($pk['stock'])><span>In stock only</span><span class="side-n">{{ $filter['stock'] }}</span></label>
<label class="tick"><input type="checkbox" name="sale" value="1" class="tick-box" @checked($pk['sale'])><span>On sale</span><span class="side-n">{{ $filter['sale'] }}</span></label>
</div>
<div class="shop-apply" data-apply><button type="submit" class="btn-ink w-full">Show products</button></div>
</form></div>

<div data-shop-main aria-live="polite">
<div class="flex justify-between items-center gap-3 mb-5">
<button type="button" class="btn-line !min-h-[46px] !px-5 lg:hidden" data-side-open><x-icon name="filter" size="18"/>Filter{{ count($pills) ? ' ('.count($pills).')' : '' }}</button>
<span class="text-[15px] text-mute whitespace-nowrap max-lg:order-3 max-lg:hidden" data-total="{{ $products->total() }}">{{ $products->total() }} {{ $products->total() === 1 ? 'product' : 'products' }}</span>
<form method="get" action="{{ strtok($reset, '?') }}" data-sort>
@foreach(\Illuminate\Support\Arr::except($q, ['sort', 'page']) as $k => $v)@foreach((array) $v as $x)@if(is_scalar($x))<input type="hidden" name="{{ is_array($v) ? $k.'[]' : $k }}" value="{{ $x }}">@endif @endforeach @endforeach
<label for="sort" class="sr-only">Sort</label><select id="sort" name="sort" class="bg-white border border-[#CFC8BD] rounded px-3 min-h-[46px] text-[15px] text-txt">
@foreach(\App\Services\ProductFilter::SORTS as $k => $v)<option value="{{ $k }}" @selected($sort === $k)>{{ $v }}</option>@endforeach
</select><noscript><button class="btn-ink ml-2">Sort</button></noscript></form></div>
@if($pills)
<div class="flex flex-wrap items-center gap-2 mb-6">
@foreach($pills as [$t, $u])<a href="{{ $u }}" class="inline-flex items-center gap-2 min-h-[38px] pl-3.5 pr-2.5 rounded bg-sand text-[15px] text-txt hover:bg-line" aria-label="Remove filter {{ $t }}" data-soft>{{ $t }}<x-icon name="x" size="15"/></a>@endforeach
<a href="{{ $drop(\App\Services\ProductFilter::KEYS) }}" class="text-[15px] underline underline-offset-4 px-2 text-txt" data-soft>Clear all</a>
</div>
@endif
@if($filtered && !$products->total())
<div class="text-center py-14 px-5 rounded bg-sand"><p class="font-display text-[26px]">No products match these filters</p><p class="text-mute mt-1 mb-5">Remove a filter, or clear them all to see everything here.</p><a href="{{ $drop(\App\Services\ProductFilter::KEYS) }}" class="btn-ink" data-soft>Clear all filters</a></div>
@else
@include('store.partials.grid', ['products' => $products, 'lazyFrom' => 3, 'cols' => 'md:grid-cols-3'])
@endif
<div class="mt-12">{{ $products->links('store.partials.pagination') }}</div>
</div>
</section>
