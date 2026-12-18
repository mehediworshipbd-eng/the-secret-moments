@extends('layouts.store', ['title' => setting('seo_meta_title', setting('site_name').' | Sexual wellness, intimates & beauty in Bangladesh'), 'canonical' => route('home')])
@section('content')
<h1 class="sr-only">{{ setting('site_name') }}: condoms, lubricants, intimate care, lingerie, cosmetics, jewelry and pet food in Bangladesh</h1>

@foreach($blocks as $block)
@include('store.sections._one', $block)
@endforeach
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'OnlineStore', 'name' => setting('site_name'), 'url' => url('/'), 'logo' => asset('assets/img/logo.svg'), 'telephone' => '+88'.setting('contact_phone'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => route('search').'?q={q}', 'query-input' => 'required name=q']], JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
