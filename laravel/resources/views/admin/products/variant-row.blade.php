<tr>
<td><input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v['id'] ?? '' }}"><input name="variants[{{ $i }}][label_en]" value="{{ $v['label_en'] ?? '' }}" placeholder="e.g. M / Black" class="inp w-28"></td>
<td><input name="variants[{{ $i }}][sku]" value="{{ $v['sku'] ?? '' }}" required class="inp w-32"></td>
<td><input name="variants[{{ $i }}][price]" type="number" step="0.01" min="0" value="{{ isset($v['price']) ? (float) $v['price'] : '' }}" required class="inp w-24"></td>
<td><input name="variants[{{ $i }}][compare_price]" type="number" step="0.01" min="0" value="{{ isset($v['compare_price']) ? (float) $v['compare_price'] : '' }}" class="inp w-24"></td>
@if($cost)<td><input name="variants[{{ $i }}][cost_price]" type="number" step="0.01" min="0" value="{{ isset($v['cost_price']) ? (float) $v['cost_price'] : '' }}" class="inp w-24"></td>@endif
<td><input name="variants[{{ $i }}][stock_qty]" type="number" value="{{ $v['stock_qty'] ?? 0 }}" class="inp w-20"></td>
<td><input name="variants[{{ $i }}][low_stock_threshold]" type="number" min="0" value="{{ $v['low_stock_threshold'] ?? 5 }}" class="inp w-16"></td>
<td><button type="button" class="btn px-2" data-remove-variant aria-label="Remove">×</button></td>
</tr>
