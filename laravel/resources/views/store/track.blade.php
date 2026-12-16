@extends('layouts.store', ['title' => 'Track order | '.setting('site_name'), 'noindex' => true])
@section('content')
<section class="max-w-[1000px] mx-auto px-4 md:px-6 py-8 md:py-12 grid md:grid-cols-2 gap-6 items-start">
<form method="get" action="{{ route('track') }}" class="bg-sand rounded-2xl p-6 grid gap-3">
<h1 class="text-2xl font-semibold">Track your order</h1>
<label class="text-[13px] text-mute" for="to">Order number</label><input id="to" name="order" required value="{{ request('order') }}" placeholder="TSM2612160001" class="min-h-[48px] px-4 rounded-xl border border-line bg-white uppercase">
<label class="text-[13px] text-mute" for="tp">Phone number used for the order</label><input id="tp" name="phone" required value="{{ request('phone') }}" pattern="01[0-9]{9}" placeholder="01XXXXXXXXX" class="min-h-[48px] px-4 rounded-xl border border-line bg-white">
<button class="btn-ink mt-1">Track</button>
</form>
<div>
@if($order)
<div class="rounded-2xl border border-line p-6">
<div class="flex justify-between items-start gap-3"><div><div class="text-[13px] text-mute">Order</div><div class="text-xl font-semibold">{{ $order->order_number }}</div></div><span class="px-3 py-1 rounded-full bg-ink text-goldl text-[13px]">{{ $order->statusLabel() }}</span></div>
@php($steps = ['pending' => 'Order placed', 'confirmed' => 'Confirmed', 'shipped' => 'With courier', 'delivered' => 'Delivered'])
@php($rank = ['pending' => 0, 'on_hold' => 0, 'confirmed' => 1, 'processing' => 1, 'shipped' => 2, 'delivered' => 3, 'returned' => 3, 'cancelled' => -1])
@if($order->status === 'cancelled')<p class="mt-4 text-[#8A2A2A]">This order was cancelled.</p>
@else
<ol class="mt-5 grid gap-3">@foreach(array_values($steps) as $k => $label)<li class="flex items-center gap-3"><span class="w-7 h-7 rounded-full grid place-items-center text-[12px] {{ $k <= ($rank[$order->status] ?? 0) ? 'bg-gold text-[#1A1008]' : 'bg-sand text-mute' }}">{{ $k <= ($rank[$order->status] ?? 0) ? '✓' : $k + 1 }}</span><span class="{{ $k <= ($rank[$order->status] ?? 0) ? 'text-txt font-medium' : 'text-mute' }}">{{ $label }}</span></li>@endforeach</ol>
@endif
@if($order->activeShipment)<p class="mt-4 text-[14px]">Courier: <b>{{ $order->activeShipment->courier->name }}</b>@if($order->activeShipment->tracking_code) · Tracking <b>{{ $order->activeShipment->tracking_code }}</b>@endif</p>@endif
<div class="mt-4 text-[14px] text-mute">Amount to pay on delivery: <b class="text-txt">{{ tk($order->due_amount) }}</b></div>
<div class="mt-4 border-t border-line pt-3 grid gap-1 text-[13px] text-mute">@foreach($order->histories->where('is_customer_visible', true) as $h)<div>{{ $h->created_at->timezone('Asia/Dhaka')->format('j M, g:i A') }} · {{ \App\Models\Order::STATUSES[$h->to_status] ?? $h->to_status }}</div>@endforeach</div>
</div>
@elseif(request()->filled('order'))
<div class="rounded-2xl border border-line p-6 text-[#8A2A2A]">We could not find an order with that number and phone. Please check and try again, or call {{ setting('contact_phone') }}.</div>
@else
<div class="rounded-2xl border border-line p-6 text-mute text-[14px]">Enter your order number (from the SMS or thank-you page) and the phone number you used. Live courier updates from Steadfast, Pathao and RedX show here.</div>
@endif
</div>
</section>
@endsection
