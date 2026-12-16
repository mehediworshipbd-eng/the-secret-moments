<!doctype html><html><head><meta charset="utf-8"><title>Invoice {{ $order->order_number }}</title>
<style>body{font-family:Arial,sans-serif;color:#222;margin:24px;font-size:13px}table{width:100%;border-collapse:collapse}td,th{padding:6px;border-bottom:1px solid #ddd;text-align:left}.r{text-align:right}.label{border:2px dashed #000;padding:14px;margin-top:28px}h1{margin:0}@media print{button{display:none}}</style></head>
<body><button onclick="print()">Print</button>
<div style="display:flex;justify-content:space-between;align-items:center"><div><h1>{{ setting('site_name') }}</h1><div>{{ setting('contact_phone') }} · {{ setting('contact_email') }}</div></div><div class="r"><b>Invoice {{ $order->order_number }}</b><br>{{ $order->created_at->timezone('Asia/Dhaka')->format('j M Y') }}</div></div>
<p><b>Bill to:</b> {{ $order->name }}, {{ $order->phone }}<br>{{ $order->address }}, {{ $order->area }} {{ $order->district }}</p>
<table><tr><th>Item</th><th class="r">Price</th><th class="r">Qty</th><th class="r">Total</th></tr>
@foreach($order->items as $i)<tr><td>{{ $i->product_name }} {{ $i->variant_label }}</td><td class="r">{{ tk($i->unit_price) }}</td><td class="r">{{ $i->quantity }}</td><td class="r">{{ tk($i->line_total) }}</td></tr>@endforeach
<tr><td colspan="3" class="r">Subtotal</td><td class="r">{{ tk($order->subtotal) }}</td></tr>
@if($order->discount_total > 0)<tr><td colspan="3" class="r">Discount</td><td class="r">−{{ tk($order->discount_total) }}</td></tr>@endif
<tr><td colspan="3" class="r">Delivery</td><td class="r">{{ tk($order->delivery_charge) }}</td></tr>
<tr><td colspan="3" class="r"><b>Total</b></td><td class="r"><b>{{ tk($order->total) }}</b></td></tr></table>
<div class="label"><b>PARCEL LABEL (discreet)</b><br>To: {{ $order->name }} · {{ $order->phone }}<br>{{ $order->address }}, {{ $order->area }} {{ $order->district }}<br>Contents: {{ setting('discreet_item_name', 'Personal care items') }} ({{ $order->items->sum('quantity') }} pcs)<br><b>COD: {{ tk($order->due_amount) }}</b> · Ref {{ $order->order_number }}@if($order->activeShipment) · {{ $order->activeShipment->courier->name }} {{ $order->activeShipment->tracking_code }}@endif<br>From: {{ setting('site_name') === 'The Secret Moments' ? 'TSM Store' : setting('site_name') }} · {{ setting('pickup_phone', setting('contact_phone')) }}</div>
</body></html>
