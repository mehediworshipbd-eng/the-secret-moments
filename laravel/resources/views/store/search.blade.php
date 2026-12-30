@extends('layouts.store', ['title' => ($q ? $q.' | Search' : 'Search').' | '.setting('site_name'), 'noindex' => true])
@section('content')
@include('store.partials.page-banner', ['banner' => \App\Services\PageBanner::forPage('search'), 'title' => request('flash') ? 'Flash sale' : 'Search'])
<section class="shell pt-8 md:pt-12">
<form action="{{ route('search') }}" method="get" role="search" class="flex gap-2 max-w-xl"><label for="sq" class="sr-only">Search</label>
<input id="sq" name="q" type="search" value="{{ $q }}" placeholder="Search condoms, lingerie, perfume…" class="flex-1 min-w-0 field">
<button class="btn-ink">Search</button></form>
<p class="text-mute text-[14px] mt-4">{{ $q ? $products->total().' result'.($products->total() === 1 ? '' : 's').' for "'.$q.'"' : 'All products' }}</p>
</section>
@include('store.partials.listing', ['reset' => route('search'), 'keep' => array_filter(['q' => $q, 'flash' => request()->boolean('flash') ? 1 : null])])
@endsection
