@if ($paginator->hasPages())
<nav class="flex justify-center gap-2 text-[14px]" aria-label="Pages">
@if($paginator->onFirstPage())<span class="px-4 py-2 rounded-full border border-line text-mute">‹ Prev</span>@else<a href="{{ $paginator->previousPageUrl() }}" class="px-4 py-2 rounded-full border border-line text-txt bg-white">‹ Prev</a>@endif
<span class="px-4 py-2 text-mute">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
@if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" class="px-4 py-2 rounded-full border border-line text-txt bg-white">Next ›</a>@else<span class="px-4 py-2 rounded-full border border-line text-mute">Next ›</span>@endif
</nav>
@endif
