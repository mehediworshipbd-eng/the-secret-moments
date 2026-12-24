@if ($paginator->hasPages())
<nav class="flex justify-center gap-2 text-[14px]" aria-label="Pages">
@if($paginator->onFirstPage())<span class="px-5 py-2.5 rounded border border-line text-mute">‹ Prev</span>@else<a href="{{ $paginator->previousPageUrl() }}" class="px-5 py-2.5 rounded border border-txt text-txt">‹ Prev</a>@endif
<span class="px-4 py-2.5 text-mute">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
@if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" class="px-5 py-2.5 rounded border border-txt text-txt">Next ›</a>@else<span class="px-5 py-2.5 rounded border border-line text-mute">Next ›</span>@endif
</nav>
@endif
