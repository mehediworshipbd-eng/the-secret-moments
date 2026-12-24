{{-- Only in the dashboard's Home page editor preview: makes sections clickable and swappable. Never sent to customers. --}}
<style>
[data-agegate]{display:none!important}
html,body{overflow-x:hidden}
[data-hs]{position:relative;cursor:pointer;transition:opacity .2s}
[data-hs]::after{content:"";position:absolute;inset:2px;border-radius:14px;pointer-events:none;outline:2px dashed transparent;outline-offset:-2px;transition:outline-color .15s}
[data-hs]:hover::after{outline-color:rgba(201,162,74,.8)}
[data-hs].hs-on::after{outline:3px solid #C9A24A}
[data-hs][data-off]{opacity:.38}
[data-hs][data-off]::before{content:"Hidden";position:absolute;z-index:5;top:10px;left:10px;background:#2A1A0E;color:#fff;font:600 11px Jost,sans-serif;padding:3px 9px;border-radius:99px;letter-spacing:.05em}
.hs-flash{animation:hsf .7s ease}
@keyframes hsf{from{box-shadow:0 0 0 6px rgba(201,162,74,.45)}to{box-shadow:0 0 0 0 rgba(201,162,74,0)}}
</style>
<script>
(function(){
  if (window.parent === window) return;
  var O = location.origin, main = document.getElementById('main');
  function send(m){ parent.postMessage(Object.assign({hs:1}, m), O); }
  function el(k){ return document.querySelector('[data-hs="'+k+'"]'); }
  function anchor(){ return main.querySelector('script[type="application/ld+json"]'); }
  function mark(k, scroll){
    document.querySelectorAll('[data-hs].hs-on').forEach(function(e){ e.classList.remove('hs-on'); });
    var e = el(k); if (!e) return;
    e.classList.add('hs-on');
    if (scroll) e.scrollIntoView({behavior:'smooth', block:'center'});
  }
  function frag(html){ var t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstElementChild; }
  // nothing in the preview navigates or adds to cart: a click only picks the section
  ['click','submit'].forEach(function(ev){
    document.addEventListener(ev, function(e){
      e.preventDefault(); e.stopPropagation();
      var s = e.target.closest && e.target.closest('[data-hs]');
      if (s) { mark(s.dataset.hs); send({type:'select', key:s.dataset.hs}); }
    }, true);
  });
  window.addEventListener('message', function(e){
    if (e.origin !== O || !e.data || !e.data.hs) return;
    var d = e.data, x;
    if (d.type === 'select') mark(d.key, true);
    if (d.type === 'replace' && (x = el(d.key))) {
      var n = frag(d.html), fl = x.querySelector('.flip'), ns = n.querySelector('section'); if (fl && ns) ns.classList.add('flip'); x.replaceWith(n);
      if (d.on) n.classList.add('hs-on');
      n.classList.add('hs-flash');
    }
    if (d.type === 'add') { var n2 = frag(d.html); main.insertBefore(n2, anchor()); mark(d.key, true); }
    if (d.type === 'remove' && (x = el(d.key))) x.remove();
    if (d.type === 'order') d.keys.forEach(function(k){ var n3 = el(k); if (n3) main.insertBefore(n3, anchor()); });
  });
  send({type:'ready'});
})();
</script>
