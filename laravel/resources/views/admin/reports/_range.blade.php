<form class="card p-3 mb-5 flex flex-wrap gap-2 items-end">
@foreach(['today' => 'Today', '7d' => 'Last 7 days', 'this_month' => 'This month', 'last_month' => 'Last month', '30d' => 'Last 30 days'] as $k => $l)<button name="range" value="{{ $k }}" class="btn {{ $preset === $k ? 'bg-ink text-goldl border-ink' : '' }}">{{ $l }}</button>@endforeach
<div class="flex items-end gap-2 ml-auto"><div><label class="lbl">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="inp"></div><div><label class="lbl">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="inp"></div><button name="range" value="custom" class="btn-primary">Apply</button></div>
</form>
