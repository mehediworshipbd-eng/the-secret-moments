{{-- black box with photo + section name. $mode 'row' = wide strip, 'box' = tall block inside .lead-grid (strip on phones) --}}
<a href="{{ $href }}" class="lead {{ ($mode ?? 'row') === 'row' ? 'lead-row mb-5 md:mb-8' : '' }}">
<span class="lead-txt order-1 md:order-none"><span class="lead-title">{{ $title }}</span>@if($eyebrow)<span class="lead-sub">{{ $eyebrow }}</span>@endif</span>
<img src="{{ $img }}" alt="" width="800" height="800" loading="lazy" decoding="async" class="lead-img order-2 md:order-none">
</a>
