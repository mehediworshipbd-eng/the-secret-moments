@extends('layouts.store', ['title' => 'Wishlist | '.setting('site_name'), 'noindex' => true])
@section('content')
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8 md:py-12">
<h1 class="text-3xl md:text-4xl font-semibold mb-5">My wishlist</h1>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6" data-wish-list></div>
</section>
@endsection
