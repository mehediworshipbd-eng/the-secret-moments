@extends('layouts.admin', ['title' => 'Home page editor', 'wide' => true])
@section('content')
<div class="he" data-home-editor
  data-preview="{{ route('admin.home.preview') }}"
  data-draft="{{ route('admin.home.draft') }}"
  data-publish="{{ route('admin.home.publish') }}"
  data-discard="{{ route('admin.home.discard') }}"
  data-upload="{{ route('admin.home.upload') }}"
  data-products="{{ route('admin.home.products') }}"
  data-banners="{{ route('admin.banners.index') }}"
  data-flash="{{ route('admin.flash-sales.index') }}"
  data-asset="{{ rtrim(asset('/'), '/') }}/">

<section class="he-panel card">
  <div class="he-top">
    <div class="min-w-0">
      <div class="text-[15px] font-semibold">Home page</div>
      <div class="he-status" data-status></div>
    </div>
    <button type="button" class="btn-gold min-h-[36px] px-4" data-publish-btn>Publish</button>
  </div>
  <div class="he-body" data-panel></div>
  <div class="he-foot">
    <button type="button" class="text-[12px] text-mute hover:text-[#9B1C1C] underline underline-offset-2" data-discard-btn>Discard unpublished changes</button>
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="text-[12px] text-goldd underline underline-offset-2">Open live site ↗</a>
  </div>
</section>

<section class="he-stage">
  <div class="he-bar">
    <div class="he-seg" role="group" aria-label="Preview size">
      <button type="button" class="on" data-device="desktop" aria-pressed="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5h18v11H3zM8 20h8M12 16v4"/></svg>Desktop</button>
      <button type="button" data-device="mobile" aria-pressed="false"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10v18H7zM11 18h2"/></svg>Mobile</button>
    </div>
    <span class="text-[12px] text-mute hidden lg:inline">Click any section in the preview to edit it.</span>
    <button type="button" class="btn min-h-[32px] px-3 ml-auto" data-reload title="Reload preview">↻ Reload</button>
  </div>
  <div class="he-frame-wrap" data-frame-wrap>
    <iframe src="{{ route('admin.home.preview') }}" title="Home page preview" data-frame></iframe>
    <div class="he-loading" data-loading>Updating preview…</div>
  </div>
</section>
</div>

<script type="application/json" id="he-data">{!! json_encode(['sections' => $sections, 'hasDraft' => $hasDraft, 'categories' => $categories, 'picked' => $picked], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
@push('scripts')
<script defer src="{{ asset('assets/js/home-editor.js') }}?v={{ filemtime(public_path('assets/js/home-editor.js')) }}"></script>
@endpush
