<section class="max-w-[1160px] mx-auto px-3 md:px-6 py-3 md:py-5">
@include('store.partials.title-banner', $banner)
@include(($s['layout'] ?? 'grid') === 'slider' ? 'store.partials.product-slider' : 'store.partials.grid', ['products' => $products, 'lazyFrom' => $lazyFrom ?? 0])
</section>
