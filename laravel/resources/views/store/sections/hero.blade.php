@if($banners->count())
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
