@php($here = request()->routeIs('category') ? request()->route('slug') : null)
@php($hereMain = $here ? $menuCats->first(fn ($c) => $c->slug === $here || $c->children->contains(fn ($g) => $g->slug === $here || $g->children->contains('slug', $here)))?->id : null)
<div class="tb">
<div class="tb-in">
@php($line = trim(setting('site_tagline') ?: 'Be Confidence, Inspiring Feelings.'))
<p class="tb-neon" style="--c:{{ max(12, mb_strlen($line)) }}" data-neon><span>{{ $line }}</span><svg aria-hidden="true"><text y="72%">@foreach(mb_str_split($line) as $i => $ch)<tspan style="--i:{{ $i }}">{{ $ch }}</tspan>@endforeach</text></svg></p>
<div class="tb-info">
<span class="hidden lg:inline">Discreet packaging on every order</span>
<span class="hidden xl:inline">Cash on delivery all over Bangladesh</span>
<a href="{{ wa_link() }}" target="_blank" rel="noopener" class="wa-link text-white hover:text-goldl" aria-label="WhatsApp: {{ wa_number() }}"><x-icon name="wa" size="17"/><span class="hidden md:inline">WhatsApp: {{ wa_number() }}</span></a>
</div>
</div>
</div>
<header class="sticky top-0 z-40 bg-ink">
<div class="max-w-[1360px] mx-auto px-3 md:px-8 py-2 flex items-center gap-3">
<div class="flex-1 flex items-center gap-2">
<button class="lg:hidden w-11 h-11 grid place-items-center text-white hover:text-goldl" aria-label="Open menu" data-menu-open><x-icon name="menu"/></button>
<nav class="mm hidden lg:flex" aria-label="Main" data-mega>
@foreach($menuCats as $c)
@php($groups = $c->children)
@php($flat = $groups->every(fn ($g) => $g->children->isEmpty()))
<div class="mm-item" data-mega-item>
<a href="{{ route('category', $c->slug) }}" class="mm-top" @if($here === $c->slug) aria-current="page" @elseif($hereMain === $c->id) data-here @endif>{{ $c->name_en }}</a>
@if($groups->isNotEmpty())
<button type="button" class="mm-key" aria-expanded="false" aria-controls="mm-{{ $c->id }}" aria-label="Show {{ $c->name_en }} categories" data-mega-key><x-icon name="down" size="16"/></button>
<div class="mm-panel" id="mm-{{ $c->id }}"><div class="mm-in">
@if($flat)
<ul class="mm-tiles" style="--n:{{ max(4, $groups->count() > 7 ? (int) ceil($groups->count() / 2) : $groups->count()) }}">
@foreach($groups as $g)<li><a href="{{ route('category', $g->slug) }}" class="mm-tile" @if($here === $g->slug) aria-current="page" @endif><span class="mm-pic">@isset($menuPhotos[$g->id])<img src="{{ $menuPhotos[$g->id] }}" alt="" width="200" height="200" loading="lazy" decoding="async">@else{{ mb_substr($g->name_en, 0, 1) }}@endisset</span><span class="mm-name">{{ $g->name_en }}</span></a></li>@endforeach
</ul>
@else
<div class="mm-cols">
@foreach($groups as $g)
<div class="mm-group"><a href="{{ route('category', $g->slug) }}" class="mm-head" @if($here === $g->slug) aria-current="page" @endif><span class="mm-pic">@isset($menuPhotos[$g->id])<img src="{{ $menuPhotos[$g->id] }}" alt="" width="44" height="44" loading="lazy" decoding="async">@else{{ mb_substr($g->name_en, 0, 1) }}@endisset</span><span class="mm-name">{{ $g->name_en }}</span></a>
@foreach($g->children as $s)<a href="{{ route('category', $s->slug) }}" class="mm-sub" @if($here === $s->slug) aria-current="page" @endif>{{ $s->name_en }}</a>@endforeach
</div>
@endforeach
</div>
@endif
<a href="{{ route('category', $c->slug) }}" class="mm-side" tabindex="-1"><span class="mm-side-pic"><img src="{{ $c->image_url }}" alt="" width="480" height="480" loading="lazy" decoding="async"></span><span class="mm-side-txt"><span class="font-display text-[25px] leading-tight text-goldl">{{ $c->name_en }}</span><span class="mm-all">See all products</span></span></a>
</div></div>
@endif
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
<div class="mm-shade" data-mega-shade></div>
<div class="lg:hidden fixed inset-0 z-50 hidden" data-menu>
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
<a href="{{ wa_link() }}" class="wa-link py-3.5 border-b border-white/15 text-white" rel="noopener" target="_blank"><x-icon name="wa" size="19"/>WhatsApp: {{ wa_number() }}</a></nav>
</aside>
</div>
