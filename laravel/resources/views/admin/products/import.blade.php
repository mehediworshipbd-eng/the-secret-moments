@extends('layouts.admin', ['title' => 'Bulk import products'])
@section('content')
<div class="grid gap-5" style="max-width:980px">
<p class="text-[13px] text-mute">Add many products at once. Photos are downloaded and resized automatically. Each product is matched by its <b>SKU</b>, so importing the same list again updates prices and details instead of making duplicates. Your own stock and cost stay as they are unless the file has them.</p>

<div class="card p-5 grid gap-3">
<h2 class="font-semibold">1. From another shop's category link</h2>
<p class="text-[12px] text-mute">Paste a WooCommerce category link, e.g. <code>https://lacefitawala.com/product-category/colour-cosmetics/</code>. Every product in it and its sub-categories is read (name, price, old price, photos, description, category). You see the list and category matches before anything is saved.</p>
<form data-fetch class="grid gap-3">
<div><label class="lbl">Category link</label><input name="url" type="url" required class="inp" placeholder="https://shop.com/product-category/..."></div>
@include('admin.products.import-options')
<div class="flex items-center gap-3"><button class="btn-gold" data-fetch-btn>Read products</button><span class="text-[13px] text-mute" data-fetch-status></span></div>
</form>
</div>

<div class="card p-5 grid gap-3">
<h2 class="font-semibold">2. From a CSV / Excel file</h2>
<p class="text-[12px] text-mute">Fill the template in Excel or Google Sheets and save as <b>CSV</b>. Category is written like <code>Cosmetic &gt; Lips &gt; Lipstick</code> (as in Categories). Several photo links can go in one cell, separated by <code>|</code>. For sizes/colours add one row per option with <code>parent_sku</code> = the main product's SKU. A WooCommerce product export file works too.</p>
<div><a href="{{ route('admin.products.import.template') }}" class="btn">Download template</a></div>
<form method="post" action="{{ route('admin.products.import.upload') }}" enctype="multipart/form-data" class="grid gap-3">@csrf
<div><label class="lbl">CSV file</label><input type="file" name="file" accept=".csv,text/csv" required class="inp py-1.5"></div>
@include('admin.products.import-options')
<div><button class="btn-gold">Upload and check</button></div>
</form>
</div>

<div class="card p-5 text-[13px] text-mute">
<b class="text-txt">Large lists:</b> the import runs a few products at a time from this page, so keep the tab open until it finishes. On a server you can also run <code>php artisan tsm:fetch-woo lacefitawala.com colour-cosmetics</code> and <code>php artisan tsm:import-products &lt;file&gt; --root=cosmetic</code>.
</div>
</div>

<script>
(function(){
  var f = document.querySelector('[data-fetch]'); if (!f) return;
  var st = f.querySelector('[data-fetch-status]'), btn = f.querySelector('[data-fetch-btn]');
  var CSRF = document.querySelector('meta[name=csrf-token]').content;
  f.addEventListener('submit', function(e){
    e.preventDefault(); btn.disabled = true;
    var base = Object.fromEntries(new FormData(f).entries());
    function step(page, token, rows){
      st.textContent = 'Reading page ' + page + '... ' + rows + ' products so far';
      fetch(@json(route('admin.products.import.fetch')), {method:'POST', credentials:'same-origin',
        headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF},
        body: JSON.stringify(Object.assign({}, base, {page: page, token: token, rows: rows}))})
      .then(function(r){ return r.json().then(function(j){ return {ok: r.ok, j: j}; }); })
      .then(function(x){
        if (!x.ok) { st.textContent = x.j.error || x.j.message || 'Error'; btn.disabled = false; return; }
        if (x.j.more) step(x.j.next, x.j.token, x.j.rows); else location.href = x.j.done_url;
      }).catch(function(){ st.textContent = 'Network error. Try again.'; btn.disabled = false; });
    }
    step(1, null, 0);
  });
})();
</script>
@endsection
