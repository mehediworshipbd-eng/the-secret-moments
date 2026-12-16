@extends('layouts.admin', ['title' => 'New phone order'])
@section('content')
<form method="post" action="{{ route('admin.orders.store') }}" class="grid lg:grid-cols-2 gap-5 items-start">@csrf
<div class="card p-5 grid gap-3">
<h2 class="font-semibold">Customer</h2>
<div><label class="lbl">Name</label><input name="name" required value="{{ old('name') }}" class="inp"></div>
<div><label class="lbl">Phone</label><input name="phone" required value="{{ old('phone') }}" placeholder="01XXXXXXXXX" class="inp"></div>
<div><label class="lbl">District</label><input name="district" value="{{ old('district') }}" class="inp"></div>
<div><label class="lbl">Address</label><textarea name="address" required class="inp py-2" rows="2">{{ old('address') }}</textarea></div>
<div><label class="lbl">Delivery</label><select name="delivery_zone_id" class="inp">@foreach($zones as $z)<option value="{{ $z->id }}">{{ $z->name_en }} ({{ tk($z->charge) }})</option>@endforeach</select></div>
<div><label class="lbl">Coupon (optional)</label><input name="coupon" class="inp"></div>
<div><label class="lbl">Note</label><input name="note" class="inp"></div>
</div>
<div class="card p-5 grid gap-3"><h2 class="font-semibold">Items</h2>
@for($i = 0; $i < 5; $i++)
<div class="flex gap-2"><select name="items[{{ $i }}][variant_id]" class="inp"><option value="">— choose product —</option>@foreach($products as $p)@foreach($p->variants as $v)<option value="{{ $v->id }}">{{ $p->name_en }}{{ $v->label_en ? ' · '.$v->label_en : '' }} — {{ tk($v->price) }} ({{ $v->stock_qty }} in stock)</option>@endforeach @endforeach</select><input name="items[{{ $i }}][qty]" type="number" min="1" value="1" class="inp w-20"></div>
@endfor
<button class="btn-gold">Create order (COD)</button>
</div>
</form>
@endsection
