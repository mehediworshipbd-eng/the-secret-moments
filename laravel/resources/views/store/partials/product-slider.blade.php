{{-- product row that slides sideways: swipe on phone, arrows on computer (store.js [data-pslider]) --}}
<div class="relative group/ps" data-pslider>
<div class="flex gap-3 md:gap-6 overflow-x-auto snap-x snap-mandatory scroll-smooth no-sb -mx-3 px-3 md:mx-0 md:px-0 scroll-px-3 md:scroll-px-0" data-ptrack>
@foreach($products as $i => $p)
<div class="shrink-0 snap-start flex w-[44%] sm:w-[31%] md:w-[calc(25%-18px)]">@include('store.partials.card', ['p' => $p, 'lazy' => $i >= ($lazyFrom ?? 0)])</div>
@endforeach
</div>
<button type="button" class="absolute -left-4 top-[38%] -translate-y-1/2 w-11 h-11 rounded-full bg-white text-txt shadow-soft border border-line hidden md:grid place-items-center z-10 transition-opacity disabled:opacity-0 disabled:pointer-events-none hover:border-gold" aria-label="Previous products" data-pprev disabled><x-icon name="prev" size="18"/></button>
<button type="button" class="absolute -right-4 top-[38%] -translate-y-1/2 w-11 h-11 rounded-full bg-white text-txt shadow-soft border border-line hidden md:grid place-items-center z-10 transition-opacity disabled:opacity-0 disabled:pointer-events-none hover:border-gold" aria-label="Next products" data-pnext><x-icon name="next" size="18"/></button>
</div>
