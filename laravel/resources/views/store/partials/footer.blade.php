@php($phone = setting('contact_phone', '01669242140'))
@php($email = setting('contact_email', 'thesecretmoments.ko@gmail.com'))
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-10">
<div class="bg-[#FCF8F0] border border-line rounded-xl p-3 md:p-6 grid grid-cols-4 gap-2 md:gap-5 text-[11px] md:text-[13px] text-[#5A4632] [&>div]:flex-col [&>div]:items-center [&>div]:text-center md:[&>div]:flex-row md:[&>div]:items-start md:[&>div]:text-left [&_div>div]:hidden md:[&_div>div]:block [&_b]:hidden md:[&_b]:block">
<div class="flex gap-3 items-start"><span class="text-goldd"><x-icon name="lock" size="26"/></span><span class="md:hidden">Discreet</span><div><b class="block text-txt tracking-wide">Discreet packaging</b>No product name on the box</div></div>
<div class="flex gap-3 items-start"><span class="text-goldd"><x-icon name="truck" size="26"/></span><span class="md:hidden">Fast delivery</span><div><b class="block text-txt tracking-wide">Fast delivery</b>Steadfast · Pathao · RedX</div></div>
<div class="flex gap-3 items-start"><span class="text-goldd"><x-icon name="card" size="26"/></span><span class="md:hidden">Secure payment</span><div><b class="block text-txt tracking-wide">Secure payment</b>Cash on delivery or SSLCommerz</div></div>
<div class="flex gap-3 items-start"><span class="text-goldd"><x-icon name="shield" size="26"/></span><span class="md:hidden">100% original</span><div><b class="block text-txt tracking-wide">100% original</b>Authentic products only</div></div>
</div>
</section>
<footer class="bg-ink text-[#D9C08A]">
<div class="gold-line"></div>
<div class="max-w-[1160px] mx-auto px-6 py-12 grid gap-10 md:grid-cols-4 text-[14px]">
<div><img src="{{ asset('assets/img/logo.svg') }}" alt="{{ setting('site_name') }}" width="200" height="114" loading="lazy" class="w-[200px] h-auto"></div>
<div class="flex flex-col gap-2"><b class="text-[#F5ECD9] font-serif text-lg">Shop</b>@foreach($menuCats as $c)<a href="{{ route('category', $c->slug) }}" class="text-[#D9C08A]">{{ $c->name_en }}</a>@endforeach</div>
<div class="flex flex-col gap-2"><b class="text-[#F5ECD9] font-serif text-lg">Help</b>
<a href="{{ route('track') }}" class="text-[#D9C08A]">Track order</a>
<a href="{{ route('page', 'return-refund-policy') }}" class="text-[#D9C08A]">Return &amp; refund policy</a>
<a href="{{ route('page', 'privacy-policy') }}" class="text-[#D9C08A]">Privacy policy</a>
<a href="{{ route('page', 'terms-and-conditions') }}" class="text-[#D9C08A]">Terms &amp; conditions</a>
<a href="{{ route('page', 'faq') }}" class="text-[#D9C08A]">FAQ</a>
<a href="tel:+88{{ $phone }}" class="text-[#D9C08A]">Call: {{ $phone }}</a>
<a href="{{ setting('whatsapp_link', 'https://wa.me/8801669242140') }}" class="text-[#D9C08A]" target="_blank" rel="noopener">WhatsApp: {{ setting('contact_whatsapp', $phone) }}</a>
<a href="mailto:{{ $email }}" class="text-[#D9C08A] break-all">{{ $email }}</a></div>
<form class="flex flex-col gap-2" data-newsletter>
<b class="text-[#F5ECD9] font-serif text-lg">Secret offers by email</b>
<label for="nl" class="text-[13px]">Email address</label>
<div class="flex gap-2"><input id="nl" name="email" type="email" required placeholder="you@example.com" class="flex-1 min-w-0 min-h-[44px] px-4 rounded-full bg-[#221A12] border border-[#6B5228] text-[#F5ECD9] placeholder:text-[#8F7E64]"><button class="btn-gold rounded-full px-5">Join</button></div>
</form>
</div>
<div class="border-t border-[#2E2418] text-center text-[12px] text-[#A8977A] pt-4 pb-[calc(88px+env(safe-area-inset-bottom))] md:pb-4">© {{ date('Y') }} {{ setting('site_name') }}. All rights reserved.</div>
</footer>
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-line grid grid-cols-5 text-[11px] pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(90,60,20,.08)]" aria-label="App" data-appnav>
<a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/"><x-icon name="home"/>Home</a>
<button class="flex flex-col items-center gap-0.5 py-2 text-mute" data-menu-open><x-icon name="grid"/>Shop</button>
<a href="{{ route('wishlist') }}" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/wishlist"><x-icon name="heart"/>Wishlist</a>
<a href="{{ route('cart') }}" class="relative flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/cart"><x-icon name="bag"/><span data-cart-count class="absolute top-1 left-1/2 ml-1 min-w-[17px] h-[17px] px-1 rounded-full bg-[#B3261E] text-white text-[10px] grid place-items-center">0</span>Cart</a>
<a href="{{ route('account') }}" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="/account"><x-icon name="user"/>Account</a>
</nav>
@if(app(\App\Services\Settings::class)->bool('age_gate_enabled', true))
<div data-agegate class="hidden fixed inset-0 z-[60] bg-[#16110C]/80 backdrop-blur-sm grid place-items-center p-5" role="dialog" aria-modal="true" aria-labelledby="ag-t">
<div class="bg-cream rounded-2xl max-w-sm w-full p-7 text-center shadow-lift">
<img src="{{ asset('assets/img/logo-light.svg') }}" alt="{{ setting('site_name') }}" width="160" height="91" class="w-[160px] h-auto mx-auto">
<div class="mx-auto mt-4 w-14 h-14 rounded-full bg-ink text-goldl grid place-items-center font-semibold text-lg">18+</div>
<h2 id="ag-t" class="mt-3 text-xl font-semibold">Adults only</h2>
<p class="text-[14px] text-mute mt-1">This website has adult products. Please confirm you are 18 or older.</p>
<div class="mt-5 grid gap-2"><button class="btn-gold" data-age-yes>I AM 18 OR OLDER</button><a href="https://www.google.com" class="btn-ink" rel="nofollow">I am under 18</a></div>
</div>
</div>
@endif
<div data-toast class="fixed left-1/2 -translate-x-1/2 bottom-24 md:bottom-8 z-50 bg-ink text-goldl px-5 py-3 rounded-full shadow-lift text-sm opacity-0 pointer-events-none transition-opacity"></div>
