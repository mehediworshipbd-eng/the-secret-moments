@extends('layouts.admin', ['title' => 'Incomplete orders'])
@section('content')
<p class="text-mute mb-3">Customers who typed their phone at checkout but did not place the order. Call them to help finish.</p>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>When</th><th>Customer</th><th>Bag</th><th class="text-right">Value</th></tr></thead><tbody>
@forelse($rows as $r)<tr><td class="text-[12px] text-mute">{{ $r->updated_at->timezone('Asia/Dhaka')->format('j M, g:i A') }}</td><td>{{ $r->name ?: '—' }}<div><a href="tel:+88{{ $r->phone }}">{{ $r->phone }}</a></div></td><td class="text-[13px]">{{ collect($r->cart)->map(fn($l) => $l['name'].' × '.$l['qty'])->join(', ') }}</td><td class="text-right">{{ tk($r->subtotal) }}</td></tr>
@empty<tr><td colspan="4" class="text-center text-mute py-8">Nothing here.</td></tr>@endforelse
</tbody></table></div>{{ $rows->links() }}
@endsection
