@php($phone = setting('contact_phone', '01669242140'))
@php($email = setting('contact_email', 'thesecretmoments.ko@gmail.com'))
<section class="shell py-12 md:py-16"><ul class="grid grid-cols-2 md:grid-cols-4 gap-x-6 gap-y-7">
<li class="flex gap-3.5 items-start"><x-icon name="lock" size="26" sw="1.2" class="shrink-0 text-goldd"/><span><span class="block text-[16px]">Discreet packaging</span><span class="block text-[14px] text-mute">No product name on the box</span></span></li>
<li class="flex gap-3.5 items-start"><x-icon name="truck" size="26" sw="1.2" class="shrink-0 text-goldd"/><span><span class="block text-[16px]">Fast delivery</span><span class="block text-[14px] text-mute">Steadfast, Pathao or RedX</span></span></li>
<li class="flex gap-3.5 items-start"><x-icon name="card" size="26" sw="1.2" class="shrink-0 text-goldd"/><span><span class="block text-[16px]">Secure payment</span><span class="block text-[14px] text-mute">Cash on delivery or SSLCommerz</span></span></li>
<li class="flex gap-3.5 items-start"><x-icon name="shield" size="26" sw="1.2" class="shrink-0 text-goldd"/><span><span class="block text-[16px]">100% original</span><span class="block text-[14px] text-mute">Authentic products only</span></span></li>
</ul></section>
<footer class="bg-ink text-white/70">
<div class="shell py-14 md:py-20 grid gap-10 grid-cols-2 md:grid-cols-[1.3fr_1fr_1.2fr_1.5fr] text-[15px]">
<div class="col-span-2 md:col-span-1"><img src="{{ asset('assets/img/logo.svg') }}" alt="{{ setting('site_name') }}" width="200" height="114" loading="lazy" class="w-[200px] h-auto"></div>
<div class="flex flex-col gap-2"><b class="font-display font-normal text-[20px] text-goldl mb-1">Shop</b>@foreach($menuCats as $c)<a href="{{ route('category', $c->slug) }}" class="text-white/70">{{ $c->name_en }}</a>@endforeach</div>
<div class="flex flex-col gap-2"><b class="font-display font-normal text-[20px] text-goldl mb-1">Help</b>
<a href="{{ route('track') }}" class="text-white/70">Track order</a>
<a href="{{ route('page', 'return-refund-policy') }}" class="text-white/70">Return &amp; refund policy</a>
<a href="{{ route('page', 'privacy-policy') }}" class="text-white/70">Privacy policy</a>
<a href="{{ route('page', 'terms-and-conditions') }}" class="text-white/70">Terms &amp; conditions</a>
<a href="{{ route('page', 'faq') }}" class="text-white/70">FAQ</a>
<a href="{{ wa_link() }}" class="wa-link self-start text-white" target="_blank" rel="noopener"><x-icon name="wa" size="18"/>WhatsApp: {{ wa_number() }}</a>
@if(bd_phone($phone) !== bd_phone(wa_number()))<a href="tel:+88{{ $phone }}" class="text-white/70">Call: {{ $phone }}</a>@endif
<a href="mailto:{{ $email }}" class="text-white/70 break-all">{{ $email }}</a></div>
<form class="col-span-2 md:col-span-1 flex flex-col gap-2" data-newsletter>
<b class="font-display font-normal text-[20px] text-goldl mb-1">Secret offers by email</b>
<label for="nl" class="text-[14px]">Email address</label>
<div class="flex gap-2"><input id="nl" name="email" type="email" required placeholder="you@example.com" class="flex-1 min-w-0 min-h-[50px] px-4 rounded bg-transparent border border-white/35 text-white placeholder:text-white/50"><button class="btn-gold px-6">Join</button></div>
</form>
</div>
<div class="border-t border-white/15 text-center text-[13px] text-white/60 pt-4 pb-[calc(88px+env(safe-area-inset-bottom))] md:pb-4">© {{ date('Y') }} {{ setting('site_name') }}. All rights reserved.</div>
</footer>
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-line grid grid-cols-5 text-[12px] pb-[env(safe-area-inset-bottom)]" aria-label="App" data-appnav>
<a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/"><x-icon name="home"/>Home</a>
<button class="flex flex-col items-center gap-0.5 py-2 text-mute" data-menu-open><x-icon name="grid"/>Shop</button>
<a href="{{ route('wishlist') }}" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/wishlist"><x-icon name="heart"/>Wishlist</a>
<a href="{{ route('cart') }}" class="relative flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/cart"><x-icon name="bag"/><span data-cart-count class="absolute top-1 left-1/2 ml-1 min-w-[17px] h-[17px] px-1 rounded-full bg-ink text-white text-[11px] grid place-items-center">0</span>Cart</a>
<a href="{{ route('account') }}" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/account"><x-icon name="user"/>Account</a>
</nav>
@if(app(\App\Services\Settings::class)->bool('age_gate_enabled', true))
<div data-agegate class="hidden fixed inset-0 z-[60] bg-black/85 grid place-items-center p-5" role="dialog" aria-modal="true" aria-labelledby="ag-t">
<div class="bg-ink text-white rounded border border-gold/60 max-w-md w-full px-7 py-10 text-center">
<img src="{{ asset('assets/img/logo.svg') }}" alt="{{ setting('site_name') }}" width="160" height="91" class="w-[160px] h-auto mx-auto">
<h2 id="ag-t" class="mt-8 font-display text-[30px] leading-tight text-goldl">Are you 18 or older?</h2>
<p class="text-[16px] text-white/70 mt-2">This shop sells adult products.</p>
<div class="mt-7 grid gap-3"><button class="btn-gold" data-age-yes>Yes, I am 18 or older</button><a href="https://www.google.com" class="btn-ink border border-white/35" rel="nofollow">No, leave this site</a></div>
</div>
</div>
@endif
<div data-toast class="fixed left-1/2 -translate-x-1/2 bottom-24 md:bottom-8 z-50 bg-ink text-goldl px-6 py-3.5 rounded shadow-lift text-[15px] opacity-0 pointer-events-none transition-opacity"></div>
