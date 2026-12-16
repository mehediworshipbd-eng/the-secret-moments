@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-2 text-[13px] mt-4">
<span class="text-mute">Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
<span class="flex gap-2">
@if($paginator->onFirstPage())<span class="btn opacity-50">‹ Prev</span>@else<a class="btn" href="{{ $paginator->previousPageUrl() }}">‹ Prev</a>@endif
@if($paginator->hasMorePages())<a class="btn" href="{{ $paginator->nextPageUrl() }}">Next ›</a>@else<span class="btn opacity-50">Next ›</span>@endif
</span></nav>
@endif
