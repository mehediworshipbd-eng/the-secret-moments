@extends('layouts.store', ['title' => 'Checkout | '.setting('site_name'), 'noindex' => true])
@php($inp = 'w-full min-h-[48px] px-4 rounded-lg border border-line bg-white focus:border-gold outline-none')
@section('content')
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<h1 class="font-serif font-semibold text-4xl mb-6">Checkout</h1>
<form class="grid md:grid-cols-[1fr_380px] gap-8 items-start" data-checkout data-otp="{{ $otpRequired ? 1 : 0 }}" data-verified-phone="{{ $verifiedPhone }}" novalidate>
<div class="grid gap-4">
<div><label for="nm" class="block text-[14px] mb-1">Full name</label><input id="nm" name="name" required autocomplete="name" value="{{ $customer?->name }}" class="{{ $inp }}"></div>
<div><label for="ph" class="block text-[14px] mb-1">Mobile number</label><input id="ph" name="phone" required type="tel" inputmode="tel" pattern="01[3-9][0-9]{8}" placeholder="01XXXXXXXXX" autocomplete="tel" value="{{ $customer?->phone }}" class="{{ $inp }}"></div>
<div class="grid grid-cols-2 gap-3">
<div><label for="ds" class="block text-[14px] mb-1">District</label><input id="ds" name="district" list="districts" autocomplete="address-level1" placeholder="Dhaka" class="{{ $inp }}"></div>
<div><label for="ar" class="block text-[14px] mb-1">Area / Thana</label><input id="ar" name="area" autocomplete="address-level2" placeholder="Mirpur" class="{{ $inp }}"></div>
</div>
<datalist id="districts">@foreach($districts as $d)<option value="{{ $d }}">@endforeach</datalist>
<div><label for="ad" class="block text-[14px] mb-1">Full address</label><textarea id="ad" name="address" required rows="3" autocomplete="street-address" placeholder="House, road, landmark" class="w-full px-4 py-3 rounded-lg border border-line bg-white focus:border-gold outline-none"></textarea></div>
<fieldset class="grid gap-2"><legend class="text-[14px] mb-1">Delivery area</legend>
@foreach($zones as $z)
<label class="flex items-center gap-3 p-3 rounded-lg border border-line bg-white"><input type="radio" name="delivery_zone_id" value="{{ $z->id }}" @checked($loop->first) class="accent-[#8A6420] w-5 h-5" data-ship="{{ (float) $z->charge }}" data-free="{{ (float) ($z->free_above ?: setting('free_delivery_above', 0)) }}">{{ $z->name_en }} <span class="text-mute text-[12px]">{{ $z->estimated_days }}</span><b class="ml-auto">{{ tk($z->charge) }}</b></label>
@endforeach
</fieldset>
<fieldset class="grid gap-2"><legend class="text-[14px] mb-1">Payment</legend>
@if($cod)<label class="flex items-center gap-3 p-3 rounded-lg border border-line bg-white"><input type="radio" name="payment_method" value="cod" checked class="accent-[#8A6420] w-5 h-5">Cash on delivery</label>@endif
@if($ssl)<label class="flex items-center gap-3 p-3 rounded-lg border border-line bg-white"><input type="radio" name="payment_method" value="sslcommerz" @checked(!$cod) class="accent-[#8A6420] w-5 h-5">Pay online (SSLCommerz: card, bKash, Nagad)</label>@endif
</fieldset>
<div><label for="nt" class="block text-[14px] mb-1">Note (optional)</label><input id="nt" name="note" maxlength="500" class="{{ $inp }}"></div>
</div>
<aside class="bg-sand rounded-2xl p-6 flex flex-col gap-3 md:sticky md:top-28">
<h2 class="font-serif text-2xl font-semibold">Order summary</h2>
<div data-summary class="grid gap-2 text-[14px]"><span class="text-mute">Loading…</span></div>
<div class="flex gap-2"><label class="flex-1 flex items-center gap-2 bg-white rounded-xl border border-line px-3 min-h-[46px] text-[14px]"><span class="text-goldd">✦</span><input name="coupon" placeholder="Promo code" aria-label="Promo code" class="flex-1 min-w-0 bg-transparent outline-none uppercase" data-coupon></label><button type="button" class="btn-ink px-4" data-coupon-apply>Apply</button></div>
<p class="text-[13px] hidden" data-coupon-msg></p>
<div class="flex justify-between text-[14px] border-t border-line pt-3"><span>Subtotal</span><span data-subtotal>৳0</span></div>
<div class="flex justify-between text-[14px] text-[#2F6B3A] hidden" data-discount-row><span>Discount</span><span data-discount></span></div>
<div class="flex justify-between text-[14px]"><span>Delivery</span><span data-shipping>৳0</span></div>
<div class="flex justify-between text-lg font-semibold"><span>Total</span><span data-total>৳0</span></div>
<div class="hidden grid gap-2 bg-white rounded-xl border border-gold p-3" data-otp-box>
<label for="otp" class="text-[14px]">Enter the 6-digit code sent to <b data-otp-phone></b></label>
<input id="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="{{ $inp }} tracking-[.4em] text-center text-lg" data-otp-input>
<p class="text-[12px] text-mute" data-otp-msg></p>
<button type="button" class="text-[13px] text-goldd text-left" data-otp-resend>Send the code again</button>
</div>
<p class="text-[13px] text-[#8A2A2A] hidden" data-error></p>
<button class="btn-gold rounded-full min-h-[52px] mt-2" data-submit>CONFIRM ORDER</button>
<p class="text-[12px] text-mute">By placing the order you confirm you are 18+ and agree to our <a href="{{ route('page', 'terms-and-conditions') }}">terms</a> and <a href="{{ route('page', 'return-refund-policy') }}">return policy</a>.</p>
</aside>
</form>
</section>
@endsection
