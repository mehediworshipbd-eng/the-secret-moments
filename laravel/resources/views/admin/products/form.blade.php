@extends('layouts.admin', ['title' => $product->exists ? 'Edit: '.$product->name_en : 'Add product'])
@section('content')
@php($cost = auth('admin')->user()->hasPermission('products.view_cost'))
<form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="grid lg:grid-cols-[minmax(0,1fr)_340px] gap-5 items-start">
@csrf @if($product->exists) @method('PUT') @endif
<div class="grid gap-5">
<div class="card p-5 grid gap-3">
<div><label class="lbl">Product name</label><input name="name_en" required value="{{ old('name_en', $product->name_en) }}" class="inp" data-slug-from></div>
<div><label class="lbl">URL slug</label><input name="slug" value="{{ old('slug', $product->slug) }}" class="inp" data-slug placeholder="auto from name"></div>
<div><label class="lbl">Short description (shown under price)</label><textarea name="short_description_en" rows="2" class="inp py-2">{{ old('short_description_en', $product->short_description_en) }}</textarea></div>
<div><label class="lbl">Full description (HTML allowed)</label><textarea name="description_en" rows="6" class="inp py-2 font-mono text-[13px]">{{ old('description_en', $product->description_en) }}</textarea></div>
<div><label class="lbl">How to use</label><textarea name="how_to_use_en" rows="3" class="inp py-2">{{ old('how_to_use_en', $product->how_to_use_en) }}</textarea></div>
</div>

<div class="card p-5">
<div class="flex justify-between items-center mb-3"><h2 class="font-semibold">Price, cost &amp; stock</h2><button type="button" class="btn" data-add-variant>+ Add variant (size / colour)</button></div>
<p class="text-[12px] text-mute mb-2">One row = one sellable item. For a simple product keep one row and leave "Option" empty. Changing stock here writes to the stock history.</p>
<div class="overflow-x-auto"><table class="tbl min-w-[760px]"><thead><tr><th>Option</th><th>SKU</th><th>Sale price ৳</th><th>Old price ৳</th>@if($cost)<th>Cost ৳</th>@endif<th>Stock</th><th>Low alert</th><th></th></tr></thead>
<tbody data-variants>
@php($rows = old('variants', $product->variants->count() ? $product->variants->map(fn($v) => $v->only(['id', 'label_en', 'sku', 'price', 'compare_price', 'cost_price', 'stock_qty', 'low_stock_threshold']))->all() : [['sku' => 'TSM-'.strtoupper(\Illuminate\Support\Str::random(5)), 'low_stock_threshold' => 5]]))
@foreach($rows as $i => $v)
@include('admin.products.variant-row', ['i' => $i, 'v' => $v, 'cost' => $cost])
@endforeach
</tbody></table></div>
<template id="variant-row">@include('admin.products.variant-row', ['i' => '__i__', 'v' => ['low_stock_threshold' => 5], 'cost' => $cost])</template>
</div>

<div class="card p-5 grid gap-3"><h2 class="font-semibold">SEO</h2>
<div><label class="lbl">Meta title</label><input name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" class="inp"></div>
<div><label class="lbl">Meta description</label><textarea name="meta_description" rows="2" class="inp py-2">{{ old('meta_description', $product->meta_description) }}</textarea></div>
</div>
</div>

<div class="grid gap-5">
<div class="card p-5 grid gap-3">
<div><label class="lbl">Status</label><select name="status" class="inp">@foreach(['active' => 'Active (visible)', 'draft' => 'Draft', 'hidden' => 'Hidden'] as $k => $l)<option value="{{ $k }}" @selected(old('status', $product->status) === $k)>{{ $l }}</option>@endforeach</select></div>
@foreach(['is_featured' => 'Featured on home', 'is_new_arrival' => 'New arrival badge', 'is_best_seller' => 'Hot product (home)', 'is_adult' => '18+ item (discreet label)'] as $k => $l)
<label class="flex items-center gap-2"><input type="checkbox" name="{{ $k }}" value="1" @checked(old($k, $product->$k))> {{ $l }}</label>
@endforeach
<div><label class="lbl">Name on courier slip</label><input name="discreet_name" value="{{ old('discreet_name', $product->discreet_name) }}" placeholder="Personal care item" class="inp"></div>
<button class="btn-gold min-h-[44px]">Save product</button>
@if($product->exists)<a href="{{ route('product', $product->slug) }}" target="_blank" class="btn">View on website ↗</a>@endif
</div>
<div class="card p-5 grid gap-3"><h2 class="font-semibold">Images</h2>
@if($product->exists)<img src="{{ $product->img() }}" alt="" class="w-full aspect-square object-cover rounded-lg bg-sand">@endif
<div><label class="lbl">Main image (square works best; saved as fast WebP)</label><input type="file" name="image" accept="image/*" class="text-[13px]"></div>
<div><label class="lbl">More images</label><input type="file" name="gallery[]" accept="image/*" multiple class="text-[13px]"></div>
</div>
<div class="card p-5 grid gap-3"><h2 class="font-semibold">Category</h2>
@php($picked = collect(old('extra_categories', $product->exists ? $product->categories->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->push((int) old('category_id', $product->category_id))->filter()->unique()->all())
@php($primary = (int) old('category_id', $product->category_id))
<div class="grid gap-2" data-cat-tree>
<p class="text-[12px] text-mute">Tick every category this product belongs to, then choose its <b>Primary</b> one (used for the link and breadcrumb).</p>
@if($cats->count() > 12)<input class="inp min-h-[34px]" placeholder="Filter categories…" data-cat-filter>@endif
<ul class="max-h-72 overflow-y-auto rounded-lg border border-line divide-y divide-[#F3EDE2]">
@foreach($cats as $c)
<li class="flex items-center gap-2 px-2.5 py-1.5 text-[13px] hover:bg-[#FBF8F3]" data-cat-item="{{ \Illuminate\Support\Str::lower($c->name_en) }}" style="padding-left: {{ 10 + $c->depth * 20 }}px">
<label class="flex items-center gap-2 flex-1 min-w-0 cursor-pointer"><input type="checkbox" name="extra_categories[]" value="{{ $c->id }}" data-cat-box="{{ $c->id }}" @checked(in_array($c->id, $picked))><span class="truncate {{ $c->depth ? '' : 'font-semibold' }}">{{ $c->name_en }}</span></label>
<label class="flex items-center gap-1 text-[11px] text-mute cursor-pointer shrink-0"><input type="radio" name="category_id" value="{{ $c->id }}" @checked($primary === $c->id) required> Primary</label>
</li>
@endforeach
</ul>
<a href="{{ route('admin.categories.index') }}" target="_blank" class="text-[12px] text-goldd underline w-max">+ Manage categories</a>
</div>
<div><label class="lbl">Brand</label><select name="brand_id" class="inp"><option value="">—</option>@foreach($brands as $b)<option value="{{ $b->id }}" @selected($product->brand_id == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
</div>
<div class="card p-5 grid gap-2"><h2 class="font-semibold">Frequently bought together</h2><p class="text-[12px] text-mute">Shown as the Secret Box on the product page and as suggestions in the bag (hold Ctrl/Cmd to pick several).</p>
<select name="related[]" multiple class="inp h-40">@foreach($all as $a)<option value="{{ $a->id }}" @selected($product->exists && $product->related->contains($a->id))>{{ $a->name_en }}</option>@endforeach</select></div>
</div>
</form>
@if($product->exists && auth('admin')->user()->hasPermission('products.delete'))
<form method="post" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Delete this product?" class="mt-5 max-w-[340px] ml-auto">@csrf @method('DELETE')<button class="btn-danger w-full">Delete product</button></form>
@endif
@endsection
