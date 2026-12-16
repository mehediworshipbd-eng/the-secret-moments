@extends('layouts.admin', ['title' => 'Home banners'])
@section('content')
<div class="grid lg:grid-cols-[1fr_380px] gap-5 items-start">
<div class="grid gap-3">
<div class="flex justify-end"><a href="{{ route('admin.banners.create') }}" class="btn-gold">+ New banner</a></div>
@foreach($banners as $b)
<div class="card p-3 flex items-center gap-4"><img src="{{ asset($b->image_desktop) }}" class="w-56 aspect-[2.2/1] object-cover rounded-lg" alt=""><div class="flex-1"><b>{{ $b->title }}</b><div class="text-[12px] text-mute">{{ $b->link_url }} · order {{ $b->sort_order }}</div><span class="badge mt-1 {{ $b->is_active ? 'bg-[#E4F4E7] text-[#1E6B30]' : 'bg-sand text-mute' }}">{{ $b->is_active ? 'Showing' : 'Hidden' }}</span></div>
<a href="{{ route('admin.banners.edit', $b) }}" class="btn px-3">Edit</a><form method="post" action="{{ route('admin.banners.destroy', $b) }}" data-confirm="Delete banner?">@csrf @method('DELETE')<button class="btn-danger px-2">×</button></form></div>
@endforeach
</div>
@if($edit)
<form method="post" enctype="multipart/form-data" action="{{ $edit->exists ? route('admin.banners.update', $edit) : route('admin.banners.store') }}" class="card p-5 grid gap-3">@csrf @if($edit->exists) @method('PUT') @endif
<h2 class="font-semibold">{{ $edit->exists ? 'Edit banner' : 'New banner' }}</h2>
<div><label class="lbl">Title (alt text)</label><input name="title" value="{{ $edit->title }}" class="inp"></div>
<div><label class="lbl">Link (e.g. /c/health-care)</label><input name="link_url" value="{{ $edit->link_url }}" class="inp"></div>
<div><label class="lbl">Desktop image (wide, ~1672×941)</label><input type="file" name="image_desktop" accept="image/*" class="text-[13px]"></div>
<div><label class="lbl">Mobile image (optional)</label><input type="file" name="image_mobile" accept="image/*" class="text-[13px]"></div>
<div><label class="lbl">Order</label><input name="sort_order" type="number" value="{{ $edit->sort_order ?? 0 }}" class="inp"></div>
<label class="flex gap-2"><input type="checkbox" name="is_active" value="1" @checked($edit->is_active)> Show on website</label>
<button class="btn-primary">Save</button></form>
@endif
</div>
@endsection
