@extends('layouts.store', ['title' => 'My account | '.setting('site_name'), 'noindex' => true])
@section('content')
@include('store.partials.page-banner', ['banner' => \App\Services\PageBanner::forPage('account'), 'title' => 'My account'])
<section class="max-w-[1000px] mx-auto px-4 md:px-6 py-8 md:py-12">
@if($customer)
<div class="flex flex-wrap justify-between items-end gap-3 mb-6"><div><h2 class="h-sec">Hi, {{ $customer->name ?: 'there' }}</h2><p class="text-mute">{{ $customer->phone }}</p></div>
<form method="post" action="{{ route('account.logout') }}">@csrf<button class="btn-ink">Log out</button></form></div>
<h2 class="font-display text-[26px] mb-3">My orders</h2>
<div class="grid gap-3">
@forelse($customer->orders()->with('items')->limit(30)->get() as $o)
<a href="{{ route('track', ['order' => $o->order_number, 'phone' => $o->phone]) }}" class="flex flex-wrap justify-between gap-3 p-4 rounded-xl border border-line bg-white text-txt">
<div><b>{{ $o->order_number }}</b><div class="text-[14px] text-mute">{{ $o->created_at->timezone('Asia/Dhaka')->format('j M Y') }} · {{ $o->items->sum('quantity') }} items</div></div>
<div class="text-right"><span class="px-3 py-1 rounded-full bg-sand text-[14px]">{{ $o->statusLabel() }}</span><div class="font-semibold mt-1">{{ tk($o->total) }}</div></div></a>
@empty
<div class="p-8 text-center bg-sand rounded-2xl text-mute">No orders yet.</div>
@endforelse
</div>
@else
<div class="grid md:grid-cols-2 gap-6 items-start">
<form class="bg-sand rounded-2xl p-6 grid gap-3" data-login>
<h2 class="font-display text-[28px]">Log in with your phone</h2>
<p class="text-[14px] text-mute">No password needed. We send a one-time code by SMS.</p>
<label class="text-[14px] text-mute" for="lp">Mobile number</label><input id="lp" name="phone" required pattern="01[3-9][0-9]{8}" placeholder="01XXXXXXXXX" class="field">
<div class="hidden grid gap-2" data-login-otp><label class="text-[14px] text-mute" for="lc">6-digit code</label><input id="lc" name="code" inputmode="numeric" maxlength="6" class="field tracking-[.4em] text-center"></div>
<p class="text-[14px] text-mute" data-login-msg></p>
<button class="btn-ink mt-1" data-login-btn>Send code</button>
</form>
<div class="rounded-2xl border border-line p-6 grid gap-3 content-start">
<h2 class="font-display text-[24px]">Quick links</h2>
<a href="{{ route('track') }}" class="text-txt">Track an order</a><a href="{{ route('wishlist') }}" class="text-txt">My wishlist</a><a href="{{ route('cart') }}" class="text-txt">My bag</a><a href="{{ route('page', 'return-refund-policy') }}" class="text-txt">Return &amp; refund policy</a><a href="{{ wa_link() }}" class="wa-link text-txt justify-self-start" target="_blank" rel="noopener"><x-icon name="wa" size="17"/>WhatsApp {{ wa_number() }}</a>
</div></div>
@endif
</section>
@endsection
