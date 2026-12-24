@extends('layouts.store', ['title' => $product->meta_title ?: $product->name_en.' | '.setting('site_name'), 'description' => $product->meta_description ?: $product->name_en.': premium '.strtolower($root->name_en).' with discreet packaging and cash on delivery in Bangladesh.', 'canonical' => route('product', $product->slug), 'ogType' => 'product', 'ogImage' => $product->img()])
@section('content')
@php($dv = $product->defaultVariant())
@php($inStock = ($dv?->available() ?? 0) > 0)
<div class="shell pt-5 text-[14px] text-mute"><a href="{{ route('home') }}" class="text-mute">Home</a> / <a href="{{ route('category', $root->slug) }}" class="text-mute">{{ $root->name_en }}</a>@if($product->category->id !== $root->id) / <a href="{{ route('category', $product->category->slug) }}" class="text-mute">{{ $product->category->name_en }}</a>@endif / {{ $product->name_en }}</div>
<section class="shell py-6 grid md:grid-cols-[1.15fr_1fr] gap-7 md:gap-16 items-start" data-product="{{ $product->id }}">
<div>
<div class="relative -mx-4 md:mx-0"><img src="{{ $product->img() }}" alt="{{ $product->name_en }}" width="800" height="800" fetchpriority="high" class="w-full aspect-square object-cover rounded bg-tile" data-main-img><button class="absolute top-3 right-3 card-btn !w-11 !h-11" aria-label="Save" data-wish="{{ $product->id }}"><x-icon name="heart" size="20"/></button></div>
@if($product->images->count() > 1)
<div class="flex gap-2 mt-3 overflow-x-auto no-sb">@foreach($product->images as $im)<button type="button" class="shrink-0 w-20 h-20 rounded overflow-hidden bg-tile" data-thumb="{{ asset(str_contains($im->path, '.') ? $im->path : $im->path.'.webp') }}"><img src="{{ asset(str_contains($im->path, '.') ? $im->path : $im->path.'-sm.webp') }}" alt="" width="64" height="64" loading="lazy" class="w-full h-full object-cover"></button>@endforeach</div>
@endif
</div>
<div class="flex flex-col gap-5 md:sticky md:top-32 md:max-w-[520px] {{ $inStock ? '' : 'is-out' }}" data-buybox>
<h1 class="font-display text-[32px] md:text-[44px] leading-[1.12]">{{ $product->display_name }}</h1>
<div class="text-[24px] -mt-2"><span data-price>{{ tk($dv?->price) }}</span><s class="text-mute text-lg ml-3 {{ $dv?->compare_price > $dv?->price ? '' : 'hidden' }}" data-compare>{{ tk($dv?->compare_price) }}</s></div>
@if($product->rating_count)<div class="text-[14px] text-goldd">★ {{ number_format($product->rating_avg, 1) }} <span class="text-mute">({{ $product->rating_count }} reviews)</span></div>@endif
<p class="text-[16px] leading-relaxed text-[#3D3630]">{{ $product->short_description_en ?: 'Premium quality, chosen with care. Delivered in plain, discreet packaging with no product name on the box.' }}</p>
@if($product->has_variants)
<div><span class="text-[15px]">Choose an option</span><div class="flex flex-wrap gap-2 mt-2" role="radiogroup">
@foreach($product->variants->where('is_active', true) as $v)
<button type="button" role="radio" aria-checked="{{ $v->id === $dv->id ? 'true' : 'false' }}" data-variant="{{ $v->id }}" data-vprice="{{ tk($v->price) }}" data-vcompare="{{ $v->compare_price > $v->price ? tk($v->compare_price) : '' }}" data-vstock="{{ $v->available() }}" class="opt {{ $v->available() <= 0 ? 'opacity-40 line-through' : '' }}">{{ $v->label_en }}</button>
@endforeach
</div></div>
@endif
<p class="text-[14px] {{ ($dv?->available() ?? 0) > 0 ? 'text-leaf' : 'text-wine' }}" data-stock-note>{{ ($dv?->available() ?? 0) > 0 ? (($dv->available() <= 5) ? 'Only '.$dv->available().' left in stock' : 'In stock') : 'Out of stock' }}</p>
<div class="when-in flex items-center gap-3">
<div class="flex items-center border border-[#CFC8BD] rounded"><button class="w-11 h-12 text-xl" data-qty="-1" aria-label="Less">−</button><input type="number" min="1" value="1" class="w-10 text-center bg-transparent" data-qty-input aria-label="Quantity"><button class="w-11 h-12 text-xl" data-qty="1" aria-label="More">+</button></div>
<button class="btn-ink flex-1" data-add="{{ $dv?->id }}" data-with-qty data-main-add>Add to bag</button>
</div>
<a href="{{ route('checkout') }}" class="btn-gold when-in -mt-2 max-md:!hidden" data-buy="{{ $dv?->id }}" data-main-add>Buy now, pay on delivery</a>
@php($wa = setting('whatsapp_link', 'https://wa.me/8801669242140').'?text=')
<a href="{{ $wa.urlencode('Hi, I want to order: '.$product->name_en) }}" target="_blank" rel="noopener" class="when-in inline-flex items-center gap-2 text-[15px] text-txt underline underline-offset-4 decoration-gold"><x-icon name="wa" size="19"/>Order on WhatsApp</a>
<a href="{{ $wa.urlencode('Hi, when will this be back in stock? '.$product->name_en) }}" target="_blank" rel="noopener" class="when-out btn-line"><x-icon name="wa" size="19"/>Ask when it is back</a>
<ul class="text-[15px] text-mute grid gap-2.5 pt-5 border-t border-line">
<li class="flex gap-3"><x-icon name="lock" size="20" sw="1.2" class="shrink-0 text-goldd"/>Plain parcel, no product name on the box</li>
<li class="flex gap-3"><x-icon name="truck" size="20" sw="1.2" class="shrink-0 text-goldd"/>1–2 days in Dhaka, 2–4 days outside</li>
<li class="flex gap-3"><x-icon name="card" size="20" sw="1.2" class="shrink-0 text-goldd"/>Pay by cash on delivery{{ app(\App\Services\SslCommerzService::class)->enabled() ? ' or SSLCommerz' : '' }}</li></ul>
</div>
</section>
@if($product->description_en || $product->how_to_use_en)
<section class="shell py-4">
<div class="border-t border-line pt-8 md:pt-12 md:grid md:grid-cols-[1fr_2.6fr] gap-10"><h2 class="h-sec mb-3">Details</h2><div class="prose-tsm [&>:first-child]:mt-0">{!! $product->description_en !!}
@if($product->how_to_use_en)<h2>How to use</h2>{!! nl2br(e($product->how_to_use_en)) !!}@endif
</div></div></section>
@endif
@if($together->count() > 1)
@php($boxTotal = $together->sum(fn($x) => $x->defaultVariant()->price))
@php($boxPct = (int) setting('secret_box_discount', 10))
<section id="together" class="shell py-8">
<div class="rounded bg-ink text-white p-5 md:p-12 grid md:grid-cols-[1fr_340px] gap-8 md:gap-16 items-center">
<div><h2 class="font-display text-[30px] md:text-[42px] leading-tight text-goldl mb-6">Make it a Secret Box</h2>
<div class="grid divide-y divide-white/15 border-y border-white/15">
@foreach($together as $t)
<label class="flex items-center gap-4 py-3 cursor-pointer"><input type="checkbox" checked class="w-5 h-5 accent-[#C6A15B]" data-bundle="{{ $t->defaultVariant()->id }}" data-price="{{ (float) $t->defaultVariant()->price }}"><img src="{{ $t->img('sm') }}" alt="" width="56" height="56" loading="lazy" class="w-16 h-16 object-cover rounded bg-tile"><span class="flex-1 text-[16px]">{{ $t->display_name }}</span><span class="text-[16px]">{{ tk($t->defaultVariant()->price) }}</span></label>
@endforeach
</div></div>
<div class="flex flex-col gap-3">
<span class="text-[16px] text-white/70">Buy these together and save {{ $boxPct }}%</span>
<div><span class="text-[36px]" data-bundle-price data-pct="{{ $boxPct }}">{{ tk(round($boxTotal * (100 - $boxPct) / 100)) }}</span> <s class="text-white/60 ml-2" data-bundle-total>{{ tk($boxTotal) }}</s></div>
<button class="btn-gold" data-add-bundle>Add Secret Box to bag</button>
</div>
</div>
</section>
@endif
@if($related->count())
<section class="shell pt-10 md:pt-16"><h2 class="h-sec mb-6 md:mb-8">You may also love</h2>
<div class="grid grid-cols-2 md:grid-cols-4 gap-x-3 gap-y-7 md:gap-x-6 md:gap-y-10">@foreach($related as $r)@include('store.partials.card', ['p' => $r])@endforeach</div></section>
@endif
<div data-buybox class="{{ $inStock ? '' : 'is-out' }} md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-line p-3 pb-[calc(12px+env(safe-area-inset-bottom))] flex gap-2"><button class="btn-line when-in flex-1 !px-3" data-add="{{ $dv?->id }}" data-with-qty data-main-add><x-icon name="bag" size="18"/>Add to bag</button><a href="{{ route('checkout') }}" class="btn-ink when-in flex-1 !px-3" data-buy="{{ $dv?->id }}" data-main-add>Buy now</a><a href="{{ $wa.urlencode('Hi, when will this be back in stock? '.$product->name_en) }}" target="_blank" rel="noopener" class="when-out btn-ink flex-1"><x-icon name="wa" size="19"/>Ask when it is back</a></div>
<style>@media(max-width:767px){[data-appnav]{display:none}}</style>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name_en, 'image' => $product->img(), 'sku' => $dv?->sku, 'category' => $root->name_en, 'brand' => ['@type' => 'Brand', 'name' => $product->brand?->name ?? setting('site_name')], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => (float) $dv?->price, 'availability' => $product->total_stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => route('product', $product->slug)]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
