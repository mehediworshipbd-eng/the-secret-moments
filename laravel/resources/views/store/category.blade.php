@extends('layouts.store', ['title' => ($category->meta_title ?: $category->name_en.' | '.setting('site_name')), 'description' => $category->meta_description ?: 'Shop '.$category->name_en.' at '.setting('site_name').': premium quality, discreet packaging, cash on delivery in Bangladesh.', 'canonical' => route('category', $category->slug), 'noindex' => request()->hasAny(array_merge(['sort', 'page'], \App\Services\ProductFilter::KEYS))])
@section('content')
<section class="bg-ink text-white">
<div class="shell relative flex items-stretch min-h-[150px] md:min-h-[260px]">
<div class="flex flex-col justify-center py-7 w-[60%]"><nav class="text-[14px] text-white/60 mb-2" aria-label="Breadcrumb"><a href="{{ route('home') }}" class="text-white/60 hover:text-goldl">Home</a>@foreach($crumbs as $c) / <a href="{{ route('category', $c->slug) }}" class="text-white/60 hover:text-goldl">{{ $c->name_en }}</a>@endforeach</nav>
<h1 class="h-page text-goldl">{{ $category->name_en }}</h1></div>
<img src="{{ $category->image_url }}" alt="" width="480" height="480" class="absolute right-0 md:right-8 inset-y-0 h-full w-[36%] md:w-[420px] object-cover">
</div>
</section>
@include('store.partials.listing', ['reset' => route('category', $category->slug)])
@endsection
