@extends('layouts.store', ['title' => 'Thank you | '.setting('site_name'), 'noindex' => true])
@section('content')
<section class="max-w-[720px] mx-auto px-4 md:px-6 py-12 text-center" data-clear-cart="{{ $clear ? 1 : 0 }}">
<div class="mx-auto w-20 h-20 rounded-full bg-ink text-goldl grid place-items-center text-3xl">✓</div>
<h1 class="h-page mt-4">Thank you, {{ explode(' ', $order->name)[0] }}!</h1>
<p class="text-mute mt-2">Your order <b class="text-txt">{{ $order->order_number }}</b> has been placed. We will call {{ $order->phone }} to confirm it soon.</p>
@if($order->payment_method === 'sslcommerz')<p class="mt-2 text-[14px] {{ $order->payment_status === 'paid' ? 'text-leaf' : 'text-wine' }}">Payment: {{ $order->payment_status === 'paid' ? 'Paid online ✓' : 'Not paid yet. We will contact you, or you can pay cash on delivery.' }}</p>@endif
<div class="text-left bg-sand rounded-2xl p-5 mt-6 grid gap-2 text-[14px]">
@foreach($order->items as $i)<div class="flex justify-between gap-3"><span>{{ $i->product_name }}@if($i->variant_label) ({{ $i->variant_label }})@endif × {{ $i->quantity }}</span><span>{{ tk($i->line_total) }}</span></div>@endforeach
<div class="flex justify-between border-t border-line pt-2"><span>Subtotal</span><span>{{ tk($order->subtotal) }}</span></div>
@if($order->discount_total > 0)<div class="flex justify-between text-leaf"><span>Discount</span><span>−{{ tk($order->discount_total) }}</span></div>@endif
<div class="flex justify-between"><span>Delivery</span><span>{{ tk($order->delivery_charge) }}</span></div>
<div class="flex justify-between font-semibold text-lg"><span>{{ $order->due_amount > 0 ? 'Pay on delivery' : 'Total paid' }}</span><span>{{ tk($order->due_amount > 0 ? $order->due_amount : $order->total) }}</span></div>
</div>
<div class="mt-6 flex flex-wrap gap-3 justify-center"><a href="{{ route('track', ['order' => $order->order_number, 'phone' => $order->phone]) }}" class="btn-ink">Track order</a><a href="{{ route('home') }}" class="btn-gold">Continue shopping</a></div>
<p class="text-[14px] text-mute mt-6">Your parcel comes in plain, discreet packaging. Questions? WhatsApp us: <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="wa-link text-txt"><x-icon name="wa" size="16"/>{{ wa_number() }}</a></p>
</section>
@endsection
