@extends('layouts.admin', ['title' => 'Pages & policies'])
@section('content')
<div class="grid lg:grid-cols-[280px_1fr] gap-5 items-start">
<div class="card p-2 grid">@foreach($pages as $p)<a href="{{ route('admin.pages.edit', $p) }}" class="px-3 py-2 rounded-lg text-txt {{ $edit && $edit->id === $p->id ? 'bg-sand font-semibold' : '' }}">{{ $p->title_en }}<div class="text-[11px] text-mute">/page/{{ $p->slug }}</div></a>@endforeach</div>
@if($edit)
<form method="post" action="{{ route('admin.pages.update', $edit) }}" class="card p-5 grid gap-3">@csrf @method('PUT')
<div class="flex justify-between items-center"><h2 class="font-semibold">{{ $edit->title_en }}</h2><a href="{{ route('page', $edit->slug) }}" target="_blank" class="btn">View ↗</a></div>
<div><label class="lbl">Title</label><input name="title_en" value="{{ $edit->title_en }}" class="inp"></div>
<div><label class="lbl">Content (HTML: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;&lt;li&gt;)</label><textarea name="content_en" rows="22" class="inp py-2 font-mono text-[12px]">{{ $edit->content_en }}</textarea></div>
<div class="grid md:grid-cols-2 gap-2"><div><label class="lbl">Meta title</label><input name="meta_title" value="{{ $edit->meta_title }}" class="inp"></div><div><label class="lbl">Meta description</label><input name="meta_description" value="{{ $edit->meta_description }}" class="inp"></div></div>
<label class="flex gap-2"><input type="checkbox" name="is_active" value="1" @checked($edit->is_active)> Published</label>
<button class="btn-primary justify-self-start">Save page</button></form>
@else<div class="card p-8 text-mute">Choose a page to edit. Return/Refund, Privacy and Terms text is ready; please review it.</div>@endif
</div>
@endsection
