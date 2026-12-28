@extends('layouts.store', ['title' => $product->meta_title ?: $product->name_en.' | '.setting('site_name'), 'description' => $product->meta_description ?: $product->name_en.': premium '.strtolower($root->name_en).' with discreet packaging and cash on delivery in Bangladesh.', 'canonical' => route('product', $product->slug), 'ogType' => 'product', 'ogImage' => $product->img()])
@section('content')
@php($dv = $product->defaultVariant())
@php($inStock = ($dv?->available() ?? 0) > 0)
<div class="shell pt-5 text-[14px] text-mute"><a href="{{ route('home') }}" class="text-mute">Home</a> / <a href="{{ route('category', $root->slug) }}" class="text-mute">{{ $root->name_en }}</a>@if($product->category->id !== $root->id) / <a href="{{ route('category', $product->category->slug) }}" class="text-mute">{{ $product->category->name_en }}</a>@endif / {{ $product->name_en }}</div>
@php($photos = $product->images->isNotEmpty() ? $product->images : collect([(object) ['path' => $product->thumbnail ?: 'assets/img/ph-none', 'variant_id' => null, 'width' => null]]))
@php($tall = $product::isTall($photos->first()->path))
@php($variants = $product->variants->where('is_active', true))
@php($colorOf = fn ($id) => $id && $options && $options['colors'] ? explode(' / ', (string) $variants->firstWhere('id', $id)?->label_en)[0] : '')
@php($now = explode(' / ', (string) $dv?->label_en))
<section class="shell py-5 md:py-6 grid md:grid-cols-[1.1fr_1fr] gap-6 md:gap-14 items-start" data-product="{{ $product->id }}">
<div class="gal {{ $tall ? 'is-tall' : '' }}" data-gal>
<div class="gal-track no-sb" data-gal-track tabindex="0" role="group" aria-label="Product photos">
@foreach($photos as $i => $im)
<img src="{{ asset(str_contains($im->path, '.') ? $im->path : $im->path.'.webp') }}" srcset="{{ $product->srcset($im->path, (int) ($im->width ?: 1080)) }}" sizes="(min-width:1360px) 660px, (min-width:768px) 50vw, 100vw" alt="{{ $product->name_en }}{{ $colorOf($im->variant_id) ? ', '.$colorOf($im->variant_id) : '' }}{{ $i ? ', photo '.($i + 1) : '' }}" width="{{ $tall ? 1080 : 800 }}" height="{{ $tall ? 1350 : 800 }}" @if($i) loading="lazy" decoding="async" @else fetchpriority="high" @endif data-color="{{ $colorOf($im->variant_id) }}" class="{{ $tall && ! $product::isTall($im->path) ? '!object-contain' : '' }}">
@endforeach
</div>
<button class="absolute top-3 right-3 card-btn !w-11 !h-11" aria-label="Save" data-wish="{{ $product->id }}"><x-icon name="heart" size="20"/></button>
@if($photos->count() > 1)
<span class="gal-count" data-gal-count aria-hidden="true">1 / {{ $photos->count() }}</span>
<button class="gal-nav left-3" data-gal-step="-1" aria-label="Previous photo"><x-icon name="prev" size="18"/></button>
<button class="gal-nav right-3" data-gal-step="1" aria-label="Next photo"><x-icon name="next" size="18"/></button>
<div class="gal-dots" aria-hidden="true">@foreach($photos as $i => $im)<i class="{{ $i ? '' : 'on' }}"></i>@endforeach</div>
@endif
</div>
<div class="flex flex-col gap-5 md:sticky md:top-28 md:max-w-[540px] {{ $inStock ? '' : 'is-out' }}" data-buybox>
<div class="flex items-start justify-between gap-5"><h1 class="font-display text-[26px] md:text-[34px] leading-[1.15]">{{ $product->display_name }}</h1>
<div class="shrink-0 text-right text-[20px] md:text-[22px] pt-1"><span data-price>{{ tk($dv?->price) }}</span><s class="block text-mute text-[15px] {{ $dv?->compare_price > $dv?->price ? '' : 'hidden' }}" data-compare>{{ tk($dv?->compare_price) }}</s></div></div>
@if($product->rating_count)<div class="text-[14px] text-goldd -mt-2">★ {{ number_format($product->rating_avg, 1) }} <span class="text-mute">({{ $product->rating_count }} reviews)</span></div>@endif
@if($product->has_variants)
@if($options)
<div class="grid gap-5" data-options>
@if($options['colors'])
<div><div class="flex justify-between text-[14px] mb-2.5"><span class="text-mute">Colour</span><span data-color-name>{{ $now[0] }}</span></div>
<div class="flex flex-wrap gap-3" role="radiogroup" aria-label="Colour">
@foreach($options['colors'] as $name => $hex)<button type="button" role="radio" aria-checked="{{ $name === $now[0] ? 'true' : 'false' }}" aria-label="{{ $name }}" title="{{ $name }}" class="dot" data-opt-color="{{ $name }}"><span style="background:{{ $hex }}"></span></button>@endforeach
</div></div>
@endif
@if($options['sizes'])
<div><div class="flex justify-between text-[14px] mb-2.5"><span class="text-mute">Size</span>@if(str_contains((string) $product->description_en, 'Size chart'))<a href="#details" class="underline underline-offset-4">Size chart</a>@endif</div>
<div class="grid grid-cols-4 gap-2" role="radiogroup" aria-label="Size">
@foreach($options['sizes'] as $name => [$big, $small])<button type="button" role="radio" aria-checked="{{ (string) $name === end($now) ? 'true' : 'false' }}" class="size-opt {{ mb_strlen($big) > 9 ? 'col-span-2' : '' }}" data-opt-size="{{ $name }}"><b>{{ $big }}</b>@if($small)<small>{{ $small }}</small>@endif</button>@endforeach
</div></div>
@endif
</div>
@endif
<div class="{{ $options ? 'hidden' : '' }}"><span class="text-[15px]">Choose an option</span><div class="flex flex-wrap gap-2 mt-2" role="radiogroup" aria-label="Option">
@foreach($variants as $v)
<button type="button" role="radio" aria-checked="{{ $v->id === $dv->id ? 'true' : 'false' }}" data-label="{{ $v->label_en }}" data-variant="{{ $v->id }}" data-vprice="{{ tk($v->price) }}" data-vcompare="{{ $v->compare_price > $v->price ? tk($v->compare_price) : '' }}" data-vstock="{{ $v->available() }}" class="opt {{ $v->available() <= 0 ? 'opacity-40 line-through' : '' }}">{{ $v->label_en }}</button>
@endforeach
</div></div>
@endif
<p class="text-[14px] {{ ($dv?->available() ?? 0) > 0 ? 'text-leaf' : 'text-wine' }}" data-stock-note>{{ ($dv?->available() ?? 0) > 0 ? (($dv->available() <= 5) ? 'Only '.$dv->available().' left in stock' : 'In stock') : 'Out of stock' }}</p>
<div class="when-in flex items-center gap-3">
<div class="flex items-center border border-[#CFC8BD] rounded-full px-1"><button class="w-11 h-12 text-xl" data-qty="-1" aria-label="Less">−</button><input type="number" min="1" value="1" class="w-10 text-center bg-transparent" data-qty-input aria-label="Quantity"><button class="w-11 h-12 text-xl" data-qty="1" aria-label="More">+</button></div>
<button class="btn-ink flex-1 !rounded-full" data-add="{{ $dv?->id }}" data-with-qty data-main-add>Add to bag</button>
</div>
<a href="{{ route('checkout') }}" class="btn-gold when-in !rounded-full -mt-2 max-md:!hidden" data-buy="{{ $dv?->id }}" data-main-add>Buy now, pay on delivery</a>
@php($wa = setting('whatsapp_link', 'https://wa.me/8801669242140').'?text=')
<a href="{{ $wa.urlencode('Hi, I want to order: '.$product->name_en) }}" target="_blank" rel="noopener" class="when-in inline-flex items-center gap-2 text-[15px] text-txt underline underline-offset-4 decoration-gold"><x-icon name="wa" size="19"/>Order on WhatsApp</a>
<a href="{{ $wa.urlencode('Hi, when will this be back in stock? '.$product->name_en) }}" target="_blank" rel="noopener" class="when-out btn-line !rounded-full"><x-icon name="wa" size="19"/>Ask when it is back</a>
<p class="text-[17px] leading-relaxed pt-5 border-t border-line">{{ $product->short_description_en ?: 'Premium quality, chosen with care. Delivered in plain, discreet packaging with no product name on the box.' }}</p>
<ul class="text-[15px] text-mute grid gap-2.5">
<li class="flex gap-3"><x-icon name="lock" size="20" sw="1.2" class="shrink-0 text-goldd"/>Plain parcel, no product name on the box</li>
<li class="flex gap-3"><x-icon name="truck" size="20" sw="1.2" class="shrink-0 text-goldd"/>1–2 days in Dhaka, 2–4 days outside</li>
<li class="flex gap-3"><x-icon name="card" size="20" sw="1.2" class="shrink-0 text-goldd"/>Pay by cash on delivery{{ app(\App\Services\SslCommerzService::class)->enabled() ? ' or SSLCommerz' : '' }}</li></ul>
</div>
</section>
<section id="details" class="shell pt-6 pb-4 scroll-mt-28"><div class="max-w-[860px] mx-auto border-b border-line">
@if($product->description_en)<details class="fold" open><summary>Details<span aria-hidden="true"></span></summary><div class="prose-tsm">{!! $product->description_en !!}</div></details>@endif
@if($product->how_to_use_en)<details class="fold"><summary>How to use<span aria-hidden="true"></span></summary><div class="prose-tsm">{!! nl2br(e($product->how_to_use_en)) !!}</div></details>@endif
<details class="fold"><summary>Delivery and payment<span aria-hidden="true"></span></summary><div class="prose-tsm"><p>We deliver in 1–2 days in Dhaka and 2–4 days outside Dhaka. The parcel is plain, with no product name on the box.</p><p>Pay by cash on delivery{{ app(\App\Services\SslCommerzService::class)->enabled() ? ' or SSLCommerz' : '' }}.</p></div></details>
</div></section>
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
<div data-buybox class="{{ $inStock ? '' : 'is-out' }} md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-line p-3 pb-[calc(12px+env(safe-area-inset-bottom))] flex gap-2"><button class="btn-line when-in flex-1 !px-3 !rounded-full" data-add="{{ $dv?->id }}" data-with-qty data-main-add><x-icon name="bag" size="18"/>Add to bag</button><a href="{{ route('checkout') }}" class="btn-ink when-in flex-1 !px-3 !rounded-full" data-buy="{{ $dv?->id }}" data-main-add>Buy now</a><a href="{{ $wa.urlencode('Hi, when will this be back in stock? '.$product->name_en) }}" target="_blank" rel="noopener" class="when-out btn-ink flex-1 !rounded-full"><x-icon name="wa" size="19"/>Ask when it is back</a></div>
<style>@media(max-width:767px){[data-appnav]{display:none}}</style>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name_en, 'image' => $product->img(), 'sku' => $dv?->sku, 'category' => $root->name_en, 'brand' => ['@type' => 'Brand', 'name' => $product->brand?->name ?? setting('site_name')], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => (float) $dv?->price, 'availability' => $product->total_stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => route('product', $product->slug)]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
