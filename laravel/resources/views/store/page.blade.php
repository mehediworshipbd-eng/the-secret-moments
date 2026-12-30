@extends('layouts.store', ['title' => ($page->meta_title ?: $page->title_en.' | '.setting('site_name')), 'description' => $page->meta_description])
@section('content')
@include('store.partials.page-banner', ['banner' => \App\Services\PageBanner::forPage('info'), 'title' => $page->title_en])
<section class="max-w-[860px] mx-auto px-4 md:px-6 py-8 md:py-12">
<div class="prose-tsm">{!! $page->content_en !!}</div>
</section>
@endsection
