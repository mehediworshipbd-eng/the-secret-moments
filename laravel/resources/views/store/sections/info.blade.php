@php($gid = "gd".$s["key"])
<section class="max-w-[1160px] mx-auto px-4 md:px-6 pt-4">
<div class="relative overflow-hidden rounded-2xl bg-ink text-[#F5ECD9] flex items-center gap-4 p-5 md:p-8">
<svg aria-hidden="true" width="64" height="72" viewBox="0 0 64 72" class="shrink-0"><defs><linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#B27E2B"/><stop offset=".5" stop-color="#F9E380"/><stop offset="1" stop-color="#996B28"/></linearGradient></defs><path d="M32 3l26 9v22c0 18-12 30-26 35C18 64 6 52 6 34V12z" fill="none" stroke="url(#{{ $gid }})" stroke-width="2.5"/><rect x="21" y="33" width="22" height="17" rx="3" fill="url(#{{ $gid }})"/><path d="M25 33v-5a7 7 0 0 1 14 0v5" fill="none" stroke="url(#{{ $gid }})" stroke-width="2.5"/></svg>
<div class="flex-1"><h2 class="font-serif text-[24px] md:text-3xl font-semibold text-goldl leading-tight">{{ $s['title'] }}</h2><p class="text-[13px] md:text-[15px] text-[#D9C08A]">{{ $s['text'] }}</p></div>
</div>
</section>
