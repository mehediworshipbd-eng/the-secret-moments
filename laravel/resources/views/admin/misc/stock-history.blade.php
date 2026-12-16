@extends('layouts.admin', ['title' => 'Stock history'])
@section('content')
<p class="text-mute mb-3">Every stock change is recorded here: purchases, sales on confirm, cancels, returns, adjustments.</p>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>When</th><th>Item</th><th>Type</th><th class="text-right">Change</th><th class="text-right">Balance</th><th>Reference</th><th>By</th></tr></thead><tbody>
@foreach($rows as $r)<tr><td class="text-[12px] text-mute">{{ $r->created_at->timezone('Asia/Dhaka')->format('j M, g:i A') }}</td><td>{{ $r->variant?->product?->name_en }} <span class="text-mute text-[12px]">{{ $r->variant?->sku }}</span></td><td><span class="badge bg-sand text-mute">{{ $r->type }}</span></td><td class="text-right font-semibold {{ $r->quantity < 0 ? 'text-[#9B1C1C]' : 'text-[#1E6B30]' }}">{{ $r->quantity > 0 ? '+' : '' }}{{ $r->quantity }}</td><td class="text-right">{{ $r->balance_after }}</td><td class="text-[12px]">@if($r->reference_type === 'order')<a href="{{ route('admin.orders.show', $r->reference_id) }}">{{ $r->note }}</a>@else{{ $r->note }}@endif</td><td class="text-[12px] text-mute">{{ $r->admin?->name ?? 'System' }}</td></tr>@endforeach
</tbody></table></div>{{ $rows->links() }}
@endsection
