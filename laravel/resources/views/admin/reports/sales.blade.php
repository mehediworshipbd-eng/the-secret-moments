@extends('layouts.admin', ['title' => 'Sales report'])
@section('content')
@include('admin.reports._range')
<div class="grid lg:grid-cols-2 gap-5">
<div class="card overflow-x-auto"><div class="p-4 pb-2"><h2 class="font-semibold">Orders by status</h2></div><table class="tbl"><thead><tr><th>Status</th><th class="text-right">Orders</th><th class="text-right">Value</th></tr></thead><tbody>
@foreach(\App\Models\Order::STATUSES as $k => $l)<tr><td>@include('admin.partials.status', ['s' => $k])</td><td class="text-right">{{ $byStatus[$k]->n ?? 0 }}</td><td class="text-right">{{ tk($byStatus[$k]->amount ?? 0) }}</td></tr>@endforeach
</tbody></table></div>
<div class="card overflow-x-auto"><div class="p-4 pb-2"><h2 class="font-semibold">Courier performance</h2></div><table class="tbl"><thead><tr><th>Courier</th><th class="text-right">Parcels</th><th class="text-right">Delivered</th><th class="text-right">Returned</th><th class="text-right">Success</th><th class="text-right">COD</th></tr></thead><tbody>
@forelse($byCourier as $c)<tr><td>{{ $c->name }}</td><td class="text-right">{{ $c->n }}</td><td class="text-right">{{ $c->delivered }}</td><td class="text-right">{{ $c->returned }}</td><td class="text-right">{{ $c->n ? round($c->delivered / $c->n * 100) : 0 }}%</td><td class="text-right">{{ tk($c->cod) }}</td></tr>@empty<tr><td colspan="6" class="text-mute text-center py-6">No shipments.</td></tr>@endforelse
</tbody></table></div>
<div class="card overflow-x-auto"><div class="p-4 pb-2"><h2 class="font-semibold">Payment method</h2></div><table class="tbl"><thead><tr><th>Method</th><th class="text-right">Orders</th><th class="text-right">Value</th></tr></thead><tbody>
@foreach($byPayment as $p)<tr><td>{{ $p->payment_method === 'cod' ? 'Cash on delivery' : 'SSLCommerz' }}</td><td class="text-right">{{ $p->n }}</td><td class="text-right">{{ tk($p->amount) }}</td></tr>@endforeach
</tbody></table></div>
<div class="card overflow-x-auto"><div class="p-4 pb-2"><h2 class="font-semibold">Top districts</h2></div><table class="tbl"><thead><tr><th>District</th><th class="text-right">Orders</th><th class="text-right">Value</th></tr></thead><tbody>
@foreach($byDistrict as $d)<tr><td>{{ $d->district }}</td><td class="text-right">{{ $d->n }}</td><td class="text-right">{{ tk($d->amount) }}</td></tr>@endforeach
</tbody></table></div>
</div>
@endsection
