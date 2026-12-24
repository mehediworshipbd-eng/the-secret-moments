<div class="grid gap-3" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
<div><label class="lbl">Match categories inside</label><select name="root" class="inp"><option value="">All categories</option>@foreach($mains as $m)<option value="{{ $m->slug }}" @selected($m->slug === 'cosmetic')>{{ $m->name_en }}</option>@endforeach</select></div>
<div><label class="lbl">If no category matches, put in</label><select name="fallback" class="inp"><option value="">The main category above</option>@foreach($cats as $c)<option value="{{ $c->id }}">{{ str_repeat('— ', $c->depth) }}{{ $c->name_en }}</option>@endforeach</select></div>
<div><label class="lbl">New products start as</label><select name="status" class="inp"><option value="draft">Draft (check, then publish)</option><option value="active">Active (visible now)</option></select></div>
<div><label class="lbl">Opening stock for new products</label><input type="number" name="default_stock" value="0" min="0" class="inp"></div>
</div>
<div class="flex flex-wrap gap-4 text-[13px]">
<label class="flex items-center gap-2"><input type="hidden" name="images" value="0"><input type="checkbox" name="images" value="1" checked> Download photos</label>
<label class="flex items-center gap-2"><input type="hidden" name="update" value="0"><input type="checkbox" name="update" value="1" checked> Update products that already exist (same SKU)</label>
<label class="flex items-center gap-2"><input type="hidden" name="skip_unmatched" value="0"><input type="checkbox" name="skip_unmatched" value="1"> Skip products that fit none of our categories</label>
</div>
