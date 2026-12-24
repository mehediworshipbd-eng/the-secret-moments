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
@php($sizes = collect($filter['groups']['size'])->map(fn ($o) => $o + (preg_match('/^(\d\d)([A-Z]{1,3})$/', $o['value'], $m) ? ['band' => $m[1], 'cup' => $m[2]] : ['band' => null, 'cup' => null])))
@php($plain = $sizes->whereNull('band'))
@php($chart = $sizes->whereNotNull('band'))
@php($cups = $chart->pluck('cup')->unique()->sort()->values())
@php($ps = $filter['price'])
<section class="shell py-6 md:py-10 lg:grid lg:grid-cols-[296px_1fr] lg:gap-10 xl:gap-12 lg:items-start" data-shop>
<div class="shop-side" data-shop-side>
<div class="absolute inset-0 bg-black/60 lg:hidden" data-side-close></div>
<form method="get" action="{{ strtok($reset, '?') }}" class="shop-panel" aria-label="Filter products" data-filter>
@foreach($keep ?? [] as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
@if($sort !== $defaultSort)<input type="hidden" name="sort" value="{{ $sort }}">@endif
<div class="shop-head"><h2 class="font-display text-[24px] leading-none text-goldl">Filter</h2>
@if($pills)<a href="{{ $drop(\App\Services\ProductFilter::KEYS) }}" class="ml-auto text-[15px] text-white underline underline-offset-4 decoration-white/40 hover:text-goldl" data-soft>Clear all ({{ count($pills) }})</a>@endif
<button type="button" class="lg:hidden w-11 h-11 -mr-3 grid place-items-center text-white {{ $pills ? '' : 'ml-auto' }}" aria-label="Close filter" data-side-close><x-icon name="x"/></button></div>

<div class="shop-body">
<nav aria-label="Categories" class="py-3">
@foreach($tree as $m)
<div class="{{ $m['open'] ? 'pb-2' : '' }}">
<a href="{{ route('category', $m['slug']) }}" class="cat-row {{ $m['open'] ? 'is-open' : '' }}" @if($m['current']) aria-current="page" @endif><img src="{{ asset($m['thumb']) }}" alt="" width="44" height="44" loading="lazy"><span>{{ $m['name'] }}</span><span class="side-n">{{ $m['count'] }}</span></a>
@if($m['children'])
<ul class="cat-sub">
@foreach($m['children'] as $g)
<li>
@if($g['children'])
<details @if($g['open']) open @endif><summary class="side-link cursor-pointer list-none {{ $g['open'] ? '!text-txt' : '' }}"><span>{{ $g['name'] }}</span><span class="side-n">{{ $g['count'] }}</span><x-icon name="down" size="16" class="side-sign"/></summary>
<ul class="pl-4 pb-1">
<li><a href="{{ route('category', $g['slug']) }}" class="side-link" @if($g['current']) aria-current="page" @endif><span>All {{ $g['name'] }}</span></a></li>
@foreach($g['children'] as $s)<li><a href="{{ route('category', $s['slug']) }}" class="side-link" @if($s['current']) aria-current="page" @endif><span>{{ $s['name'] }}</span><span class="side-n">{{ $s['count'] }}</span></a></li>@endforeach
</ul></details>
@else
<a href="{{ route('category', $g['slug']) }}" class="side-link" @if($g['current']) aria-current="page" @endif><span>{{ $g['name'] }}</span><span class="side-n">{{ $g['count'] }}</span></a>
@endif
</li>
@endforeach
</ul>
@endif
</div>
@endforeach
</nav>

@if($ps['max'] > $ps['min'])
<details class="side-sec" open><summary><span>Price</span><x-icon name="down" size="18" class="side-sign"/></summary>
@if(count($ps['steps']) > 4)
@php($top = max(1, max($ps['bars'])))
@php($n = count($ps['steps']) - 1)
@php($lo = $pk['min'] === null ? 0 : (collect($ps['steps'])->filter(fn ($v) => $v <= $pk['min'])->keys()->last() ?? 0))
@php($hi = $pk['max'] === null ? $n : (collect($ps['steps'])->filter(fn ($v) => $v >= $pk['max'])->keys()->first() ?? $n))
<div class="price" data-price-range='@json($ps['steps'])'>
<div class="price-bars" aria-hidden="true">@foreach($ps['bars'] as $i => $c)<i style="height:{{ $c ? max(8, round(sqrt($c / $top) * 100)) : 0 }}%" class="{{ $i >= $lo && $i < $hi ? 'on' : '' }}"></i>@endforeach</div>
<div class="price-track" aria-hidden="true"><span style="left:{{ round($lo / $n * 100, 2) }}%;right:{{ round(100 - $hi / $n * 100, 2) }}%"></span></div>
<input type="range" id="pr-lo" min="0" max="{{ $n }}" value="{{ $lo }}" aria-label="Lowest price" aria-valuetext="{{ tk($ps['steps'][$lo]) }}">
<input type="range" id="pr-hi" min="0" max="{{ $n }}" value="{{ $hi }}" aria-label="Highest price" aria-valuetext="{{ tk($ps['steps'][$hi]) }}">
</div>
@endif
<div class="grid grid-cols-2 gap-3 pb-5">
@foreach([['min', 'From'], ['max', 'To']] as [$k, $t])<label class="price-box"><span>{{ $t }}</span><span class="flex items-center">৳<input type="number" name="{{ $k }}" id="p-{{ $k }}" min="0" inputmode="numeric" value="{{ $pk[$k] !== null ? $pk[$k] + 0 : '' }}" placeholder="{{ number_format($ps[$k]) }}"></span></label>@endforeach
</div></details>
@endif

@if(count($filter['groups']['color']) > 1 || $pk['color'])
<details class="side-sec" open><summary><span>Colour</span>@if($pk['color'])<span class="side-picked">{{ implode(', ', $pk['color']) }}</span>@endif<x-icon name="down" size="18" class="side-sign"/></summary>
<div class="grid grid-cols-4 gap-y-3 pb-5">
@foreach($filter['groups']['color'] as $o)
@php($hex = config('shop_filters.colors')[$o['value']]['hex'])
@php([$r, $g, $b] = sscanf($hex, '#%2x%2x%2x'))
<label class="color {{ $o['count'] || $o['on'] ? '' : 'is-none' }}" title="{{ $o['value'] }}: {{ $o['count'] }}"><input type="checkbox" name="color[]" value="{{ $o['value'] }}" class="sr-only" @checked($o['on']) @disabled(!$o['count'] && !$o['on'])><span class="swatch" style="background:{{ $hex }};color:{{ $r * .3 + $g * .59 + $b * .11 > 150 ? '#000' : '#fff' }}"><x-icon name="check" size="18" sw="2"/></span><span>{{ $o['value'] }}</span></label>
@endforeach
</div></details>
@endif

@if($sizes->count() > 1 || $pk['size'])
<details class="side-sec" open><summary><span>Size</span>@if($pk['size'])<span class="side-picked">{{ implode(', ', array_map(fn ($x) => $x === 'FREE SIZE' ? 'Free size' : $x, $pk['size'])) }}</span>@endif<x-icon name="down" size="18" class="side-sign"/></summary>
<div class="pb-5 grid gap-4">
@if($plain->count())
<div class="grid grid-cols-5 gap-2">
@foreach($plain as $o)<label class="size-box {{ $o['count'] || $o['on'] ? '' : 'is-none' }} {{ strlen($o['value']) > 3 ? 'col-span-2' : '' }}"><input type="checkbox" name="size[]" value="{{ $o['value'] }}" class="sr-only" @checked($o['on']) @disabled(!$o['count'] && !$o['on'])>{{ $o['value'] === 'FREE SIZE' ? 'Free size' : $o['value'] }}</label>@endforeach
</div>
@endif
@if($chart->count())
{{-- size chart: one row per number, letters line up in columns; a gap means nobody makes that size --}}
<div class="grid gap-1.5 overflow-x-auto no-sb p-[3px] -m-[3px]">
@foreach($chart->groupBy('band') as $band => $row)
<div class="grid items-center gap-1.5" style="grid-template-columns:30px repeat({{ max(5, $cups->count()) }},minmax(28px,1fr))"><span class="text-[15px] font-medium">{{ $band }}</span>
@foreach($row as $o)<label class="size-box !min-h-[36px] {{ $o['count'] || $o['on'] ? '' : 'is-none' }}" style="grid-column:{{ $cups->search($o['cup']) + 2 }}" title="{{ $o['value'] }}"><input type="checkbox" name="size[]" value="{{ $o['value'] }}" class="sr-only" aria-label="{{ $o['value'] }}" @checked($o['on']) @disabled(!$o['count'] && !$o['on'])>{{ $o['cup'] }}</label>@endforeach
</div>
@endforeach
</div>
@endif
</div></details>
@endif

@if(count($filter['groups']['brand']) > 1 || $pk['brand'])
<details class="side-sec" open><summary><span>Brand</span>@if($pk['brand'])<span class="side-picked">{{ implode(', ', $pk['brand']) }}</span>@endif<x-icon name="down" size="18" class="side-sign"/></summary>
<div class="pb-4 max-h-[264px] overflow-y-auto side-scroll">
@foreach($filter['groups']['brand'] as $o)<label class="tick {{ $o['count'] || $o['on'] ? '' : 'is-none' }}"><input type="checkbox" name="brand[]" value="{{ $o['value'] }}" class="sr-only" @checked($o['on']) @disabled(!$o['count'] && !$o['on'])><span class="tick-box"><x-icon name="check" size="14" sw="2.5"/></span><span>{{ $o['value'] }}</span><span class="side-n">{{ $o['count'] }}</span></label>@endforeach
</div></details>
@endif

<div class="border-t border-line py-3">
@foreach([['stock', 'In stock only'], ['sale', 'On sale']] as [$k, $t])<label class="tick !min-h-[46px]"><span>{{ $t }}</span><span class="side-n">{{ $filter[$k] }}</span><input type="checkbox" role="switch" name="{{ $k }}" value="1" class="sr-only" @checked($pk[$k])><span class="switch" aria-hidden="true"></span></label>@endforeach
</div>
</div>
<div class="shop-apply" data-apply><button type="submit" class="btn-gold w-full">Show products</button></div>
</form></div>

<div data-shop-main aria-live="polite">
<div class="flex justify-between items-center gap-3 mb-5">
<button type="button" class="btn-line !min-h-[46px] !px-5 lg:hidden" data-side-open><x-icon name="filter" size="18"/>Filter{{ count($pills) ? ' ('.count($pills).')' : '' }}</button>
<span class="text-[15px] text-mute whitespace-nowrap max-lg:order-3 max-lg:hidden" data-total="{{ $products->total() }}">{{ $products->total() }} {{ $products->total() === 1 ? 'product' : 'products' }}</span>
<form method="get" action="{{ strtok($reset, '?') }}" data-sort>
@foreach(\Illuminate\Support\Arr::except($q, ['sort', 'page']) as $k => $v)@foreach((array) $v as $x)@if(is_scalar($x))<input type="hidden" name="{{ is_array($v) ? $k.'[]' : $k }}" value="{{ $x }}">@endif @endforeach @endforeach
<label for="sort" class="sr-only">Sort</label><span class="relative block"><select id="sort" name="sort" class="appearance-none bg-white border border-[#CFC8BD] hover:border-txt transition-colors rounded pl-4 pr-11 min-h-[46px] text-[15px] text-txt cursor-pointer">
@foreach(\App\Services\ProductFilter::SORTS as $k => $v)<option value="{{ $k }}" @selected($sort === $k)>{{ $v }}</option>@endforeach
</select><x-icon name="down" size="18" class="absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"/></span><noscript><button class="btn-ink ml-2">Sort</button></noscript></form></div>
@if($pills)
<div class="flex flex-wrap items-center gap-2 mb-6">
@foreach($pills as [$t, $u])<a href="{{ $u }}" class="inline-flex items-center gap-2 min-h-[38px] pl-3.5 pr-2.5 rounded bg-sand text-[15px] text-txt hover:bg-line" aria-label="Remove filter {{ $t }}" data-soft>{{ $t }}<x-icon name="x" size="15"/></a>@endforeach
<a href="{{ $drop(\App\Services\ProductFilter::KEYS) }}" class="lg:hidden text-[15px] underline underline-offset-4 px-2 text-txt" data-soft>Clear all</a>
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
