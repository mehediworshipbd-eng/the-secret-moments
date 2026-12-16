@extends('layouts.store', ['title' => 'My account | '.setting('site_name'), 'noindex' => true])
@section('content')
<section class="max-w-[1000px] mx-auto px-4 md:px-6 py-8 md:py-12">
@if($customer)
<div class="flex flex-wrap justify-between items-end gap-3 mb-6"><div><h1 class="text-3xl md:text-4xl font-semibold">Hi, {{ $customer->name ?: 'there' }}</h1><p class="text-mute">{{ $customer->phone }}</p></div>
<form method="post" action="{{ route('account.logout') }}">@csrf<button class="btn-ink">Log out</button></form></div>
<h2 class="text-xl font-semibold mb-3">My orders</h2>
<div class="grid gap-3">
@forelse($customer->orders()->with('items')->limit(30)->get() as $o)
<a href="{{ route('track', ['order' => $o->order_number, 'phone' => $o->phone]) }}" class="flex flex-wrap justify-between gap-3 p-4 rounded-xl border border-line bg-white text-txt">
<div><b>{{ $o->order_number }}</b><div class="text-[13px] text-mute">{{ $o->created_at->timezone('Asia/Dhaka')->format('j M Y') }} · {{ $o->items->sum('quantity') }} items</div></div>
<div class="text-right"><span class="px-3 py-1 rounded-full bg-sand text-[13px]">{{ $o->statusLabel() }}</span><div class="font-semibold mt-1">{{ tk($o->total) }}</div></div></a>
@empty
<div class="p-8 text-center bg-sand rounded-2xl text-mute">No orders yet.</div>
@endforelse
</div>
@else
<div class="grid md:grid-cols-2 gap-6 items-start">
<form class="bg-sand rounded-2xl p-6 grid gap-3" data-login>
<h1 class="text-2xl font-semibold">Log in with your phone</h1>
<p class="text-[14px] text-mute">No password needed. We send a one-time code by SMS.</p>
<label class="text-[13px] text-mute" for="lp">Mobile number</label><input id="lp" name="phone" required pattern="01[3-9][0-9]{8}" placeholder="01XXXXXXXXX" class="min-h-[48px] px-4 rounded-xl border border-line bg-white">
<div class="hidden grid gap-2" data-login-otp><label class="text-[13px] text-mute" for="lc">6-digit code</label><input id="lc" name="code" inputmode="numeric" maxlength="6" class="min-h-[48px] px-4 rounded-xl border border-line bg-white tracking-[.4em] text-center"></div>
<p class="text-[13px] text-mute" data-login-msg></p>
<button class="btn-ink mt-1" data-login-btn>Send code</button>
</form>
<div class="rounded-2xl border border-line p-6 grid gap-3 content-start">
<h2 class="text-xl font-semibold">Quick links</h2>
<a href="{{ route('track') }}" class="text-txt">Track an order →</a><a href="{{ route('wishlist') }}" class="text-txt">My wishlist →</a><a href="{{ route('cart') }}" class="text-txt">My bag →</a><a href="{{ route('page', 'return-refund-policy') }}" class="text-txt">Return &amp; refund policy →</a><a href="{{ setting('whatsapp_link') }}" class="text-txt" target="_blank" rel="noopener">WhatsApp us →</a>
</div></div>
@endif
</section>
@endsection
