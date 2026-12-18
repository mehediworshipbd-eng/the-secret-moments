@extends('layouts.store', ['title' => $product->meta_title ?: $product->name_en.' | '.setting('site_name'), 'description' => $product->meta_description ?: $product->name_en.': premium '.strtolower($root->name_en).' with discreet packaging and cash on delivery in Bangladesh.', 'canonical' => route('product', $product->slug), 'ogType' => 'product', 'ogImage' => $product->img()])
@section('content')
@php($dv = $product->defaultVariant())
<div class="max-w-[1160px] mx-auto px-4 md:px-6 pt-5 text-[12px] text-mute"><a href="{{ route('home') }}" class="text-mute">Home</a> / <a href="{{ route('category', $root->slug) }}" class="text-mute">{{ $root->name_en }}</a>@if($product->category->id !== $root->id) / <a href="{{ route('category', $product->category->slug) }}" class="text-mute">{{ $product->category->name_en }}</a>@endif / {{ $product->name_en }}</div>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-6 grid md:grid-cols-2 gap-8 md:gap-12" data-product="{{ $product->id }}">
<div>
<div class="relative -mx-4 md:mx-0"><img src="{{ $product->img() }}" alt="{{ $product->name_en }}" width="800" height="800" fetchpriority="high" class="w-full aspect-square object-cover md:rounded-2xl bg-tile shadow-soft" data-main-img><button class="absolute top-3 right-3 w-11 h-11 rounded-full bg-white/90 text-goldd grid place-items-center" aria-label="Save" data-wish="{{ $product->id }}"><x-icon name="heart" size="20"/></button></div>
@if($product->images->count() > 1)
<div class="flex gap-2 mt-3 overflow-x-auto no-sb">@foreach($product->images as $im)<button type="button" class="shrink-0 w-16 h-16 rounded-lg overflow-hidden border border-line" data-thumb="{{ asset(str_contains($im->path, '.') ? $im->path : $im->path.'.webp') }}"><img src="{{ asset(str_contains($im->path, '.') ? $im->path : $im->path.'-sm.webp') }}" alt="" width="64" height="64" loading="lazy" class="w-full h-full object-cover"></button>@endforeach</div>
@endif
</div>
<div class="flex flex-col gap-4">
<span class="text-[12px] tracking-[.16em] text-[#9A7428] uppercase">{{ $product->category->name_en }}</span>
<h1 class="font-serif font-semibold text-[32px] md:text-5xl leading-tight">{{ $product->name_en }}</h1>
<div class="text-2xl font-semibold"><span data-price>{{ tk($dv?->price) }}</span><s class="text-mute text-lg ml-3 {{ $dv?->compare_price > $dv?->price ? '' : 'hidden' }}" data-compare>{{ tk($dv?->compare_price) }}</s></div>
@if($product->rating_count)<div class="text-[14px] text-goldd">★ {{ number_format($product->rating_avg, 1) }} <span class="text-mute">({{ $product->rating_count }} reviews)</span></div>@endif
<p class="text-[15px] leading-relaxed text-[#5A4632]">{{ $product->short_description_en ?: 'Premium quality, chosen with care. Delivered in plain, discreet packaging with no product name on the box.' }}</p>
@if($product->has_variants)
<div><span class="text-[13px] text-mute">Option</span><div class="flex flex-wrap gap-2 mt-2" role="radiogroup">
@foreach($product->variants->where('is_active', true) as $v)
<button type="button" role="radio" aria-checked="{{ $v->id === $dv->id ? 'true' : 'false' }}" data-variant="{{ $v->id }}" data-vprice="{{ tk($v->price) }}" data-vcompare="{{ $v->compare_price > $v->price ? tk($v->compare_price) : '' }}" data-vstock="{{ $v->available() }}" class="min-w-[56px] min-h-[42px] px-4 rounded-full border text-[14px] {{ $v->id === $dv->id ? 'bg-ink text-goldl border-ink' : 'border-line text-txt bg-white' }} {{ $v->available() <= 0 ? 'opacity-40 line-through' : '' }}">{{ $v->label_en }}</button>
@endforeach
</div></div>
@endif
<p class="text-[13px] {{ ($dv?->available() ?? 0) > 0 ? 'text-[#2F6B3A]' : 'text-[#8A2A2A]' }}" data-stock-note>{{ ($dv?->available() ?? 0) > 0 ? (($dv->available() <= 5) ? 'Only '.$dv->available().' left in stock' : 'In stock') : 'Out of stock' }}</p>
<div class="flex items-center gap-3 mt-1">
<div class="flex items-center border border-line rounded-full"><button class="w-11 h-11 text-xl" data-qty="-1" aria-label="Less">−</button><input type="number" min="1" value="1" class="w-10 text-center bg-transparent" data-qty-input aria-label="Quantity"><button class="w-11 h-11 text-xl" data-qty="1" aria-label="More">+</button></div>
<button class="btn-ink flex-1" data-add="{{ $dv?->id }}" data-with-qty data-main-add>ADD TO BAG</button>
</div>
<a href="{{ route('checkout') }}" class="btn-gold" data-buy="{{ $dv?->id }}" data-main-add>BUY NOW · CASH ON DELIVERY</a>
<a href="{{ setting('whatsapp_link', 'https://wa.me/8801669242140') }}?text={{ urlencode('Hi, I want to order: '.$product->name_en) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 min-h-[44px] rounded-full border border-[#2F6B3A] text-[#2F6B3A] text-sm"><x-icon name="wa" size="18"/>Order on WhatsApp</a>
<ul class="text-[13px] text-mute grid gap-1 mt-2"><li>✓ Discreet packaging</li><li>✓ Delivery in 1–2 days in Dhaka, 2–4 days outside</li><li>✓ Pay by cash on delivery{{ app(\App\Services\SslCommerzService::class)->enabled() ? ' or SSLCommerz' : '' }}</li></ul>
</div>
</section>
@if($product->description_en || $product->how_to_use_en)
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-4">
<div class="rounded-2xl border border-line p-5 md:p-8 prose-tsm">
<h2 class="text-xl font-semibold mb-3">Details</h2>{!! $product->description_en !!}
@if($product->how_to_use_en)<h2 class="text-xl font-semibold mt-5 mb-3">How to use</h2>{!! nl2br(e($product->how_to_use_en)) !!}@endif
</div></section>
@endif
@if($together->count() > 1)
@php($boxTotal = $together->sum(fn($x) => $x->defaultVariant()->price))
@php($boxPct = (int) setting('secret_box_discount', 10))
<section id="together" class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<div class="rounded-2xl bg-sand p-5 md:p-8 grid md:grid-cols-[1fr_320px] gap-6 items-start">
<div><span class="text-[11px] md:text-[12px] font-semibold tracking-[.2em] uppercase text-goldd">Complete the moment</span>
<h2 class="font-serif font-semibold text-3xl mb-4">Frequently bought together</h2>
<div class="grid gap-2">
@foreach($together as $t)
<label class="flex items-center gap-3 p-2 rounded-xl border border-line bg-white cursor-pointer"><input type="checkbox" checked class="w-5 h-5 accent-[#8A6420]" data-bundle="{{ $t->defaultVariant()->id }}" data-price="{{ (float) $t->defaultVariant()->price }}"><img src="{{ $t->img('sm') }}" alt="" width="56" height="56" loading="lazy" class="w-14 h-14 object-cover rounded-md"><span class="flex-1 text-[14px]">{{ $t->name_en }}</span><span class="text-[14px] font-semibold">{{ tk($t->defaultVariant()->price) }}</span></label>
@endforeach
</div></div>
<div class="bg-white rounded-xl border border-line p-5 flex flex-col gap-3">
<span class="text-[13px] text-mute">Secret Box price ({{ $boxPct }}% off when bought together)</span>
<div><span class="text-3xl font-semibold" data-bundle-price data-pct="{{ $boxPct }}">{{ tk(round($boxTotal * (100 - $boxPct) / 100)) }}</span> <s class="text-mute ml-2" data-bundle-total>{{ tk($boxTotal) }}</s></div>
<button class="btn-gold" data-add-bundle>ADD SECRET BOX TO BAG</button>
</div>
</div>
</section>
@endif
@if($related->count())
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-6"><div class="flex items-end justify-between gap-3 mb-4 md:mb-6"><div><span class="block w-8 h-[3px] rounded bg-gold mb-2"></span><h2 class="h-sec">You may also love</h2></div></div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">@foreach($related as $r)@include('store.partials.card', ['p' => $r])@endforeach</div></section>
@endif
<div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-line p-3 pb-[calc(12px+env(safe-area-inset-bottom))] flex gap-2"><button class="flex-1 min-h-[48px] rounded-full border border-ink text-ink text-[14px] font-medium flex items-center justify-center gap-2" data-add="{{ $dv?->id }}" data-with-qty data-main-add><x-icon name="bag" size="18"/>Add to Cart</button><a href="{{ route('checkout') }}" class="flex-1 min-h-[48px] rounded-full bg-ink text-goldl text-[14px] font-medium grid place-items-center" data-buy="{{ $dv?->id }}" data-main-add>Buy Now</a></div>
<style>@media(max-width:767px){[data-appnav]{display:none}}</style>
<script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name_en, 'image' => $product->img(), 'sku' => $dv?->sku, 'category' => $root->name_en, 'brand' => ['@type' => 'Brand', 'name' => $product->brand?->name ?? setting('site_name')], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => (float) $dv?->price, 'availability' => $product->total_stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => route('product', $product->slug)]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
