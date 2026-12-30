@extends('layouts.admin', ['title' => 'Categories'])
@section('content')
@php($c = $edit ?? new \App\Models\Category(['is_active' => true, 'show_in_menu' => true]))
@php($blocked = $edit ? $edit->subtreeIds() : [])
<div class="grid xl:grid-cols-[380px_minmax(0,1fr)] gap-5 items-start" data-cats data-reorder="{{ route('admin.categories.reorder') }}">

{{-- ---------- left: add / edit form ---------- --}}
<form method="post" enctype="multipart/form-data" action="{{ $edit ? route('admin.categories.update', $edit) : route('admin.categories.store') }}" class="card p-5 grid gap-3 xl:sticky xl:top-20">
@csrf @if($edit) @method('PUT') @endif
<div class="flex items-center justify-between gap-2">
<h2 class="text-[16px] font-semibold">{{ $edit ? 'Edit category' : 'Add new category' }}</h2>
@if($edit)<a href="{{ route('admin.categories.index') }}" class="text-[12px] text-mute underline">+ Add new instead</a>@endif
</div>
<div><label class="lbl" for="c-name">Name</label><input id="c-name" name="name_en" required maxlength="120" value="{{ old('name_en', $c->name_en) }}" class="inp" {{ $edit ? '' : 'autofocus' }} data-slug-from><p class="cat-help">The name as it appears on your site.</p></div>
<div><label class="lbl" for="c-bn">Name in Bangla <span class="font-normal">(optional)</span></label><input id="c-bn" name="name_bn" maxlength="120" value="{{ old('name_bn', $c->name_bn) }}" class="inp"></div>
<div><label class="lbl" for="c-slug">Slug</label><input id="c-slug" name="slug" maxlength="150" value="{{ old('slug', $c->slug) }}" class="inp" placeholder="made from the name" @unless($edit) data-slug @endunless><p class="cat-help">The link: {{ url('/c') }}/<b>{{ $c->slug ?: 'slug' }}</b>. Small letters, numbers and dashes only.</p></div>
<div><label class="lbl" for="c-parent">Parent category</label>
<select id="c-parent" name="parent_id" class="inp">
<option value="">None (main category)</option>
@foreach($tree as $t)
@continue($t->depth >= \App\Http\Controllers\Admin\CategoryController::MAX_DEPTH || in_array($t->id, $blocked))
<option value="{{ $t->id }}" @selected(old('parent_id', $c->parent_id) == $t->id)>{{ str_repeat('— ', $t->depth) }}{{ $t->name_en }}</option>
@endforeach
</select><p class="cat-help">Categories can have sub-categories, up to 3 levels (for example Inner Garments › Bras › Push Up).</p></div>
<div><label class="lbl" for="c-desc">Description</label><textarea id="c-desc" name="description_en" rows="3" maxlength="2000" class="inp py-2">{{ old('description_en', $c->description_en) }}</textarea></div>
<div><label class="lbl">Image</label>
<div class="flex items-center gap-3">@if($edit)<img src="{{ $c->image_url }}" alt="" class="w-14 h-14 rounded-lg object-cover border border-line">@endif
<input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-[12px] min-w-0"></div>
@if($edit && $c->image)<label class="flex items-center gap-2 text-[12px] mt-1"><input type="checkbox" name="remove_image" value="1"> Remove image (use the default)</label>@endif
<p class="cat-help">Square photo, used for the category tile.</p></div>
<div><label class="lbl" for="c-banner">Page banner <span class="font-normal">(optional)</span></label>
@if($edit && $c->banner)<img src="{{ asset($c->banner) }}" alt="" class="w-full h-10 rounded object-cover border border-line mb-2">@endif
<input id="c-banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp" class="text-[12px] min-w-0">
@if($edit && $c->banner)<label class="flex items-center gap-2 text-[12px] mt-1"><input type="checkbox" name="remove_banner" value="1"> Remove banner (use the ready-made one)</label>@endif
<p class="cat-help">Your own image for the top of this page, 1920 × 130 (or 3840 × 260 for extra sharp). Put the category name on the image. Leave empty to use the ready-made banner.</p></div>
<details class="rounded-lg border border-line px-3 py-2" @if($c->meta_title || $c->meta_description) open @endif><summary class="text-[13px] font-medium cursor-pointer">SEO (Google)</summary>
<div class="grid gap-2 mt-2"><div><label class="lbl" for="c-mt">SEO title</label><input id="c-mt" name="meta_title" maxlength="255" value="{{ old('meta_title', $c->meta_title) }}" class="inp"></div>
<div><label class="lbl" for="c-md">SEO description</label><textarea id="c-md" name="meta_description" rows="2" maxlength="500" class="inp py-2">{{ old('meta_description', $c->meta_description) }}</textarea></div></div></details>
<div class="grid gap-1.5 text-[13px]">
@if($edit)<label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> Active (visible on the site)</label>@endif
<label class="flex items-center gap-2"><input type="checkbox" name="show_in_menu" value="1" @checked($c->show_in_menu)> Show in the top menu</label>
<label class="flex items-center gap-2"><input type="checkbox" name="show_on_home" value="1" @checked($c->show_on_home)> Show on the home page</label>
</div>
<button class="btn-gold min-h-[42px]">{{ $edit ? 'Update category' : 'Add new category' }}</button>
@if($edit)<a href="{{ route('category', $c->slug) }}" target="_blank" rel="noopener" class="text-[12px] text-goldd text-center underline">View on site ↗</a>@endif
</form>

{{-- ---------- right: tree table ---------- --}}
<div class="grid gap-3 min-w-0">
<form method="get" class="flex flex-wrap items-center gap-2">
<div class="text-[13px] text-mute mr-auto">{{ $total }} categories · drag <span aria-hidden="true">⠿</span> to change the order</div>
<input name="q" value="{{ $q }}" placeholder="Search categories" class="inp w-56 min-h-[36px]"><button class="btn min-h-[36px]">Search</button>
@if($q)<a href="{{ route('admin.categories.index') }}" class="text-[12px] text-mute underline">Clear</a>@endif
</form>
<div class="card overflow-x-auto">
<table class="tbl cat-tbl">
<thead><tr><th class="w-8"></th><th>Name</th><th class="hidden lg:table-cell">Slug</th><th class="text-center">Products</th><th class="text-center">Active</th><th class="text-center">Menu</th><th class="text-center">Home</th></tr></thead>
<tbody>
@forelse($rows as $r)
<tr data-row="{{ $r->id }}" data-parent="{{ (int) $r->parent_id }}" @unless($q) draggable="true" @endunless class="{{ $edit && $edit->id === $r->id ? 'is-editing' : '' }}">
<td class="text-[#B9A98E] select-none {{ $q ? '' : 'cursor-grab' }}" title="Drag to move">@unless($q)⠿@endunless</td>
<td>
<div class="flex items-center gap-2.5" style="padding-left: {{ $r->depth * 22 }}px">
@if($r->depth)<span class="text-[#CDBFA6]" aria-hidden="true">{{ str_repeat('—', 1) }}</span>@endif
<img src="{{ $r->image_url }}" alt="" loading="lazy" class="w-9 h-9 rounded-md object-cover border border-line shrink-0">
<div class="min-w-0">
<a href="{{ route('admin.categories.index', ['edit' => $r->id]) }}" class="font-semibold text-txt hover:text-goldd">{{ $r->name_en }}</a>@unless($r->is_active)<span class="badge bg-sand text-mute ml-1.5">hidden</span>@endunless
@if($r->description_en)<div class="text-[12px] text-mute truncate max-w-[340px]">{{ $r->description_en }}</div>@endif
<div class="cat-actions">
<a href="{{ route('admin.categories.index', ['edit' => $r->id]) }}">Edit</a><span>|</span>
<button type="button" data-quick="{{ $r->id }}">Quick edit</button><span>|</span>
<button type="button" class="text-[#9B1C1C]" data-del="{{ $r->id }}">Delete</button><span>|</span>
<a href="{{ route('category', $r->slug) }}" target="_blank" rel="noopener">View</a>
</div>
</div></div>
</td>
<td class="hidden lg:table-cell text-[12px] text-mute">{{ $r->slug }}</td>
<td class="text-center"><a href="{{ route('admin.products.index', ['category' => $r->id]) }}" class="text-goldd font-semibold hover:underline">{{ $r->products_count }}</a></td>
@foreach(['is_active', 'show_in_menu', 'show_on_home'] as $f)
<td class="text-center"><button type="button" class="cat-sw {{ $r->$f ? 'on' : '' }}" data-toggle="{{ route('admin.categories.toggle', $r) }}" data-field="{{ $f }}" aria-pressed="{{ $r->$f ? 'true' : 'false' }}" aria-label="{{ ['is_active' => 'Active', 'show_in_menu' => 'Show in menu', 'show_on_home' => 'Show on home'][$f] }}: {{ $r->name_en }}"><span></span></button></td>
@endforeach
</tr>
{{-- quick edit row --}}
<tr class="hidden bg-[#FBF8F3]" data-quick-row="{{ $r->id }}"><td></td><td colspan="6">
<form method="post" action="{{ route('admin.categories.update', $r) }}" class="flex flex-wrap items-end gap-2 py-1">@csrf @method('PUT')<input type="hidden" name="quick" value="1">
<div class="flex-1 min-w-[160px]"><label class="lbl">Name</label><input name="name_en" value="{{ $r->name_en }}" required class="inp min-h-[34px]"></div>
<div class="flex-1 min-w-[140px]"><label class="lbl">Slug</label><input name="slug" value="{{ $r->slug }}" required class="inp min-h-[34px]"></div>
<label class="flex items-center gap-1.5 text-[12px] pb-2"><input type="checkbox" name="is_active" value="1" @checked($r->is_active)> Active</label>
<label class="flex items-center gap-1.5 text-[12px] pb-2"><input type="checkbox" name="show_in_menu" value="1" @checked($r->show_in_menu)> Menu</label>
<label class="flex items-center gap-1.5 text-[12px] pb-2"><input type="checkbox" name="show_on_home" value="1" @checked($r->show_on_home)> Home</label>
<button class="btn-primary min-h-[34px]">Update</button><button type="button" class="btn min-h-[34px]" data-quick="{{ $r->id }}">Cancel</button>
</form></td></tr>
{{-- delete row --}}
<tr class="hidden bg-[#FDF3F3]" data-del-row="{{ $r->id }}"><td></td><td colspan="6">
<form method="post" action="{{ route('admin.categories.destroy', $r) }}" class="flex flex-wrap items-center gap-2 py-1 text-[13px]">@csrf @method('DELETE')
<span class="flex-1 min-w-[220px]">Delete <b>{{ $r->name_en }}</b>?
@if($r->parent_id) Its products and sub-categories move to <b>{{ $tree->firstWhere('id', $r->parent_id)?->name_en }}</b>.
@elseif($r->products_count) Move its {{ $r->products_count }} products to:
<select name="move_to" required class="inp inline-block w-auto min-h-[32px] ml-1"><option value="">Choose…</option>@foreach($tree as $t)@continue($t->id === $r->id || str_starts_with($t->path.'/', $r->path.'/'))<option value="{{ $t->id }}">{{ str_repeat('— ', $t->depth) }}{{ $t->name_en }}</option>@endforeach</select>
@else Its sub-categories become main categories. @endif</span>
<button class="btn-danger min-h-[32px]">Yes, delete</button><button type="button" class="btn min-h-[32px]" data-del="{{ $r->id }}">Cancel</button>
</form></td></tr>
@empty
<tr><td colspan="7" class="text-center text-mute py-10">No categories found.</td></tr>
@endforelse
</tbody></table>
</div>
</div>
</div>
@endsection
