{{-- slim section banner: name on black, photo on the right. The whole banner is the link. --}}
<a href="{{ $href }}" class="lead">
<span class="lead-txt"><span class="lead-title">{{ $title }}</span>@if($eyebrow)<span class="lead-sub">{{ $eyebrow }}</span>@endif</span>
<img src="{{ $img }}" alt="" width="800" height="800" loading="lazy" decoding="async" class="lead-img" style="object-position:50% {{ $focus ?? 40 }}%">
</a>
