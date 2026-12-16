@extends('layouts.admin', ['title' => 'Categories'])
@section('content')
<form method="post" action="{{ route('admin.categories.store') }}" class="card p-4 mb-5 flex flex-wrap gap-2 items-end">@csrf
<div class="flex-1 min-w-[200px]"><label class="lbl">New category name</label><input name="name_en" required class="inp"></div>
<div><label class="lbl">Under</label><select name="parent_id" class="inp"><option value="">— Main category —</option>@foreach($mains as $m)<option value="{{ $m->id }}">{{ $m->name_en }}</option>@foreach($m->children as $g)<option value="{{ $g->id }}">— {{ $g->name_en }}</option>@endforeach @endforeach</select></div>
<button class="btn-gold">Add</button>
</form>
<div class="grid lg:grid-cols-2 gap-5">
@foreach($mains as $m)
<div class="card p-4">
<details><summary class="flex items-center gap-3 cursor-pointer list-none"><img src="{{ $m->image_url }}" class="w-12 h-12 rounded-lg object-cover" alt=""><div class="flex-1"><b class="text-[16px]">{{ $m->name_en }}</b><div class="text-[12px] text-mute">/c/{{ $m->slug }} · {{ $m->products_count }} products</div></div><span class="btn px-3">Edit</span></summary>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.categories.update', $m) }}" class="grid sm:grid-cols-2 gap-2 mt-3 p-3 bg-[#FBF8F3] rounded-lg">@csrf @method('PUT')
<div><label class="lbl">Name</label><input name="name_en" value="{{ $m->name_en }}" class="inp"></div><div><label class="lbl">Slug</label><input name="slug" value="{{ $m->slug }}" class="inp"></div>
<div><label class="lbl">Sort</label><input name="sort_order" type="number" value="{{ $m->sort_order }}" class="inp"></div><div><label class="lbl">Image</label><input type="file" name="image" accept="image/*" class="text-[12px]"></div>
<div class="sm:col-span-2"><label class="lbl">Meta title</label><input name="meta_title" value="{{ $m->meta_title }}" class="inp"></div>
<label class="flex gap-2 items-center"><input type="checkbox" name="is_active" value="1" @checked($m->is_active)> Active</label><label class="flex gap-2 items-center"><input type="checkbox" name="show_in_menu" value="1" @checked($m->show_in_menu)> In menu</label>
<button class="btn-primary sm:col-span-2">Save</button></form></details>
<div class="mt-3 grid gap-1 text-[13px]">
@foreach($m->children as $g)
<div><span class="{{ $g->children->count() ? 'font-semibold text-goldd uppercase text-[12px] tracking-wider' : '' }}">{{ $g->name_en }}</span>@if($g->children->count())<span class="text-mute"> — {{ $g->children->pluck('name_en')->join(', ') }}</span>@endif</div>
@endforeach
</div>
</div>
@endforeach
</div>
@endsection
