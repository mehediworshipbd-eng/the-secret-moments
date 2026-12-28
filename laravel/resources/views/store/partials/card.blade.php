@php($dv = $p->defaultVariant())
@php($off = $p->discount_percent)
@php($name = $p->display_name)
<article class="card group w-full flex flex-col">
<div class="relative">
<a href="{{ route('product', $p->slug) }}" class="shot{{ $p::isTall($p->thumbnail) ? ' is-tall' : '' }}" tabindex="-1" aria-hidden="true">
<img src="{{ $p->img('sm') }}" srcset="{{ $p->srcset() }}" sizes="(min-width:768px) 25vw, 50vw" alt="" width="480" height="600" @if($lazy ?? true) loading="lazy" decoding="async" @else fetchpriority="high" @endif>
</a>
<button class="card-btn absolute top-2 right-2" aria-label="Save {{ $name }}" data-wish="{{ $p->id }}"><x-icon name="heart" size="17"/></button>
@if($dv && $p->total_stock > 0)
<button class="card-btn absolute bottom-2 right-2" aria-label="Add {{ $name }} to bag" data-add="{{ $dv->id }}" @if($p->has_variants) data-pick="{{ route('product', $p->slug) }}" @endif><x-icon name="basket" size="17"/></button>
@endif
</div>
<a href="{{ route('product', $p->slug) }}" class="pt-3 flex flex-col gap-1 text-txt">
<span class="text-[15px] md:text-[16px] leading-snug line-clamp-2">{{ $name }}</span>
<span class="text-[15px] md:text-[16px] font-medium flex flex-wrap items-baseline gap-x-2">@if($p->max_price > $p->min_price)<span class="-mr-1">From</span>@endif {{ tk($p->min_price) }}@if($p->compare_price && $p->compare_price > $p->min_price)<s class="text-mute text-[14px] font-normal">{{ tk($p->compare_price) }}</s>@endif
@if($p->total_stock <= 0)<span class="text-[14px] font-normal text-mute">Sold out</span>@elseif($off)<span class="text-[14px] font-normal text-wine">{{ $off }}% off</span>@elseif($p->is_new_arrival)<span class="text-[14px] font-normal text-goldd">New</span>@endif</span>
</a>
</article>
