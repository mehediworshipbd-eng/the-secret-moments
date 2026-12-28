{{-- product grid --}}
@if(count($products))
<div class="grid grid-cols-2 {{ $cols ?? 'md:grid-cols-4' }} gap-x-3 gap-y-7 md:gap-x-6 md:gap-y-10">
@foreach($products as $i => $p)
@include('store.partials.card', ['p' => $p, 'lazy' => $i >= ($lazyFrom ?? 0)])
@endforeach
</div>
@else
<div class="text-center py-14 px-5 rounded bg-sand text-mute">New products in this category are coming soon.</div>
@endif
