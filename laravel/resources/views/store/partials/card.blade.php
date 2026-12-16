@php($dv = $p->defaultVariant())
@php($off = $p->discount_percent)
<article class="group w-full flex flex-col bg-white border border-line rounded-2xl p-2 md:p-2.5 shadow-soft">
<div class="relative">
<a href="{{ route('product', $p->slug) }}" class="block overflow-hidden rounded-xl" tabindex="-1" aria-hidden="true">
<img src="{{ $p->img('sm') }}" srcset="{{ $p->img('sm') }} 420w, {{ $p->img() }} 800w" sizes="(min-width:768px) 25vw, 50vw" alt="" width="420" height="420" @if($lazy ?? true) loading="lazy" decoding="async" @else fetchpriority="high" @endif class="w-full aspect-square object-cover bg-tile transition-transform duration-500 group-hover:scale-[1.04]">
</a>
@if($off)<span class="absolute top-2.5 left-2.5 bg-gradient-to-br from-[#F3D98B] to-[#C9A24A] text-[#1A1008] text-[11px] font-semibold px-2 py-0.5 rounded-full">-{{ $off }}%</span>
@elseif($p->is_new_arrival)<span class="absolute top-2.5 left-2.5 bg-ink text-goldl text-[10px] tracking-[.14em] px-2 py-1 rounded-full">NEW</span>@endif
@if($p->total_stock <= 0)<span class="absolute bottom-2.5 left-2.5 bg-white/90 text-[#8A2A2A] text-[11px] font-semibold px-2 py-0.5 rounded-full">Sold out</span>@endif
<button class="absolute top-1.5 right-1.5 w-9 h-9 rounded-full bg-white/90 text-goldd grid place-items-center" aria-label="Save {{ $p->name_en }}" data-wish="{{ $p->id }}"><x-icon name="heart" size="17"/></button>
@if($dv && $p->total_stock > 0)
<button class="absolute bottom-1.5 right-1.5 w-9 h-9 rounded-full bg-white/90 text-goldd grid place-items-center active:scale-95 transition-transform" aria-label="Add {{ $p->name_en }} to cart" data-add="{{ $dv->id }}" @if($p->has_variants) data-pick="{{ route('product', $p->slug) }}" @endif><x-icon name="basket" size="17"/></button>
@endif
</div>
<a href="{{ route('product', $p->slug) }}" class="px-1 pt-2 pb-1 flex flex-col gap-1 flex-1 text-txt">
<span class="text-[14px] md:text-[15px] leading-snug font-medium">{{ $p->name_en }}</span>
<span class="text-[15px] font-semibold text-[#8A2A2A] mt-auto">{{ tk($p->min_price) }}@if($p->compare_price && $p->compare_price > $p->min_price)<s class="text-mute text-[12px] md:text-[13px] font-normal ml-1.5">{{ tk($p->compare_price) }}</s>@endif</span>
</a>
</article>
