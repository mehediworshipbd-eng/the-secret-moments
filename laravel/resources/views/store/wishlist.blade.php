@extends('layouts.store', ['title' => 'Wishlist | '.setting('site_name'), 'noindex' => true])
@section('content')
@include('store.partials.page-banner', ['banner' => \App\Services\PageBanner::forPage('wishlist'), 'title' => 'My wishlist'])
<section class="shell py-8 md:py-12">
<div class="grid grid-cols-2 md:grid-cols-4 gap-x-3 gap-y-7 md:gap-x-6 md:gap-y-10" data-wish-list></div>
</section>
@endsection
