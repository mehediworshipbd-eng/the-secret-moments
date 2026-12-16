{{-- product grid; with $capsules => sub-category filter row --}}
<div data-fscope>
@if(!empty($capsules))
<div class="flex gap-2 overflow-x-auto snap-x scroll-px-4 no-sb -mx-4 px-4 md:mx-0 md:px-0 md:flex-wrap pb-4" role="group" aria-label="Filter by sub-category">
<button type="button" data-f="all" aria-pressed="true" class="shrink-0 snap-start px-4 min-h-[38px] rounded-full border text-[13px] font-medium whitespace-nowrap transition-colors bg-ink text-goldl border-ink">All</button>
@foreach($capsules as $cap)
<button type="button" data-f="{{ $cap->id }}" aria-pressed="false" class="shrink-0 snap-start px-4 min-h-[38px] rounded-full border text-[13px] font-medium whitespace-nowrap transition-colors bg-white text-txt border-line">{{ $cap->name_en }}</button>
@endforeach
</div>
@endif
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">
@foreach($products as $i => $p)
<div class="flex" data-sub="{{ $p->filter_ids ?? '' }}">@include('store.partials.card', ['p' => $p, 'lazy' => $i >= ($lazyFrom ?? 0)])</div>
@endforeach
</div>
<div data-fempty class="{{ count($products) ? 'hidden' : '' }} text-center py-10 rounded-2xl bg-sand text-mute text-[14px]">New products in this category are coming soon.</div>
</div>
