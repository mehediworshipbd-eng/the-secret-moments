@php($box = ($s['layout'] ?? 'grid') !== 'slider' && $products->count() >= 4)
<section class="shell pt-10 md:pt-20 {{ !empty($flip) ? 'flip' : '' }}">
@if($box)
<div class="lead-grid">
@include('store.partials.title-banner', $banner + ['mode' => 'box'])
@foreach($products as $i => $p)
@include('store.partials.card', ['p' => $p, 'lazy' => $i >= ($lazyFrom ?? 0)])
@endforeach
</div>
@else
@include('store.partials.title-banner', $banner)
@include(($s['layout'] ?? 'grid') === 'slider' ? 'store.partials.product-slider' : 'store.partials.grid', ['products' => $products, 'lazyFrom' => $lazyFrom ?? 0])
@endif
</section>
