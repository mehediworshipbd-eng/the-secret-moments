@php($phone = setting('contact_phone', '01669242140'))
<div class="bg-ink border-b border-white/15 text-[13px] text-white/75 py-1.5 px-4 flex justify-center md:gap-x-10">
<span>Discreet packaging on every order</span>
<span class="hidden md:inline">Customer care: <a href="tel:+88{{ $phone }}" class="text-white/75 hover:text-goldl">{{ $phone }}</a></span>
<span class="hidden lg:inline">Cash on delivery all over Bangladesh</span>
</div>
<header class="sticky top-0 z-40 bg-ink">
<div class="max-w-[1360px] mx-auto px-3 md:px-8 py-2 flex items-center gap-3">
<div class="flex-1 flex items-center gap-2">
<button class="md:hidden w-11 h-11 grid place-items-center text-white hover:text-goldl" aria-label="Open menu" data-menu-open><x-icon name="menu"/></button>
<nav class="hidden md:flex flex-wrap gap-x-4 xl:gap-x-7 text-[14px] xl:text-[15px]" aria-label="Main">
@foreach($menuCats as $c)
<div class="group"><a href="{{ route('category', $c->slug) }}" class="inline-block py-3 text-white border-b border-transparent hover:text-goldl group-hover:border-gold">{{ $c->name_en }}</a>
<div class="absolute left-0 right-0 top-full hidden group-hover:block group-focus-within:block bg-white shadow-lift"><div class="max-w-[1360px] mx-auto px-8 py-10 flex gap-10">
<div class="flex-1 {{ $c->children->count() > 4 ? 'columns-4' : 'columns-3' }} gap-8">
@if($c->children->every(fn($g) => $g->children->isEmpty()))
<div class="font-display text-[18px] text-txt mb-1.5">{{ $c->name_en }}</div>
@foreach($c->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-1 text-[15px] text-mute hover:text-txt">{{ $s->name_en }}</a>@endforeach
@else
@foreach($c->children as $g)
<div class="break-inside-avoid mb-5"><a href="{{ route('category', $g->slug) }}" class="block font-display text-[18px] text-txt mb-1.5">{{ $g->name_en }}</a>
@foreach($g->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-1 text-[15px] text-mute hover:text-txt">{{ $s->name_en }}</a>@endforeach
</div>
@endforeach
@endif
</div>
<a href="{{ route('category', $c->slug) }}" class="shrink-0 w-[220px]"><img src="{{ $c->image_url }}" alt="" width="480" height="480" loading="lazy" class="w-full aspect-square object-cover rounded"></a>
</div></div>
</div>
@endforeach
</nav>
</div>
<a href="{{ route('home') }}" aria-label="{{ setting('site_name') }} home" class="shrink-0"><img src="{{ asset(setting('logo', 'assets/img/logo.svg')) }}" alt="{{ setting('site_name') }}" width="134" height="76" class="h-[54px] md:h-[74px] w-auto"></a>
<div class="flex-1 flex justify-end items-center">
<button type="button" class="w-11 h-11 grid place-items-center text-white hover:text-goldl" aria-label="Search" aria-expanded="false" data-search-toggle><x-icon name="search"/></button>
<a href="{{ route('wishlist') }}" class="hidden md:grid w-11 h-11 place-items-center text-white hover:text-goldl" aria-label="Wishlist"><x-icon name="heart"/></a>
<a href="{{ route('account') }}" class="hidden md:grid w-11 h-11 place-items-center text-white hover:text-goldl" aria-label="Account"><x-icon name="user"/></a>
<a href="{{ route('cart') }}" class="relative hidden md:grid w-11 h-11 place-items-center text-white hover:text-goldl" aria-label="Bag"><x-icon name="bag"/><span data-cart-count class="absolute top-1 right-0 min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-black text-[12px] font-semibold grid place-items-center">0</span></a>
</div>
</div>
<div class="h-px bg-gold"></div>
<div class="grid grid-rows-[0fr] transition-[grid-template-rows] duration-300 bg-cream" data-search-panel>
<div class="overflow-hidden"><form action="{{ route('search') }}" method="get" role="search" class="max-w-[760px] mx-auto px-3 md:px-6 py-3 flex gap-2">
<label for="hq" class="sr-only">Search products</label>
<div class="flex-1 flex items-center gap-2 bg-white border border-line rounded px-4 min-h-[50px] text-mute"><x-icon name="search" size="18"/><input id="hq" name="q" type="search" placeholder="Search condoms, lingerie, perfume…" class="flex-1 min-w-0 bg-transparent outline-none text-[15px] text-txt" tabindex="-1"></div>
<button type="submit" class="btn-ink px-5" tabindex="-1">Search</button></form></div>
</div>
</header>
<div class="md:hidden fixed inset-0 z-50 hidden" data-menu>
<div class="absolute inset-0 bg-black/50" data-menu-close></div>
<aside class="absolute left-0 top-0 h-full w-[86%] max-w-[360px] bg-ink overflow-y-auto overscroll-contain shadow-lift" aria-label="Menu">
<div class="flex items-center justify-between px-4 py-3 border-b border-white/15"><img src="{{ asset('assets/img/logo.svg') }}" alt="{{ setting('site_name') }}" width="110" height="63" class="h-[46px] w-auto"><button class="w-11 h-11 grid place-items-center text-white hover:text-goldl" aria-label="Close menu" data-menu-close><x-icon name="x"/></button></div>
<nav class="flex flex-col text-[17px] px-5 pb-24" aria-label="Mobile"><a href="{{ route('home') }}" class="py-3.5 border-b border-white/15 text-white">Home</a>
@foreach($menuCats as $c)
<details class="group border-b border-white/15"><summary class="py-3.5 text-white flex justify-between items-center cursor-pointer list-none">{{ $c->name_en }}<span class="text-gold text-xl leading-none transition-transform group-open:rotate-45">+</span></summary>
@foreach($c->children as $g)
@if($g->children->isEmpty())
<a href="{{ route('category', $g->slug) }}" class="block pl-3 py-2 text-[15px] text-white/75">{{ $g->name_en }}</a>
@else
<div class="pl-3 py-1"><a href="{{ route('category', $g->slug) }}" class="block font-display text-[17px] text-goldl mt-2 mb-0.5">{{ $g->name_en }}</a>
@foreach($g->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-2 text-[15px] text-white/75">{{ $s->name_en }}</a>@endforeach
</div>
@endif
@endforeach
<a href="{{ route('category', $c->slug) }}" class="block pl-3 pt-2 pb-4 text-[15px] text-gold">All {{ $c->name_en }}</a></details>
@endforeach
<a href="{{ route('track') }}" class="py-3.5 border-b border-white/15 text-white">Track order</a>
<a href="{{ route('cart') }}" class="py-3.5 border-b border-white/15 text-white">My bag</a>
<a href="{{ setting('whatsapp_link', 'https://wa.me/8801669242140') }}" class="py-3.5 border-b border-white/15 text-white" rel="noopener" target="_blank">WhatsApp us</a></nav>
</aside>
</div>
