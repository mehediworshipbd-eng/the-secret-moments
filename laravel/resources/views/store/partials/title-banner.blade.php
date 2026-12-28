{{-- section banner; the whole banner is the link. Full: a ready-made image that already has the name on it. Otherwise: name on black, photo on the right. --}}
@if(! empty($full))
<a href="{{ $href }}" class="lead-full">
<img src="{{ $img }}" @if($full['srcset']) srcset="{{ $full['srcset'] }}" sizes="(min-width: 1360px) 1296px, 100vw" @endif alt="{{ $title }}" width="{{ $full['w'] }}" height="{{ $full['h'] }}" loading="lazy" decoding="async">
</a>
@else
<a href="{{ $href }}" class="lead">
<span class="lead-txt"><span class="lead-title">{{ $title }}</span>@if($eyebrow)<span class="lead-sub">{{ $eyebrow }}</span>@endif</span>
<img src="{{ $img }}" alt="" width="800" height="800" loading="lazy" decoding="async" class="lead-img" style="object-position:50% {{ $focus ?? 40 }}%">
</a>
@endif
