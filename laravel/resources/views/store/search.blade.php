@extends('layouts.store', ['title' => ($q ? $q.' | Search' : 'Search').' | '.setting('site_name'), 'noindex' => true])
@section('content')
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8 md:py-12">
<h1 class="text-3xl md:text-4xl font-semibold mb-5">{{ request('flash') ? 'Flash sale' : 'Search' }}</h1>
<form action="{{ route('search') }}" method="get" role="search" class="flex gap-2 max-w-xl"><label for="sq" class="sr-only">Search</label>
<input id="sq" name="q" type="search" value="{{ $q }}" placeholder="Search condoms, lingerie, perfume…" class="flex-1 min-w-0 min-h-[48px] px-5 rounded-full border border-line bg-white outline-none focus:border-gold">
<button class="btn-ink">Search</button></form>
<p class="text-mute text-[14px] mt-4">{{ $q ? $products->total().' result'.($products->total() === 1 ? '' : 's').' for "'.$q.'"' : 'All products' }}</p>
<div class="mt-5">@include('store.partials.grid', ['products' => $products])</div>
<div class="mt-8">{{ $products->withQueryString()->links('store.partials.pagination') }}</div>
</section>
@endsection
