@extends('layouts.admin', ['title' => 'Coupons'])
@section('content')
<div class="grid lg:grid-cols-[1fr_380px] gap-5 items-start">
<div class="card overflow-x-auto"><div class="p-3 flex justify-end"><a href="{{ route('admin.coupons.create') }}" class="btn-gold">+ New coupon</a></div>
<table class="tbl"><thead><tr><th>Code</th><th>Discount</th><th>Rules</th><th class="text-right">Used</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($coupons as $c)<tr><td class="font-semibold">{{ $c->code }}<div class="text-[11px] text-mute">{{ $c->description }}</div></td>
<td>{{ $c->type === 'percent' ? (float) $c->value.'%' : ($c->type === 'fixed' ? tk($c->value) : 'Free delivery') }}</td>
<td class="text-[12px] text-mute">@if($c->min_order_amount)Min {{ tk($c->min_order_amount) }} · @endif @if($c->first_order_only)First order · @endif {{ $c->ends_at ? 'Ends '.$c->ends_at->timezone('Asia/Dhaka')->format('j M') : 'No end date' }}</td>
<td class="text-right">{{ $c->used_count }}{{ $c->usage_limit ? ' / '.$c->usage_limit : '' }}</td>
<td><span class="badge {{ $c->is_active ? 'bg-[#E4F4E7] text-[#1E6B30]' : 'bg-sand text-mute' }}">{{ $c->is_active ? 'Active' : 'Off' }}</span></td>
<td class="text-right whitespace-nowrap"><a href="{{ route('admin.coupons.edit', $c) }}" class="btn px-3">Edit</a><form method="post" action="{{ route('admin.coupons.destroy', $c) }}" class="inline" data-confirm="Delete coupon?">@csrf @method('DELETE')<button class="btn-danger px-2">×</button></form></td></tr>
@empty<tr><td colspan="6" class="text-center text-mute py-8">No coupons yet.</td></tr>@endforelse
</tbody></table></div>
@if($edit)
<form method="post" action="{{ $edit->exists ? route('admin.coupons.update', $edit) : route('admin.coupons.store') }}" class="card p-5 grid gap-3">@csrf @if($edit->exists) @method('PUT') @endif
<h2 class="font-semibold">{{ $edit->exists ? 'Edit coupon' : 'New coupon' }}</h2>
<div><label class="lbl">Code</label><input name="code" required value="{{ old('code', $edit->code) }}" class="inp uppercase"></div>
<div><label class="lbl">Description</label><input name="description" value="{{ old('description', $edit->description) }}" class="inp"></div>
<div class="grid grid-cols-2 gap-2"><div><label class="lbl">Type</label><select name="type" class="inp">@foreach(['percent' => 'Percent %', 'fixed' => 'Fixed ৳', 'free_shipping' => 'Free delivery'] as $k => $l)<option value="{{ $k }}" @selected($edit->type === $k)>{{ $l }}</option>@endforeach</select></div><div><label class="lbl">Value</label><input name="value" type="number" step="0.01" value="{{ (float) $edit->value }}" class="inp"></div></div>
<div class="grid grid-cols-2 gap-2"><div><label class="lbl">Max discount ৳</label><input name="max_discount" type="number" value="{{ $edit->max_discount }}" class="inp"></div><div><label class="lbl">Min order ৳</label><input name="min_order_amount" type="number" value="{{ $edit->min_order_amount }}" class="inp"></div></div>
<div class="grid grid-cols-2 gap-2"><div><label class="lbl">Total uses</label><input name="usage_limit" type="number" value="{{ $edit->usage_limit }}" class="inp"></div><div><label class="lbl">Uses per phone</label><input name="usage_per_customer" type="number" value="{{ $edit->usage_per_customer }}" class="inp"></div></div>
<div class="grid grid-cols-2 gap-2"><div><label class="lbl">Starts</label><input name="starts_at" type="date" value="{{ $edit->starts_at?->toDateString() }}" class="inp"></div><div><label class="lbl">Ends</label><input name="ends_at" type="date" value="{{ $edit->ends_at?->toDateString() }}" class="inp"></div></div>
<label class="flex gap-2"><input type="checkbox" name="first_order_only" value="1" @checked($edit->first_order_only)> First order only</label>
<label class="flex gap-2"><input type="checkbox" name="combine_with_flash_sale" value="1" @checked($edit->combine_with_flash_sale)> Works with flash sale items</label>
<label class="flex gap-2"><input type="checkbox" name="is_active" value="1" @checked($edit->is_active)> Active</label>
<button class="btn-primary">Save coupon</button></form>
@endif
</div>
@endsection
