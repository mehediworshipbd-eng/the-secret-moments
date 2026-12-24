<section class="shell pt-10 md:pt-20">
@include('store.partials.title-banner', $banner)
@include(($s['layout'] ?? 'grid') === 'slider' ? 'store.partials.product-slider' : 'store.partials.grid', ['products' => $products, 'lazyFrom' => $lazyFrom ?? 0])
</section>
