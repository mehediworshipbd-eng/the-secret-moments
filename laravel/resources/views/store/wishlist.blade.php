@extends('layouts.store', ['title' => 'Wishlist | '.setting('site_name'), 'noindex' => true])
@section('content')
<section class="shell py-8 md:py-12">
<h1 class="h-page mb-5">My wishlist</h1>
<div class="grid grid-cols-2 md:grid-cols-4 gap-x-3 gap-y-7 md:gap-x-6 md:gap-y-10" data-wish-list></div>
</section>
@endsection
