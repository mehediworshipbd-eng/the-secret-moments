{{-- Grouped bar chart: net sales (gold) + gross profit (green) per day. Hover = native tooltip; table view on the P&L page. --}}
@php($max = max(1, collect($days)->max('net')))
@php($w = 100 / max(1, count($days)))
<div class="flex items-center gap-4 text-[12px] text-mute mb-2"><span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm" style="background:#B07D24"></span>Net sales (delivered)</span><span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm" style="background:#1F8A70"></span>Gross profit</span></div>
<div class="relative h-[200px] border-b border-line">
@foreach([0.5, 1] as $g)<div class="absolute inset-x-0 border-t border-dashed border-[#EFE6D6]" style="bottom: {{ $g * 100 }}%"><span class="absolute -top-2.5 right-0 text-[10px] text-mute bg-white pl-1">{{ tk(round($max * $g)) }}</span></div>@endforeach
<div class="absolute inset-0 flex items-end">
@foreach($days as $d)
<div class="h-full flex items-end justify-center gap-[2px] group" style="width: {{ $w }}%" title="{{ \Carbon\Carbon::parse($d['date'])->format('j M') }}: sales {{ tk($d['net']) }}, profit {{ tk($d['profit']) }}, {{ $d['delivered'] }} delivered, {{ $d['placed'] }} placed">
<div class="w-[34%] max-w-[16px] rounded-t-[4px] group-hover:opacity-80" style="background:#B07D24;height: {{ $d['net'] / $max * 100 }}%"></div>
<div class="w-[34%] max-w-[16px] rounded-t-[4px] group-hover:opacity-80" style="background:#1F8A70;height: {{ max(0, $d['profit']) / $max * 100 }}%"></div>
</div>
@endforeach
</div></div>
<div class="flex text-[10px] text-mute mt-1">@foreach($days as $i => $d)<div class="text-center" style="width: {{ $w }}%">{{ $i % max(1, intdiv(count($days), 7)) === 0 ? \Carbon\Carbon::parse($d['date'])->format('j M') : '' }}</div>@endforeach</div>
