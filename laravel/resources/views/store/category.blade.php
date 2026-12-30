@extends('layouts.store', ['title' => ($category->meta_title ?: $category->name_en.' | '.setting('site_name')), 'description' => $category->meta_description ?: 'Shop '.$category->name_en.' at '.setting('site_name').': premium quality, discreet packaging, cash on delivery in Bangladesh.', 'canonical' => route('category', $category->slug), 'noindex' => request()->hasAny(array_merge(['sort', 'page'], \App\Services\ProductFilter::KEYS))])
@section('content')
@include('store.partials.page-banner', ['banner' => \App\Services\PageBanner::forCategory($category, $crumbs), 'title' => $category->name_en, 'crumbs' => $crumbs->mapWithKeys(fn ($c) => [$c->name_en => route('category', $c->slug)])->all()])
@include('store.partials.listing', ['reset' => route('category', $category->slug)])
@endsection
