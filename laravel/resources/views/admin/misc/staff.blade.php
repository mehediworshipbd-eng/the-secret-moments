@extends('layouts.admin', ['title' => 'Staff & roles'])
@section('content')
<div class="grid lg:grid-cols-[1fr_380px] gap-5 items-start">
<div class="grid gap-5">
<div class="card overflow-x-auto"><div class="p-3 flex justify-end"><a href="{{ route('admin.staff.create') }}" class="btn-gold">+ Add staff</a></div>
<table class="tbl"><thead><tr><th>Name</th><th>Role</th><th>Last login</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($staff as $s)<tr><td>{{ $s->name }}<div class="text-[12px] text-mute">{{ $s->email }}</div></td><td>{{ $s->role?->label }}</td><td class="text-[12px] text-mute">{{ $s->last_login_at?->timezone('Asia/Dhaka')->format('j M, g:i A') ?? '—' }}</td><td><span class="badge {{ $s->is_active ? 'bg-[#E4F4E7] text-[#1E6B30]' : 'bg-sand text-mute' }}">{{ $s->is_active ? 'Active' : 'Off' }}</span></td>
<td class="text-right"><a href="{{ route('admin.staff.edit', $s) }}" class="btn px-3">Edit</a></td></tr>@endforeach
</tbody></table></div>
<div class="card p-5"><h2 class="font-semibold mb-3">What each role can do</h2>
<div class="grid md:grid-cols-2 gap-4 text-[13px]">@foreach($roles as $r)<div><b>{{ $r->label }}</b>@if($r->is_system)<span class="text-mute"> · everything</span>@else<div class="text-mute">{{ $r->permissions->pluck('label')->join(', ') }}</div>@endif</div>@endforeach</div></div>
</div>
@if($edit)
<form method="post" action="{{ $edit->exists ? route('admin.staff.update', $edit) : route('admin.staff.store') }}" class="card p-5 grid gap-3">@csrf @if($edit->exists) @method('PUT') @endif
<h2 class="font-semibold">{{ $edit->exists ? 'Edit staff' : 'Add staff' }}</h2>
<div><label class="lbl">Name</label><input name="name" required value="{{ $edit->name }}" class="inp"></div>
<div><label class="lbl">Email (login)</label><input name="email" type="email" required value="{{ $edit->email }}" class="inp"></div>
<div><label class="lbl">Phone</label><input name="phone" value="{{ $edit->phone }}" class="inp"></div>
<div><label class="lbl">Role</label><select name="role_id" class="inp">@foreach($roles as $r)<option value="{{ $r->id }}" @selected($edit->role_id == $r->id)>{{ $r->label }}</option>@endforeach</select></div>
<div><label class="lbl">{{ $edit->exists ? 'New password (leave empty to keep)' : 'Password (min 8)' }}</label><input name="password" type="password" class="inp" autocomplete="new-password"></div>
<label class="flex gap-2"><input type="checkbox" name="is_active" value="1" @checked($edit->is_active)> Can log in</label>
<button class="btn-primary">Save</button></form>
@endif
</div>
@endsection
