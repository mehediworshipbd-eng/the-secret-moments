@extends('layouts.admin', ['title' => 'Settings'])
@section('content')
@php($me = auth('admin')->user())
<div class="flex flex-wrap gap-2 mb-4">
@foreach($groups as $k => $g)@if(empty($g['integration']) || $me->hasPermission('settings.integrations'))<a href="{{ route('admin.settings.edit', $k) }}" class="btn {{ $group === $k ? 'bg-ink text-goldl border-ink' : '' }}">{{ $g['title'] }}</a>@endif @endforeach
<form method="post" action="{{ route('admin.cache.clear') }}" class="ml-auto">@csrf<button class="btn">Clear website cache</button></form>
</div>
<form method="post" action="{{ route('admin.settings.update', $group) }}" class="grid gap-5 max-w-4xl">@csrf
<div class="card p-5 grid md:grid-cols-2 gap-4">
@if($group === 'payment')<p class="md:col-span-2 text-[13px] text-mute">Add the SSLCommerz Store ID and password when the merchant account is ready, then turn on SSLCommerz. Until then customers only see Cash on delivery. Secrets are stored encrypted; leave a secret box empty to keep the saved one.</p>@endif
@if($group === 'sms')<p class="md:col-span-2 text-[13px] text-mute">While no provider is connected, OTP codes and order SMS are written to the SMS log (and shown on screen in local demo mode), so checkout keeps working.</p>@endif
@foreach($groups[$group]['fields'] as $key => $f)
@php([$label, $type] = $f)
<div class="{{ $type === 'textarea' ? 'md:col-span-2' : '' }}">
@if($type === 'bool')
<label class="flex items-center gap-2 mt-5"><input type="checkbox" name="{{ $key }}" value="1" @checked(in_array($values[$key] ?? '', ['1', 1, true], true))> {{ $label }}</label>
@elseif($type === 'select')
<label class="lbl">{{ $label }}</label><select name="{{ $key }}" class="inp">@foreach($f[2] as $v => $l)<option value="{{ $v }}" @selected(($values[$key] ?? '') === (string) $v)>{{ $l }}</option>@endforeach</select>
@elseif($type === 'textarea')
<label class="lbl">{{ $label }}</label><textarea name="{{ $key }}" rows="3" class="inp py-2">{{ $values[$key] ?? '' }}</textarea>
@elseif($type === 'secret')
<label class="lbl">{{ $label }} @if(!empty($values[$key]))<span class="text-[#1E6B30]">· saved ✓</span>@else<span class="text-[#9A4A10]">· not set</span>@endif</label><input name="{{ $key }}" type="password" autocomplete="off" placeholder="{{ !empty($values[$key]) ? '••••••••' : '' }}" class="inp">
@else
<label class="lbl">{{ $label }}</label><input name="{{ $key }}" type="{{ $type === 'number' ? 'number' : 'text' }}" value="{{ $values[$key] ?? ($key === 'secret_box_discount' ? 10 : '') }}" class="inp">
@endif
</div>
@endforeach
</div>

@if($group === 'checkout')
<div class="card p-5"><h2 class="font-semibold mb-3">Delivery charges</h2>
<table class="tbl"><thead><tr><th>Zone</th><th>Charge ৳</th><th>Delivery time</th><th>Active</th></tr></thead><tbody>
@foreach($zones as $z)<tr><td><input name="zones[{{ $z->id }}][name_en]" value="{{ $z->name_en }}" class="inp"></td><td><input name="zones[{{ $z->id }}][charge]" type="number" value="{{ (float) $z->charge }}" class="inp w-24"></td><td><input name="zones[{{ $z->id }}][estimated_days]" value="{{ $z->estimated_days }}" class="inp w-32"></td><td><input type="checkbox" name="zones[{{ $z->id }}][is_active]" value="1" @checked($z->is_active)></td></tr>@endforeach
<tr><td><input name="new_zone[name_en]" placeholder="+ New zone (e.g. Dhaka sub-area)" class="inp"></td><td><input name="new_zone[charge]" type="number" placeholder="৳" class="inp w-24"></td><td colspan="2"></td></tr>
</tbody></table></div>
@endif

@if($group === 'courier')
@foreach($couriers as $c)
@php($fields = \App\Services\Courier\CourierManager::DRIVERS[$c->code]::fields())
@php($cred = $c->credentials_array)
<div class="card p-5">
<div class="flex flex-wrap items-center gap-4 mb-3"><h2 class="font-semibold text-[16px]">{{ $c->name }}</h2>
<label class="flex gap-2 text-[13px]"><input type="checkbox" name="couriers[{{ $c->id }}][is_active]" value="1" @checked($c->is_active)> Show in courier list</label>
<label class="flex gap-2 text-[13px]"><input type="radio" name="default_courier" value="{{ $c->id }}" @checked($c->is_default)> Default</label>
@if($fields)<select name="couriers[{{ $c->id }}][mode]" class="inp w-auto"><option value="sandbox" @selected($c->mode === 'sandbox')>Sandbox (test)</option><option value="live" @selected($c->mode === 'live')>Live</option></select>
<span class="badge {{ $cred ? 'bg-[#E4F4E7] text-[#1E6B30]' : 'bg-[#FDEBDD] text-[#9A4A10]' }}">{{ $cred ? 'Keys saved' : 'Keys not set yet' }}</span>@endif
</div>
@if($fields)
<div class="grid md:grid-cols-3 gap-3">
@foreach($fields as $k => $label)<div><label class="lbl">{{ $label }} @if(!empty($cred[$k]))<span class="text-[#1E6B30]">✓</span>@endif</label><input name="couriers[{{ $c->id }}][cred][{{ $k }}]" type="{{ str_contains($k, 'secret') || str_contains($k, 'password') || str_contains($k, 'key') || str_contains($k, 'token') ? 'password' : 'text' }}" placeholder="{{ !empty($cred[$k]) ? '•••••• saved' : '' }}" autocomplete="off" class="inp"></div>@endforeach
<div><label class="lbl">Webhook secret</label><input name="couriers[{{ $c->id }}][webhook_secret]" placeholder="{{ $c->webhook_secret ? '•••••• saved' : 'any random text' }}" class="inp"></div>
<div class="md:col-span-2 text-[12px] text-mute self-end">Webhook URL for the {{ $c->name }} panel: <code>{{ route('webhook', $c->code) }}</code> (send the secret as Bearer token)</div>
</div>
@else<p class="text-[13px] text-mute">No API needed: staff type the tracking code by hand (own delivery boy, Sundarban, etc.).</p>@endif
</div>
@endforeach
@endif
<div><button class="btn-gold min-h-[44px] px-8">Save settings</button></div>
</form>
@endsection
