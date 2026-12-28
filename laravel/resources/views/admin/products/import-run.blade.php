@extends('layouts.admin', ['title' => 'Bulk import: check and run'])
@section('content')
@php($o = $job['options'])
<div class="grid gap-5" style="max-width:1100px">
<div class="card p-5 grid gap-2">
<div class="flex flex-wrap items-center gap-3"><h2 class="font-semibold">{{ $products }} products</h2>@if($job['total'] > $products)<span class="text-[13px] text-mute">+ {{ $job['total'] - $products }} size/colour options</span>@endif
<a href="{{ route('admin.products.import.download', $token) }}" class="btn ml-auto">Download as CSV (open in Excel)</a></div>
<div class="text-[13px] text-mute">From: {{ $job['source'] }} · New products: <b>{{ $o['status'] }}</b> · Opening stock: <b>{{ $o['default_stock'] }}</b> · Photos: <b>{{ $o['images'] ? 'download' : 'skip' }}</b> · Existing SKUs: <b>{{ $o['update'] ? 'update' : 'skip' }}</b></div>
<p class="text-[12px] text-mute">Want to change prices, add your cost, or fix a category first? Download the CSV, edit it in Excel, save as CSV and upload it on the <a href="{{ route('admin.products.import.index') }}" class="text-gold">import page</a>.</p>
</div>

<div class="card overflow-x-auto"><table class="tbl" style="min-width:760px"><thead><tr><th>Their category</th><th class="text-right">Products</th><th>Goes into our category</th></tr></thead><tbody>
@foreach($groups as $g)
@php($c = $g['match']['category'] ?? $fallback)
<tr><td class="text-[13px]">{{ $g['source'] ?: '(none)' }}</td><td class="text-right">{{ $g['count'] }}</td>
<td class="text-[13px]">@if($c){{ $matcher->pathName($c) }} @if(! $g['match']['category'])<span class="badge bg-[#FFF4D6] text-[#8A6100]">fallback</span>@elseif(! $g['match']['exact'])<span class="badge bg-sand text-mute">nearest</span>@endif @else<span class="badge bg-[#FCE8E8] text-[#9B1C1C]">no match: main category used</span>@endif</td></tr>
@endforeach
</tbody></table></div>
<p class="text-[12px] text-mute" style="margin-top:-8px">"Nearest" = we have no sub-category with that name, so the product goes one level up. Add the sub-category in Categories (or edit <code>config/import_category_map.php</code>) and import again to move them.</p>

<div class="card p-5 grid gap-3">
<div class="flex items-center gap-3"><button class="btn-gold" data-run>Start import</button><span class="text-[13px]" data-status></span></div>
<div style="height:8px;background:#F3EEE4;border-radius:99px;overflow:hidden"><div data-bar style="height:100%;width:0;background:linear-gradient(90deg,#B8892F,#F3D98B)"></div></div>
<div class="text-[13px] text-mute" data-counts></div>
<div data-log class="text-[12px] font-mono" style="max-height:320px;overflow:auto;white-space:pre-wrap"></div>
<div data-done hidden><a href="{{ route('admin.products.index') }}?status={{ $o['status'] }}" class="btn-primary">See imported products</a></div>
</div>
</div>
<script>
(function(){
  var total = {{ (int) $job['total'] }}, CSRF = document.querySelector('meta[name=csrf-token]').content;
  var btn = document.querySelector('[data-run]'), st = document.querySelector('[data-status]'), bar = document.querySelector('[data-bar]');
  var log = document.querySelector('[data-log]'), counts = document.querySelector('[data-counts]'), c = {created:0, updated:0, variant:0, skipped:0, error:0};
  var fails = 0;
  function line(t, bad){ var d = document.createElement('div'); d.textContent = t; if (bad) d.style.color = '#9B1C1C'; log.prepend(d); }
  function step(offset){
    st.textContent = 'Importing ' + Math.min(offset + {{ $batch }}, total) + ' / ' + total + '... keep this tab open';
    fetch(@json(route('admin.products.import.run', $token)), {method:'POST', credentials:'same-origin',
      headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF}, body: JSON.stringify({offset: offset})})
    .then(function(r){ if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
    .then(function(j){
      fails = 0;
      j.results.forEach(function(r){ c[r.result] = (c[r.result] || 0) + 1;
        line('Row ' + r.row + ' · ' + r.result + ' · ' + r.message + (r.category ? ' → ' + r.category : ''), r.result === 'error' || r.result === 'skipped'); });
      bar.style.width = Math.round(j.next / total * 100) + '%';
      counts.textContent = 'New: ' + c.created + ' · Updated: ' + c.updated + ' · Options: ' + c.variant + ' · Skipped: ' + c.skipped + ' · Errors: ' + c.error;
      if (j.done) { st.textContent = 'Done.'; document.querySelector('[data-done]').hidden = false; } else step(j.next);
    }).catch(function(e){
      if (++fails <= 3) { line('Retrying after: ' + e.message, true); setTimeout(function(){ step(offset); }, 3000 * fails); return; }
      st.textContent = 'Stopped at row ' + (offset + 2) + '. Click to continue.'; btn.disabled = false; btn.textContent = 'Continue'; btn.onclick = function(){ btn.disabled = true; fails = 0; step(offset); };
    });
  }
  btn.addEventListener('click', function(){ if (btn.onclick) return; btn.disabled = true; step(0); }, {once: true});
})();
</script>
@endsection
