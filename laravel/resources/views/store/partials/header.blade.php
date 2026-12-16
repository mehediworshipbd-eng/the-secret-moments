@php($phone = setting('contact_phone', '01669242140'))
<div class="bg-sand text-[11px] md:text-[12px] text-[#5A4632] py-1.5 md:py-2 px-4 flex flex-wrap justify-center gap-x-8 gap-y-1">
<span>Discreet packaging, always</span>
<span class="hidden md:inline">Customer care: <a href="tel:+88{{ $phone }}" class="text-[#5A4632] font-medium">{{ $phone }}</a></span>
<span class="hidden sm:inline">Cash on delivery all over Bangladesh</span>
<span class="hidden sm:inline">100% privacy guaranteed</span>
</div>
<header class="sticky top-0 z-40 bg-ink">
<div class="max-w-[1240px] mx-auto px-3 md:px-6 py-2 flex items-center gap-3">
<div class="flex-1 flex items-center gap-2">
<button class="md:hidden w-11 h-11 grid place-items-center text-goldl" aria-label="Open menu" data-menu-open><x-icon name="menu"/></button>
<nav class="hidden md:flex flex-wrap gap-x-6 text-[14px]" aria-label="Main">
@foreach($menuCats as $c)
<div class="group"><a href="{{ route('category', $c->slug) }}" class="inline-block py-3 text-goldl hover:text-[#F9E380]">{{ $c->name_en }}</a>
<div class="absolute left-0 right-0 top-full hidden group-hover:block group-focus-within:block bg-white border-t border-gold shadow-lift"><div class="max-w-[1240px] mx-auto px-6 py-7 flex gap-10">
<div class="flex-1 {{ $c->children->count() > 4 ? 'columns-4' : 'columns-3' }} gap-8">
@if($c->children->every(fn($g) => $g->children->isEmpty()))
<div class="text-[13px] font-semibold tracking-[.12em] uppercase text-goldd mb-2">{{ $c->name_en }}</div>
@foreach($c->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-1 text-[14px] text-txt hover:text-goldd">{{ $s->name_en }}</a>@endforeach
@else
@foreach($c->children as $g)
<div class="break-inside-avoid mb-5"><a href="{{ route('category', $g->slug) }}" class="block text-[13px] font-semibold tracking-[.12em] uppercase text-goldd mb-2">{{ $g->name_en }}</a>
@foreach($g->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-1 text-[14px] text-txt hover:text-goldd">{{ $s->name_en }}</a>@endforeach
</div>
@endforeach
@endif
</div>
<a href="{{ route('category', $c->slug) }}" class="shrink-0 w-[220px]"><img src="{{ $c->image_url }}" alt="" width="480" height="480" loading="lazy" class="w-full aspect-square object-cover rounded-2xl border border-gold"></a>
</div></div>
</div>
@endforeach
</nav>
</div>
<a href="{{ route('home') }}" aria-label="{{ setting('site_name') }} home" class="shrink-0"><img src="{{ asset(setting('logo', 'assets/img/logo.svg')) }}" alt="{{ setting('site_name') }}" width="134" height="76" class="h-[54px] md:h-[74px] w-auto"></a>
<div class="flex-1 flex justify-end items-center">
<button type="button" class="w-11 h-11 grid place-items-center text-goldl" aria-label="Search" aria-expanded="false" data-search-toggle><x-icon name="search"/></button>
<a href="{{ route('wishlist') }}" class="hidden md:grid w-11 h-11 place-items-center text-goldl" aria-label="Wishlist"><x-icon name="heart"/></a>
<a href="{{ route('account') }}" class="hidden md:grid w-11 h-11 place-items-center text-goldl" aria-label="Account"><x-icon name="user"/></a>
<a href="{{ route('cart') }}" class="relative hidden md:grid w-11 h-11 place-items-center text-goldl" aria-label="Bag"><x-icon name="bag"/><span data-cart-count class="absolute top-1 right-0 min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-[#1A1008] text-[11px] font-semibold grid place-items-center">0</span></a>
</div>
</div>
<div class="gold-line"></div>
<div class="grid grid-rows-[0fr] transition-[grid-template-rows] duration-300 bg-cream" data-search-panel>
<div class="overflow-hidden"><form action="{{ route('search') }}" method="get" role="search" class="max-w-[760px] mx-auto px-3 md:px-6 py-3 flex gap-2">
<label for="hq" class="sr-only">Search products</label>
<div class="flex-1 flex items-center gap-2 bg-white border border-line rounded-full px-4 min-h-[46px] text-mute"><x-icon name="search" size="18"/><input id="hq" name="q" type="search" placeholder="Search condoms, lingerie, perfume…" class="flex-1 min-w-0 bg-transparent outline-none text-[15px] text-txt" tabindex="-1"></div>
<button type="submit" class="btn-ink px-5" tabindex="-1">Search</button></form></div>
</div>
</header>
<div class="md:hidden fixed inset-0 z-50 hidden" data-menu>
<div class="absolute inset-0 bg-black/50" data-menu-close></div>
<aside class="absolute left-0 top-0 h-full w-[86%] max-w-[360px] bg-ink overflow-y-auto overscroll-contain shadow-lift" aria-label="Menu">
<div class="flex items-center justify-between px-4 py-3 border-b border-[#2E2418]"><img src="{{ asset('assets/img/logo.svg') }}" alt="{{ setting('site_name') }}" width="110" height="63" class="h-[46px] w-auto"><button class="w-11 h-11 grid place-items-center text-goldl" aria-label="Close menu" data-menu-close><x-icon name="x"/></button></div>
<nav class="flex flex-col text-[15px] px-4 pb-24" aria-label="Mobile"><a href="{{ route('home') }}" class="py-3 border-b border-[#2E2418] text-goldl">Home</a>
@foreach($menuCats as $c)
<details class="group border-b border-[#2E2418]"><summary class="py-3 text-goldl flex justify-between items-center cursor-pointer list-none">{{ $c->name_en }}<span class="text-gold text-xl leading-none transition-transform group-open:rotate-45">+</span></summary>
@foreach($c->children as $g)
@if($g->children->isEmpty())
<a href="{{ route('category', $g->slug) }}" class="block pl-3 py-1.5 text-[14px] text-[#E8DCC4]">{{ $g->name_en }}</a>
@else
<div class="pl-3 py-1"><a href="{{ route('category', $g->slug) }}" class="block text-[12px] tracking-[.12em] uppercase text-gold mt-2 mb-1">{{ $g->name_en }}</a>
@foreach($g->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-1.5 text-[14px] text-[#E8DCC4]">{{ $s->name_en }}</a>@endforeach
</div>
@endif
@endforeach
<a href="{{ route('category', $c->slug) }}" class="block pl-3 py-2 text-[13px] text-gold">View all →</a></details>
@endforeach
<a href="{{ route('track') }}" class="py-3 border-b border-[#2E2418] text-goldl">Track order</a>
<a href="{{ route('cart') }}" class="py-3 border-b border-[#2E2418] text-goldl">My bag</a>
<a href="{{ setting('whatsapp_link', 'https://wa.me/8801669242140') }}" class="py-3 border-b border-[#2E2418] text-goldl" rel="noopener" target="_blank">WhatsApp us</a></nav>
</aside>
</div>
