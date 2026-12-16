@extends('layouts.store', ['title' => ($page->meta_title ?: $page->title_en.' | '.setting('site_name')), 'description' => $page->meta_description])
@section('content')
<section class="max-w-[860px] mx-auto px-4 md:px-6 py-8 md:py-12">
<nav class="text-[12px] text-mute mb-2"><a href="{{ route('home') }}" class="text-mute">Home</a> / {{ $page->title_en }}</nav>
<h1 class="font-serif font-semibold text-4xl md:text-5xl mb-6">{{ $page->title_en }}</h1>
<div class="prose-tsm">{!! $page->content_en !!}</div>
</section>
@endsection
