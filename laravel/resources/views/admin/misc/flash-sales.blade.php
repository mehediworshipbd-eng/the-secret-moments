@extends('layouts.admin', ['title' => 'Flash sales'])
@section('content')
<div class="card overflow-x-auto mb-5"><div class="p-3 flex justify-end"><a href="{{ route('admin.flash-sales.create') }}" class="btn-gold">+ New flash sale</a></div>
<table class="tbl"><thead><tr><th>Title</th><th>Runs</th><th class="text-right">Products</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($sales as $s)<tr><td class="font-medium">{{ $s->title_en }}</td><td class="text-[12px]">{{ $s->starts_at->timezone('Asia/Dhaka')->format('j M g:i A') }} → {{ $s->ends_at->timezone('Asia/Dhaka')->format('j M g:i A') }}</td><td class="text-right">{{ $s->items_count }}</td>
<td>@php($run = $s->is_active && $s->starts_at->isPast() && $s->ends_at->isFuture())<span class="badge {{ $run ? 'bg-[#E4F4E7] text-[#1E6B30]' : 'bg-sand text-mute' }}">{{ $run ? 'Running' : ($s->ends_at->isPast() ? 'Ended' : ($s->is_active ? 'Scheduled' : 'Off')) }}</span></td>
<td class="text-right"><a href="{{ route('admin.flash-sales.edit', $s) }}" class="btn px-3">Edit</a><form method="post" action="{{ route('admin.flash-sales.destroy', $s) }}" class="inline" data-confirm="Delete?">@csrf @method('DELETE')<button class="btn-danger px-2">×</button></form></td></tr>
@empty<tr><td colspan="5" class="text-center text-mute py-8">No flash sales yet.</td></tr>@endforelse
</tbody></table></div>
@if($edit)
@php($items = $edit->exists ? $edit->items->keyBy('product_id') : collect())
<form method="post" action="{{ $edit->exists ? route('admin.flash-sales.update', $edit) : route('admin.flash-sales.store') }}" class="card p-5 grid gap-3">@csrf @if($edit->exists) @method('PUT') @endif
<div class="grid md:grid-cols-3 gap-3"><div><label class="lbl">Title</label><input name="title_en" required value="{{ $edit->title_en }}" class="inp"></div>
<div><label class="lbl">Starts (Dhaka time)</label><input name="starts_at" type="datetime-local" value="{{ $edit->starts_at?->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') }}" class="inp"></div>
<div><label class="lbl">Ends</label><input name="ends_at" type="datetime-local" value="{{ $edit->ends_at?->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') }}" class="inp"></div></div>
<div class="flex gap-5"><label class="flex gap-2"><input type="checkbox" name="is_active" value="1" @checked($edit->is_active)> Active</label><label class="flex gap-2"><input type="checkbox" name="show_on_home" value="1" @checked($edit->show_on_home)> Show on home page</label></div>
<div class="max-h-[420px] overflow-y-auto border border-line rounded-lg"><table class="tbl"><thead><tr><th>In sale</th><th>Product</th><th>Price</th><th>Discount</th></tr></thead><tbody>
@foreach($products as $p)@php($it = $items[$p->id] ?? null)<tr><td><input type="checkbox" name="items[{{ $p->id }}][on]" value="1" @checked($it)></td><td>{{ $p->name_en }}</td><td>{{ tk($p->min_price) }}</td><td class="flex gap-1"><input name="items[{{ $p->id }}][discount_value]" type="number" step="0.01" value="{{ $it ? (float) $it->discount_value : 10 }}" class="inp w-20"><select name="items[{{ $p->id }}][discount_type]" class="inp w-20"><option value="percent" @selected(!$it || $it->discount_type === 'percent')>%</option><option value="fixed" @selected($it && $it->discount_type === 'fixed')>৳ off</option></select></td></tr>@endforeach
</tbody></table></div>
<button class="btn-primary justify-self-start">Save flash sale</button></form>
@endif
@endsection
