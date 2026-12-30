{{-- slim banner under the header. $banner: PageBanner, $title: page name, $crumbs: optional [name => link], $tag: h1 unless the page has its own --}}
@php([$c1, $c2, $ink, $pattern] = $banner['colors'])
@if($banner['own'])
<section class="pb is-own"><h1 class="sr-only">{{ $title }}</h1><img src="{{ $banner['own'] }}" alt="" width="1920" height="130" class="pb-own" fetchpriority="high"></section>
@else
<section class="pb pb-{{ $pattern }}" style="--c1:{{ $c1 }};--c2:{{ $c2 }};--ink:{{ $ink }}">
<div class="shell pb-in">
<div class="pb-txt"><nav class="pb-crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}" @class(['max-md:!hidden' => count($crumbs ?? []) > 1])>Home</a>@foreach($crumbs ?? [] as $name => $link)<span aria-hidden="true" @class(['max-md:!hidden' => count($crumbs) > 1])>/</span><a href="{{ $link }}" @class(['max-md:!hidden' => ! $loop->last])>{{ $name }}</a>@endforeach</nav>
<{{ $tag ?? 'h1' }} class="pb-title">{{ $title }}</{{ $tag ?? 'h1' }}></div>
@if($banner['img'])
<picture class="pb-pic"><source media="(min-width: 768px)" srcset="{{ $banner['img'][0] }}" width="{{ $banner['img'][1] }}" height="130"><img src="{{ $banner['sm'][0] }}" alt="" width="{{ $banner['sm'][1] }}" height="130" fetchpriority="high"></picture>
@endif
</div>
</section>
@endif
