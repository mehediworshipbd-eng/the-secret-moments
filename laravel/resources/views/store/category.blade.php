@extends('layouts.store', ['title' => ($category->meta_title ?: $category->name_en.' | '.setting('site_name')), 'description' => $category->meta_description ?: 'Shop '.$category->name_en.' at '.setting('site_name').': premium quality, discreet packaging, cash on delivery in Bangladesh.', 'canonical' => route('category', $category->slug), 'noindex' => request()->hasAny(['sort', 'page'])])
@section('content')
<section class="bg-gradient-to-b from-cream to-white">
<div class="max-w-[1160px] mx-auto px-4 md:px-6 pt-8 pb-6 flex items-center gap-5">
<img src="{{ $category->image_url }}" alt="" width="80" height="80" class="shrink-0 w-16 h-16 md:w-20 md:h-20 rounded-2xl object-cover border border-gold">
<div><nav class="text-[12px] text-mute mb-1" aria-label="Breadcrumb"><a href="{{ route('home') }}" class="text-mute">Home</a>@foreach($crumbs as $c) / <a href="{{ route('category', $c->slug) }}" class="text-mute">{{ $c->name_en }}</a>@endforeach / {{ $category->name_en }}</nav>
<h1 class="font-serif font-semibold text-4xl md:text-5xl">{{ $category->name_en }}</h1></div>
</div>
@if($groups->count() && $groups->contains(fn($g) => $g->children->count()))
<div class="max-w-[1160px] mx-auto px-4 md:px-6 pb-2 grid grid-cols-2 md:grid-cols-5 gap-x-6 gap-y-4">
@foreach($groups as $g)<div><a href="{{ route('category', $g->slug) }}" class="block text-[12px] font-semibold tracking-[.12em] uppercase text-goldd mb-1">{{ $g->name_en }}</a>@foreach($g->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-0.5 text-[13px] text-txt">{{ $s->name_en }}</a>@endforeach</div>@endforeach
</div>
@endif
</section>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<div class="flex justify-between items-center mb-3 text-[13px] text-mute"><span>{{ $products->total() }} products</span>
<form method="get"><label for="sort" class="sr-only">Sort</label><select id="sort" name="sort" onchange="this.form.submit()" class="bg-white border border-line rounded-full px-3 py-2 text-txt">
@foreach(['new' => 'Newest', 'popular' => 'Best selling', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'] as $k => $v)<option value="{{ $k }}" @selected(request('sort', 'new') === $k)>{{ $v }}</option>@endforeach
</select></form></div>
@include('store.partials.grid', ['products' => $products, 'capsules' => $capsules, 'lazyFrom' => 4])
<div class="mt-8">{{ $products->withQueryString()->links('store.partials.pagination') }}</div>
</section>
@endsection
