@extends('layouts.store', ['title' => ($category->meta_title ?: $category->name_en.' | '.setting('site_name')), 'description' => $category->meta_description ?: 'Shop '.$category->name_en.' at '.setting('site_name').': premium quality, discreet packaging, cash on delivery in Bangladesh.', 'canonical' => route('category', $category->slug), 'noindex' => request()->hasAny(['sort', 'page'])])
@section('content')
<section class="bg-ink text-white">
<div class="shell relative flex items-stretch min-h-[150px] md:min-h-[260px]">
<div class="flex flex-col justify-center py-7 w-[60%]"><nav class="text-[14px] text-white/60 mb-2" aria-label="Breadcrumb"><a href="{{ route('home') }}" class="text-white/60 hover:text-goldl">Home</a>@foreach($crumbs as $c) / <a href="{{ route('category', $c->slug) }}" class="text-white/60 hover:text-goldl">{{ $c->name_en }}</a>@endforeach</nav>
<h1 class="h-page text-goldl">{{ $category->name_en }}</h1></div>
<img src="{{ $category->image_url }}" alt="" width="480" height="480" class="absolute right-0 md:right-8 inset-y-0 h-full w-[36%] md:w-[420px] object-cover">
</div>
</section>
@if($groups->count() && $groups->contains(fn($g) => $g->children->count()))
<details class="group border-b border-line"><summary class="shell flex items-center justify-between min-h-[56px] cursor-pointer text-[16px]">Browse all sub-categories<span class="text-2xl font-light transition-transform group-open:rotate-45" aria-hidden="true">+</span></summary>
<div class="shell pt-3 pb-10 grid grid-cols-2 md:grid-cols-5 gap-x-6 gap-y-8">
@foreach($groups as $g)<div><a href="{{ route('category', $g->slug) }}" class="block font-display text-[18px] text-txt mb-1">{{ $g->name_en }}</a>@foreach($g->children as $s)<a href="{{ route('category', $s->slug) }}" class="block py-1 text-[15px] text-mute">{{ $s->name_en }}</a>@endforeach</div>@endforeach
</div></details>
@endif
<section class="shell py-6 md:py-10">
<div class="flex justify-between items-center mb-3 text-[15px] text-mute"><span>{{ $products->total() }} products</span>
<form method="get"><label for="sort" class="sr-only">Sort</label><select id="sort" name="sort" onchange="this.form.submit()" class="bg-white border border-[#CFC8BD] rounded px-3 min-h-[44px] text-txt">
@foreach(['new' => 'Newest', 'popular' => 'Best selling', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'] as $k => $v)<option value="{{ $k }}" @selected(request('sort', 'new') === $k)>{{ $v }}</option>@endforeach
</select></form></div>
@include('store.partials.grid', ['products' => $products, 'capsules' => $capsules, 'lazyFrom' => 4])
<div class="mt-12">{{ $products->withQueryString()->links('store.partials.pagination') }}</div>
</section>
@endsection
