@extends('layouts.store', ['title' => setting('seo_meta_title', setting('site_name').' | Sexual wellness, intimates & beauty in Bangladesh'), 'canonical' => route('home')])
@section('content')
<h1 class="sr-only">{{ setting('site_name') }}: condoms, lubricants, intimate care, lingerie, cosmetics, jewelry and pet food in Bangladesh</h1>
@foreach($blocks as $blk)
@if($preview)<div data-hs="{{ $blk['uid'] }}" class="hs-block{{ $blk['active'] ? '' : ' hs-off' }}">@endif
@if($blk['type'] === 'hero')
@if($blk['empty'])
@if($preview)<div class="hs-empty">Hero slider: no active banners. Add them in Dashboard &gt; Banners.</div>@endif
@else
@php($banners = $blk['banners'])
@php($n = $banners->count())
@php($order = $n > 1 ? array_merge([[$n - 1, true]], array_map(fn($i) => [$i, false], range(0, $n - 1)), [[0, true]]) : [[0, false]])
<section class="relative" aria-roledescription="carousel" aria-label="Featured" data-slider>
<div class="flex overflow-x-auto snap-x snap-mandatory no-sb" data-track>
@foreach($order as $k => [$i, $clone])
@php($b = $banners[$i])
<a href="{{ $b->link_url ?: '#' }}" class="shrink-0 snap-center w-full block overflow-hidden" data-s @if($clone) aria-hidden="true" tabindex="-1" data-clone @else role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ $n }}" @endif>
<img src="{{ asset($b->image_desktop) }}" srcset="{{ asset($b->image_mobile ?: $b->image_desktop) }} 1000w, {{ asset($b->image_desktop) }} 1672w" sizes="100vw" alt="{{ $clone ? '' : $b->title }}" width="1672" height="941" @if($k === ($n > 1 ? 1 : 0)) fetchpriority="high" @else loading="lazy" decoding="async" @endif class="w-full aspect-[2.2/1] md:aspect-auto md:h-[calc(100svh-126px)] md:min-h-[480px] object-cover object-[50%_35%] md:object-[50%_45%]"></a>
@endforeach
</div>
@if($n > 1)
<button class="absolute top-1/2 -translate-y-1/2 left-2 md:left-5 w-8 h-8 md:w-11 md:h-11 rounded-full bg-white/85 text-txt hidden md:grid place-items-center shadow-soft z-10" aria-label="Previous slide" data-slide="-1"><x-icon name="prev" size="18"/></button>
<button class="absolute top-1/2 -translate-y-1/2 right-2 md:right-5 w-8 h-8 md:w-11 md:h-11 rounded-full bg-white/85 text-txt hidden md:grid place-items-center shadow-soft z-10" aria-label="Next slide" data-slide="1"><x-icon name="next" size="18"/></button>
<div class="absolute bottom-2 md:bottom-4 inset-x-0 flex justify-center gap-2">
@for($i = 0; $i < $n; $i++)<button class="relative h-2 rounded-full transition-all after:absolute after:-inset-3 after:content-[''] {{ $i === 0 ? 'w-6 bg-goldd' : 'w-2 bg-[#CDAE6E]' }}" aria-label="Slide {{ $i + 1 }}" data-dot="{{ $i }}"></button>@endfor
</div>
@endif
</section>
@endif
@elseif($blk['type'] === 'info')
<section class="max-w-[1160px] mx-auto px-4 md:px-6 pt-4">
<div class="relative overflow-hidden rounded-2xl bg-ink text-[#F5ECD9] flex items-center gap-4 p-5 md:p-8">
<svg aria-hidden="true" width="64" height="72" viewBox="0 0 64 72" class="shrink-0"><defs><linearGradient id="gdb{{ $loop->index }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#B27E2B"/><stop offset=".5" stop-color="#F9E380"/><stop offset="1" stop-color="#996B28"/></linearGradient></defs><path d="M32 3l26 9v22c0 18-12 30-26 35C18 64 6 52 6 34V12z" fill="none" stroke="url(#gdb{{ $loop->index }})" stroke-width="2.5"/><rect x="21" y="33" width="22" height="17" rx="3" fill="url(#gdb{{ $loop->index }})"/><path d="M25 33v-5a7 7 0 0 1 14 0v5" fill="none" stroke="url(#gdb{{ $loop->index }})" stroke-width="2.5"/></svg>
<div class="flex-1"><h2 class="font-serif text-[24px] md:text-3xl font-semibold text-goldl leading-tight" @if($preview) data-live="title" @endif>{{ $blk['title'] }}</h2><p class="text-[13px] md:text-[15px] text-[#D9C08A]" @if($preview) data-live="text" @endif>{{ $blk['text'] }}</p></div>
</div>
</section>
@else
<section class="max-w-[1160px] mx-auto px-3 md:px-6 py-3 md:py-5">
@include('store.partials.title-banner', ['title' => $blk['title'], 'eyebrow' => $blk['eyebrow'], 'img' => $blk['img'], 'href' => $blk['href'], 'live' => $preview && $blk['type'] === 'products'])
@if($blk['empty'])
<div class="hs-empty">{{ $blk['type'] === 'flash_sale' ? 'No flash sale is running right now, so this section is hidden on the live site.' : 'No products match this section yet, so it is hidden on the live site.' }}</div>
@else
@include('store.partials.grid', ['products' => $blk['products'], 'lazyFrom' => $loop->index < 3 ? 2 : 0])
@endif
</section>
@endif
@if($preview)</div>@endif
@endforeach

<script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'OnlineStore', 'name' => setting('site_name'), 'url' => url('/'), 'logo' => asset('assets/img/logo.svg'), 'telephone' => '+88'.setting('contact_phone'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => route('search').'?q={q}', 'query-input' => 'required name=q']], JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
