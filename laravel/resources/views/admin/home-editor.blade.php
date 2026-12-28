<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Home page editor · {{ setting('site_name') }}</title>
<link rel="icon" href="{{ asset('assets/img/logo.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap">
<style>
*{box-sizing:border-box}
[hidden]{display:none!important}
:root{--ink:#16110C;--gold:#C9A24A;--goldd:#8A6420;--cream:#FBF6EC;--sand:#F7F0E3;--line:#E9DCC2;--txt:#2A1A0E;--mute:#6B5640;--ok:#1E6B30;--bad:#A12828}
html,body{margin:0;height:100%}
body{font:14px/1.45 Jost,system-ui,sans-serif;color:var(--txt);background:#EFE7D8;display:flex;flex-direction:column;overflow:hidden}
button,input,select,textarea{font:inherit;color:inherit}
button{cursor:pointer}
a{color:inherit}
.top{height:56px;flex:none;display:flex;align-items:center;gap:10px;padding:0 14px;background:#fff;border-bottom:1px solid var(--line)}
.top h1{font-size:16px;font-weight:600;margin:0 6px 0 2px;white-space:nowrap}
.ibtn{display:inline-grid;place-items:center;width:36px;height:36px;border-radius:9px;border:1px solid var(--line);background:#fff;color:var(--mute)}
.ibtn:hover{color:var(--txt);border-color:#D9C08A}
.ibtn.on{background:var(--ink);color:#E9C979;border-color:var(--ink)}
.devs{display:flex;gap:4px;margin-left:auto}
.status{font-size:13px;color:var(--mute);display:flex;align-items:center;gap:6px;white-space:nowrap}
.status i{width:8px;height:8px;border-radius:50%;background:#B9A57E}
.status.draft i{background:#D48A1E}.status.live i{background:var(--ok)}.status.err i{background:var(--bad)}
.btn{min-height:36px;padding:0 14px;border-radius:9px;border:1px solid var(--line);background:#fff;font-weight:500;white-space:nowrap;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn:hover{border-color:#D9C08A}
.btn-gold{background:linear-gradient(100deg,#B27E2B,#E9C979 50%,#B27E2B);border:0;color:#1E140A;font-weight:600}
.btn-gold:disabled{opacity:.5;cursor:default}
.btn-danger{color:var(--bad)}
.wrap{flex:1;display:flex;min-height:0}
.panel{width:360px;flex:none;background:#fff;border-right:1px solid var(--line);display:flex;flex-direction:column;min-height:0}
.phead{padding:14px 16px 10px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:8px}
.phead b{font-size:15px}
.pbody{flex:1;overflow:auto;padding:14px 16px 24px}
.hint{font-size:12.5px;color:var(--mute);margin:0 0 12px}
.list{display:grid;gap:6px}
.item{display:flex;align-items:center;gap:8px;padding:8px 8px 8px 6px;border:1px solid var(--line);border-radius:11px;background:#fff;user-select:none}
.item:hover{border-color:#D9C08A;background:var(--cream)}
.item.on{border-color:var(--gold);box-shadow:0 0 0 2px rgba(201,162,74,.25)}
.item.off .nm{opacity:.5}
.item.drag{opacity:.4}
.item.over{border-top:3px solid var(--gold)}
.grip{cursor:grab;color:#B9A57E;padding:4px;display:grid}
.ty{width:30px;height:30px;border-radius:8px;background:var(--sand);display:grid;place-items:center;color:var(--goldd);flex:none}
.nm{flex:1;min-width:0}
.nm b{display:block;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.nm small{color:var(--mute);font-size:12px}
.eye{border:0;background:none;color:var(--mute);padding:4px;display:grid;border-radius:6px}
.eye:hover{background:var(--sand);color:var(--txt)}
.add{margin-top:14px;display:grid;grid-template-columns:1fr 1fr;gap:8px}
.add button{border:1.5px dashed #D9C08A;background:var(--cream);border-radius:11px;padding:12px 8px;color:var(--goldd);font-weight:500}
.add button:hover{background:var(--sand)}
.f{margin-bottom:14px}
.f label.l{display:block;font-size:12.5px;font-weight:500;color:var(--mute);margin-bottom:5px}
.inp{width:100%;min-height:38px;border:1px solid var(--line);border-radius:9px;padding:7px 10px;background:#fff;outline:0}
.inp:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(201,162,74,.18)}
textarea.inp{min-height:76px;resize:vertical}
.sw{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:11px;background:var(--cream);margin-bottom:14px}
.sw input{appearance:none;width:40px;height:23px;border-radius:99px;background:#D6C7A8;position:relative;cursor:pointer;transition:background .15s;margin:0;flex:none}
.sw input::after{content:"";position:absolute;top:3px;left:3px;width:17px;height:17px;border-radius:50%;background:#fff;transition:left .15s}
.sw input:checked{background:var(--ok)}.sw input:checked::after{left:20px}
.img{display:flex;gap:10px;align-items:center}
.img .th{width:96px;height:60px;border-radius:9px;background:var(--sand) center/cover no-repeat;border:1px solid var(--line);flex:none}
.img .acts{display:grid;gap:6px}
.sbtn{min-height:30px;padding:0 10px;font-size:13px;border-radius:8px;border:1px solid var(--line);background:#fff}
.sbtn:hover{border-color:#D9C08A}
.pick{display:grid;gap:6px;margin-top:8px}
.prow{display:flex;align-items:center;gap:8px;padding:5px;border:1px solid var(--line);border-radius:9px;font-size:13px}
.prow img{width:34px;height:34px;border-radius:6px;object-fit:cover;background:var(--sand);flex:none}
.prow span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.prow button{border:0;background:none;color:var(--mute);padding:3px 6px;border-radius:6px}
.prow button:hover{background:var(--sand);color:var(--txt)}
.res{max-height:220px;overflow:auto;display:grid;gap:4px;margin-top:6px}
.res .prow{cursor:pointer}.res .prow:hover{background:var(--cream)}
.banners{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin:8px 0 12px}
.banners div{aspect-ratio:2.2/1;border-radius:8px;background:var(--sand) center/cover;position:relative}
.banners div.off{opacity:.4}
.note{font-size:12.5px;color:var(--mute);background:var(--cream);border-radius:10px;padding:10px 12px;margin-bottom:14px}
.foot{display:flex;gap:8px;padding-top:6px;border-top:1px solid var(--line);margin-top:18px;padding-top:14px}
.stage{flex:1;min-width:0;display:flex;justify-content:center;overflow:auto;padding:18px}
.frame{background:#fff;box-shadow:0 10px 40px rgba(60,40,10,.18);border-radius:10px;overflow:hidden;height:100%;transition:width .25s;width:100%;position:relative}
.frame iframe{border:0;width:100%;height:100%;display:block}
.frame .ld{position:absolute;inset:0;display:grid;place-items:center;background:#fff;color:var(--mute);font-size:14px}
.toast{position:fixed;bottom:18px;left:50%;transform:translateX(-50%);background:var(--ink);color:#F5ECD9;padding:10px 16px;border-radius:10px;font-size:14px;opacity:0;pointer-events:none;transition:opacity .2s;z-index:50}
.toast.show{opacity:1}
.alert{margin:0 0 12px;padding:9px 12px;border-radius:10px;background:#EAF5EC;color:#1E5B2B;font-size:13px}
@media (max-width:860px){.panel{width:100%;border:0}.stage{display:none}.devs{display:none}}
.lays{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.lay{display:grid;justify-items:center;gap:2px;padding:10px 8px;border:1.5px solid var(--line,#E9DCC2);border-radius:12px;cursor:pointer;text-align:center;background:#fff;transition:border-color .15s,background .15s}
.lay:hover{border-color:#C9A24A}
.lay.on{border-color:#8A6420;background:#F6ECD6}
.lay input{position:absolute;opacity:0;pointer-events:none}
.lay svg{fill:#CDBFA6;stroke:#CDBFA6;overflow:visible;margin-bottom:4px}
.lay.on svg{fill:#8A6420;stroke:#8A6420}
.lay b{font-size:13px;font-weight:600}
.lay span{font-size:11px;color:var(--mute,#6B5640)}
.lay:has(input:focus-visible){outline:2px solid #C9A24A;outline-offset:2px}
</style>
</head>
<body>
<div class="top">
<a href="{{ route('admin.dashboard') }}" class="ibtn" title="Back to dashboard" aria-label="Back to dashboard"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></a>
<h1>Home page editor</h1>
<span class="status" id="status" role="status"><i></i><span></span></span>
<div class="devs" role="group" aria-label="Preview size">
<button class="ibtn on" data-dev="100%" title="Desktop" aria-label="Desktop preview"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h18v12H3zM8 20h8M12 16v4"/></svg></button>
<button class="ibtn" data-dev="820px" title="Tablet" aria-label="Tablet preview"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 2h14v20H5zM11 18h2"/></svg></button>
<button class="ibtn" data-dev="390px" title="Mobile" aria-label="Mobile preview"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M7 2h10v20H7zM11 18h2"/></svg></button>
</div>
<form method="post" action="{{ route('admin.home.discard') }}" id="discardForm" onsubmit="return confirm('Throw away all changes that are not published yet?')" @unless($hasDraft) hidden @endunless>@csrf<button class="btn btn-danger" title="Go back to what customers see now">Discard changes</button></form>
<a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn">View site</a>
<button class="btn btn-gold" id="publish">Publish</button>
</div>

<div class="wrap">
<aside class="panel" aria-label="Sections">
<div id="listView" style="display:flex;flex-direction:column;min-height:0;flex:1">
<div class="phead"><b>Sections</b></div>
<div class="pbody">
@if(session('ok'))<p class="alert">{{ session('ok') }}</p>@endif
<p class="hint">Click a section here or on the page to edit it. Drag <b>⋮⋮</b> to change the order. Changes save as a draft by themselves; customers see them only after you press <b>Publish</b>.</p>
<div class="list" id="list"></div>
<div class="add"><button type="button" data-add="products">+ Product section</button><button type="button" data-add="info">+ Info box</button></div>
</div>
</div>
<div id="editView" hidden style="display:flex;flex-direction:column;min-height:0;flex:1">
<div class="phead"><button class="ibtn" id="back" title="All sections" aria-label="All sections"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button><b id="editTitle"></b></div>
<div class="pbody" id="form"></div>
</div>
</aside>
<div class="stage"><div class="frame" id="frame"><div class="ld" id="ld">Loading preview…</div><iframe id="pv" title="Home page preview" src="{{ route('admin.home.preview') }}"></iframe></div></div>
</div>
<div class="toast" id="toast"></div>

<script>
(function(){
var R = {render:@json(route('admin.home.render')), draft:@json(route('admin.home.draft')), publish:@json(route('admin.home.publish')), upload:@json(route('admin.home.upload')), products:@json(route('admin.home.products')), preview:@json(route('admin.home.preview')), banners:@json(route('admin.banners.index')), flash:@json(route('admin.flash-sales.index'))};
var CSRF = @json(csrf_token()), ASSET = @json(asset('/'));
var S = @json($sections);
var CATS = @json($categories);
var SOURCES = @json($sources);
var BANNERS = @json($banners);
var PICKED = @json((object) $picked);
var dirty = @json($hasDraft), cur = null, ready = false;

var $ = function(s, r){ return (r || document).querySelector(s); };
var pv = $('#pv'), list = $('#list'), form = $('#form');
var TYPE = {hero:'Banner slider', flash:'Flash sale', products:'Product section', info:'Info box'};
var ICON = {hero:'M3 5h18v14H3zM3 15l5-5 5 5 3-3 5 5', flash:'M13 2L4 14h7l-1 8 9-12h-7z', products:'M3 7l9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10', info:'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z'};
function svg(d, s){ return '<svg width="'+(s||16)+'" height="'+(s||16)+'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'+d+'"/></svg>'; }
function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
function find(k){ for (var i = 0; i < S.length; i++) if (S[i].key === k) return S[i]; }
function name(s){
  if (s.type === 'hero') return 'Banner slider';
  if (s.type === 'flash') return s.title || 'Flash sale';
  if (s.type === 'info') return s.title || 'Info box';
  if (s.title) return s.title;
  if (s.source === 'category') { var c = CATS.filter(function(x){ return x.id == s.category_id; })[0]; if (c) return c.name_en; }
  return 'Product section';
}
function sub(s){
  if (s.type === 'products') return SOURCES[s.source] + (s.source === 'category' || s.source === 'manual' ? '' : ' · ' + s.limit);
  return TYPE[s.type];
}
function post(url, body){
  return fetch(url, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF}, body:JSON.stringify(body), credentials:'same-origin'})
    .then(function(r){ if (!r.ok) throw r; return r; });
}
function msg(m){ if (ready) pv.contentWindow.postMessage(Object.assign({hs:1}, m), location.origin); }
var tt;
function toast(t){ var e = $('#toast'); e.textContent = t; e.classList.add('show'); clearTimeout(tt); tt = setTimeout(function(){ e.classList.remove('show'); }, 2200); }
function status(kind, text){ var e = $('#status'); e.className = 'status ' + kind; e.lastElementChild.textContent = text; }
function showStatus(){ dirty ? status('draft', 'Draft saved, not published') : status('live', 'Everything is published'); $('#publish').disabled = !dirty; $('#discardForm').hidden = !dirty; }

/* ---------- saving ---------- */
var saveT, renderT = {};
function changed(k, rerender){
  dirty = true; status('', 'Saving…'); $('#publish').disabled = false;
  clearTimeout(saveT); saveT = setTimeout(saveDraft, 900);
  if (k && rerender !== false) { clearTimeout(renderT[k]); renderT[k] = setTimeout(function(){ render(k); }, 250); }
  drawList();
}
function saveDraft(){
  return post(R.draft, {sections:S}).then(function(){ showStatus(); }).catch(function(){ status('err', 'Could not save. Check your connection.'); });
}
function render(k, add){
  var s = find(k); if (!s) return;
  return post(R.render, {section:s}).then(function(r){ return r.text(); }).then(function(html){
    msg(add ? {type:'add', key:k, html:html} : {type:'replace', key:k, html:html, on:cur === k});
    if (add) msg({type:'order', keys:S.map(function(x){ return x.key; })});
    if (cur === k) msg({type:'select', key:k});
  }).catch(function(){ toast('Preview could not update'); });
}

/* ---------- section list ---------- */
var dragKey = null;
function drawList(){
  list.innerHTML = S.map(function(s){
    return '<div class="item'+(s.key === cur ? ' on' : '')+(s.active ? '' : ' off')+'" draggable="true" data-k="'+s.key+'">'
      + '<span class="grip" title="Drag to move">'+svg('M9 5h.01M9 12h.01M9 19h.01M15 5h.01M15 12h.01M15 19h.01', 18)+'</span>'
      + '<span class="ty">'+svg(ICON[s.type])+'</span>'
      + '<span class="nm"><b>'+esc(name(s))+'</b><small>'+esc(sub(s))+'</small></span>'
      + '<button class="eye" data-eye title="'+(s.active ? 'Hide from website' : 'Show on website')+'" aria-label="'+(s.active ? 'Hide' : 'Show')+' '+esc(name(s))+'">'+svg(s.active ? 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z' : 'M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.9M6.6 6.6C3.8 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6', 17)+'</button>'
      + '</div>';
  }).join('');
}
list.addEventListener('click', function(e){
  var it = e.target.closest('.item'); if (!it) return;
  var s = find(it.dataset.k);
  if (e.target.closest('[data-eye]')) { s.active = !s.active; changed(s.key); if (cur === s.key) openSection(s.key, true); return; }
  select(s.key, true);
});
list.addEventListener('dragstart', function(e){ var it = e.target.closest('.item'); if (!it) return; dragKey = it.dataset.k; it.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', dragKey); });
list.addEventListener('dragend', function(){ dragKey = null; list.querySelectorAll('.drag,.over').forEach(function(x){ x.classList.remove('drag', 'over'); }); });
list.addEventListener('dragover', function(e){ if (!dragKey) return; e.preventDefault(); var it = e.target.closest('.item'); list.querySelectorAll('.over').forEach(function(x){ x.classList.remove('over'); }); if (it && it.dataset.k !== dragKey) it.classList.add('over'); });
list.addEventListener('drop', function(e){
  e.preventDefault(); var it = e.target.closest('.item'); if (!dragKey) return;
  var from = S.findIndex(function(x){ return x.key === dragKey; }), moved = S.splice(from, 1)[0];
  var to = it ? S.findIndex(function(x){ return x.key === it.dataset.k; }) : S.length;
  if (to < 0) to = S.length;
  S.splice(to, 0, moved);
  msg({type:'order', keys:S.map(function(x){ return x.key; })});
  changed(null);
});
document.querySelectorAll('[data-add]').forEach(function(b){
  b.addEventListener('click', function(){
    var t = b.dataset.add, k = 'n' + Math.random().toString(36).slice(2, 10);
    var s = t === 'info' ? {key:k, type:'info', active:true, title:'New info box', eyebrow:'', image:'', link:'', source:'featured', category_id:null, product_ids:[], limit:8, text:'Write something short for your customers.'}
      : {key:k, type:'products', active:true, title:'New section', eyebrow:'Collection', image:'', link:'', source:'new', category_id:null, product_ids:[], limit:8, layout:'grid', text:''};
    var at = cur ? S.findIndex(function(x){ return x.key === cur; }) + 1 : S.length;
    S.splice(at, 0, s);
    changed(null); render(k, true); select(k, false);
  });
});

/* ---------- section form ---------- */
function select(k, scroll){ cur = k; openSection(k); drawList(); msg({type:'select', key:k}); }
$('#back').addEventListener('click', function(){ cur = null; $('#editView').hidden = true; $('#listView').hidden = false; msg({type:'select', key:''}); drawList(); });
function field(label, html){ return '<div class="f"><label class="l">'+label+'</label>'+html+'</div>'; }
function layoutField(s){
  var g = '<svg width="34" height="24" viewBox="0 0 34 24" aria-hidden="true"><rect x="1" y="1" width="7" height="9" rx="1.5"/><rect x="9.5" y="1" width="7" height="9" rx="1.5"/><rect x="18" y="1" width="7" height="9" rx="1.5"/><rect x="26.5" y="1" width="7" height="9" rx="1.5"/><rect x="1" y="13" width="7" height="9" rx="1.5"/><rect x="9.5" y="13" width="7" height="9" rx="1.5"/><rect x="18" y="13" width="7" height="9" rx="1.5"/><rect x="26.5" y="13" width="7" height="9" rx="1.5"/></svg>';
  var sl = '<svg width="34" height="24" viewBox="0 0 34 24" aria-hidden="true"><rect x="1" y="5" width="8" height="14" rx="1.5"/><rect x="11" y="5" width="8" height="14" rx="1.5"/><rect x="21" y="5" width="8" height="14" rx="1.5"/><rect x="31" y="5" width="8" height="14" rx="1.5" opacity=".45"/><path d="M14 22.5h6" stroke-width="1.6" stroke-linecap="round" fill="none"/></svg>';
  var opt = function(v, ico, name, sub){ return '<label class="lay'+(s.layout === v ? ' on' : '')+'"><input type="radio" name="layout_'+s.key+'" data-f="layout" value="'+v+'"'+(s.layout === v ? ' checked' : '')+'>'+ico+'<b>'+name+'</b><span>'+sub+'</span></label>'; };
  return field('Layout', '<div class="lays">' + opt('grid', g, 'Grid', 'Rows of 4 (2 on phone)') + opt('slider', sl, 'Slider', 'One row, swipe / arrows') + '</div>');
}
function input(key, val, ph){ return '<input class="inp" data-f="'+key+'" value="'+esc(val)+'" placeholder="'+esc(ph || '')+'">'; }
function imgField(s, label){
  var u = s.image ? ASSET + s.image : '';
  return field(label, '<div class="img"><div class="th" style="'+(u ? 'background-image:url(\''+esc(u)+'\')' : '')+'"></div><div class="acts">'
    + '<label class="sbtn" style="display:inline-flex;align-items:center;cursor:pointer">Upload image<input type="file" accept="image/*" data-up hidden></label>'
    + (s.image ? '<button type="button" class="sbtn" data-noimg>'+(s.type === 'products' && s.source === 'category' ? 'Use category image' : 'Remove')+'</button>' : '')
    + '</div></div>');
}
function bannerField(s){
  if (!s.image) return '';
  return field('Banner style', '<select class="inp" data-f="banner"><option value="split">Name on black, image on the right</option><option value="full" '+(s.banner === 'full' ? 'selected' : '')+'>Whole image (the name is already on it)</option></select>');
}
function openSection(k){
  var s = find(k); if (!s) return;
  $('#listView').hidden = true; $('#editView').hidden = false;
  $('#editTitle').textContent = TYPE[s.type];
  var h = '<label class="sw"><span><b style="font-weight:500">Show on website</b><br><small style="color:var(--mute)">'+(s.active ? 'Customers can see this section' : 'Hidden from customers')+'</small></span><input type="checkbox" data-f="active" '+(s.active ? 'checked' : '')+'></label>';
  if (s.type === 'hero') {
    h += '<p class="note">The big slider at the top of the page. Its pictures and links come from <b>Banners</b>.</p>'
      + '<div class="banners">' + (BANNERS.length ? BANNERS.map(function(b){ return '<div class="'+(b.is_active ? '' : 'off')+'" style="background-image:url(\''+esc(ASSET + b.image_desktop)+'\')" title="'+esc(b.title)+'"></div>'; }).join('') : '<small style="color:var(--mute)">No banners yet.</small>') + '</div>'
      + '<a class="btn" href="'+R.banners+'" target="_blank" rel="noopener">Manage banner slides ↗</a> <button type="button" class="btn" data-reload>Reload preview</button>';
  }
  if (s.type === 'flash') {
    h += '<p class="note">Shows the running flash sale. Products and end time come from <a href="'+R.flash+'" target="_blank" rel="noopener">Flash sales</a>. Leave a box empty to use the flash sale\'s own text.</p>'
      + field('Title', input('title', s.title, 'Flash sale name'))
      + field('Small line above the title', input('eyebrow', s.eyebrow, 'Ends 20 Dec, 9:00 PM'))
      + imgField(s, 'Banner image') + bannerField(s)
      + field('Link when clicked', input('link', s.link, '/search?flash=1'))
      + layoutField(s);
  }
  if (s.type === 'products') {
    h += field('Title', input('title', s.title, 'e.g. Hot Products'))
      + field('Small line above the title', input('eyebrow', s.eyebrow, 'e.g. Most loved'))
      + imgField(s, 'Banner image') + bannerField(s)
      + field('Link when the title is clicked', input('link', s.link, 'e.g. /c/health-care (empty = automatic)'))
      + field('Which products to show', '<select class="inp" data-f="source">' + Object.keys(SOURCES).map(function(k2){ return '<option value="'+k2+'" '+(s.source === k2 ? 'selected' : '')+'>'+SOURCES[k2]+'</option>'; }).join('') + '</select>');
    if (s.source === 'category') {
      h += field('Category', '<select class="inp" data-f="category_id"><option value="">Choose a category…</option>' + CATS.map(function(c){ var d = (c.path || '').split('/').length - 1; return '<option value="'+c.id+'" '+(s.category_id == c.id ? 'selected' : '')+'>'+'— '.repeat(Math.max(0, d))+esc(c.name_en)+'</option>'; }).join('') + '</select>');
    }
    if (s.source === 'manual') {
      h += '<div class="f"><label class="l">Products ('+s.product_ids.length+')</label><div class="pick" id="picked">'
        + s.product_ids.map(function(id, i){ var p = PICKED[id] || {name:'#'+id, img:''}; return '<div class="prow"><img src="'+esc(p.img)+'" alt=""><span>'+esc(p.name)+'</span><button type="button" data-mv="'+i+'" data-d="-1" title="Move up" aria-label="Move up">↑</button><button type="button" data-mv="'+i+'" data-d="1" title="Move down" aria-label="Move down">↓</button><button type="button" data-rm="'+id+'" title="Remove" aria-label="Remove">✕</button></div>'; }).join('')
        + '</div><input class="inp" id="psearch" placeholder="Search products to add…" style="margin-top:8px"><div class="res" id="pres"></div></div>';
    }
    h += field('How many products', '<select class="inp" data-f="limit">' + [4, 8, 12, 16, 20, 24].map(function(n){ return '<option '+(s.limit == n ? 'selected' : '')+'>'+n+'</option>'; }).join('') + '</select>')
      + layoutField(s);
  }
  if (s.type === 'info') {
    h += field('Title', input('title', s.title, 'e.g. Discreet Packaging'))
      + field('Text', '<textarea class="inp" data-f="text" maxlength="300">'+esc(s.text)+'</textarea>');
  }
  h += '<div class="foot">';
  if (s.type === 'products' || s.type === 'info') h += '<button type="button" class="btn" data-dup>Duplicate</button><button type="button" class="btn btn-danger" data-del>Delete section</button>';
  h += '</div>';
  form.innerHTML = h;
  if (s.source === 'manual' && s.type === 'products') searchProducts('');
}
form.addEventListener('input', function(e){
  var f = e.target.dataset.f; if (!f || !cur) return;
  var s = find(cur), v = e.target.type === 'checkbox' ? e.target.checked : e.target.value;
  if (f === 'limit' || f === 'category_id') v = v ? parseInt(v, 10) : null;
  s[f] = v;
  changed(cur);
  if (f === 'source' || f === 'active' || f === 'layout') openSection(cur);
});
form.addEventListener('click', function(e){
  var s = find(cur), t = e.target; if (!s) return;
  if (t.closest('[data-reload]')) { location.reload(); }
  if (t.closest('[data-noimg]')) { s.image = ''; s.banner = 'split'; changed(cur); openSection(cur); }
  if (t.closest('[data-rm]')) { var id = +t.closest('[data-rm]').dataset.rm; s.product_ids = s.product_ids.filter(function(x){ return x !== id; }); changed(cur); openSection(cur); }
  if (t.closest('[data-mv]')) { var b = t.closest('[data-mv]'), i = +b.dataset.mv, j = i + (+b.dataset.d); if (j >= 0 && j < s.product_ids.length) { var a = s.product_ids; var tmp = a[i]; a[i] = a[j]; a[j] = tmp; changed(cur); openSection(cur); } }
  if (t.closest('[data-addp]')) { var r = t.closest('[data-addp]'), pid = +r.dataset.addp; if (s.product_ids.indexOf(pid) < 0) { PICKED[pid] = {id:pid, name:r.dataset.name, img:r.dataset.img}; s.product_ids.push(pid); if (s.limit < s.product_ids.length) s.limit = Math.min(24, Math.ceil(s.product_ids.length / 4) * 4); changed(cur); openSection(cur); var q = $('#psearch'); q && q.focus(); } }
  if (t.closest('[data-dup]')) { var c = JSON.parse(JSON.stringify(s)); c.key = 'n' + Math.random().toString(36).slice(2, 10); c.title = (c.title || '') + ' (copy)'; S.splice(S.indexOf(s) + 1, 0, c); changed(null); render(c.key, true); select(c.key); }
  if (t.closest('[data-del]')) { if (!confirm('Delete the section "' + name(s) + '"? You can still use Discard changes before publishing.')) return; S.splice(S.indexOf(s), 1); msg({type:'remove', key:s.key}); cur = null; $('#back').click(); changed(null); }
});
form.addEventListener('change', function(e){
  if (!e.target.matches('[data-up]') || !e.target.files[0]) return;
  var fd = new FormData(); fd.append('image', e.target.files[0]);
  var k = cur; status('', 'Uploading image…');
  fetch(R.upload, {method:'POST', body:fd, headers:{'X-CSRF-TOKEN':CSRF, 'Accept':'application/json'}, credentials:'same-origin'})
    .then(function(r){ if (!r.ok) throw r; return r.json(); })
    .then(function(j){ var s = find(k); s.image = j.path; changed(k); if (cur === k) openSection(k); toast('Image uploaded'); })
    .catch(function(){ toast('Upload failed. Use a JPG, PNG or WebP under 8 MB.'); showStatus(); });
});
var st;
form.addEventListener('keyup', function(e){ if (e.target.id === 'psearch') { clearTimeout(st); st = setTimeout(function(){ searchProducts(e.target.value); }, 250); } });
function searchProducts(q){
  fetch(R.products + '?q=' + encodeURIComponent(q), {headers:{'Accept':'application/json'}, credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(rows){
    var s = find(cur), box = $('#pres'); if (!box || !s) return;
    rows = rows.filter(function(p){ return s.product_ids.indexOf(p.id) < 0; });
    box.innerHTML = rows.length ? rows.map(function(p){ return '<div class="prow" data-addp="'+p.id+'" data-name="'+esc(p.name)+'" data-img="'+esc(p.img)+'"><img src="'+esc(p.img)+'" alt="" loading="lazy"><span>'+esc(p.name)+'</span><b style="color:var(--goldd);padding:0 6px">+</b></div>'; }).join('') : '<small style="color:var(--mute)">No products found.</small>';
  });
}

/* ---------- preview frame ---------- */
window.addEventListener('message', function(e){
  if (e.origin !== location.origin || !e.data || !e.data.hs) return;
  if (e.data.type === 'ready') { ready = true; $('#ld').style.display = 'none'; if (cur) msg({type:'select', key:cur}); }
  if (e.data.type === 'select') { cur = e.data.key; openSection(cur); drawList(); }
});
document.querySelectorAll('[data-dev]').forEach(function(b){
  b.addEventListener('click', function(){ document.querySelectorAll('[data-dev]').forEach(function(x){ x.classList.remove('on'); }); b.classList.add('on'); $('#frame').style.width = b.dataset.dev; });
});

/* ---------- publish ---------- */
$('#publish').addEventListener('click', function(){
  var b = this; b.disabled = true; status('', 'Publishing…'); clearTimeout(saveT);
  post(R.publish, {sections:S}).then(function(){ dirty = false; showStatus(); toast('Published. Customers now see the new home page.'); })
    .catch(function(){ b.disabled = false; status('err', 'Publish failed. Try again.'); });
});
window.addEventListener('beforeunload', function(e){ if (saveT && $('#status').textContent.indexOf('Saving') >= 0) { saveDraft(); } });

drawList(); showStatus();
})();
</script>
</body>
</html>
