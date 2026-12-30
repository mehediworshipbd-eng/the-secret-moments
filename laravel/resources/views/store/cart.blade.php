@extends('layouts.store', ['title' => 'Your bag | '.setting('site_name'), 'noindex' => true])
@section('content')
@include('store.partials.page-banner', ['banner' => \App\Services\PageBanner::forPage('bag'), 'title' => 'Your bag'])
<section class="shell py-8" data-cart-page>
<div class="grid md:grid-cols-[1fr_340px] gap-8 items-start">
<div data-cart-list class="grid gap-3"><div class="p-10 text-center text-mute">Loading…</div></div>
<aside class="bg-sand rounded-2xl p-6 flex flex-col gap-3 md:sticky md:top-28">
<div class="flex justify-between text-[15px]"><span>Subtotal</span><b data-subtotal>৳0</b></div>
<div class="flex justify-between text-[14px] text-leaf hidden" data-box-row><span>Secret Box savings</span><span data-box-discount></span></div>
<div class="flex justify-between text-[14px] text-mute"><span>Delivery</span><span>Calculated at checkout</span></div>
<a href="{{ route('checkout') }}" class="btn-gold mt-2">Checkout</a>
<a href="{{ route('home') }}" class="text-center text-[14px]">Continue shopping</a>
</aside>
</div>
</section>
<section class="shell py-6 hidden" data-cart-suggest-wrap><div class="flex items-end justify-between gap-3 mb-4 md:mb-6"><div><h2 class="h-sec">Complete the moment</h2></div></div><div class="grid grid-cols-2 md:grid-cols-4 gap-x-3 gap-y-7 md:gap-x-6 md:gap-y-10" data-cart-suggest></div></section>
@endsection
