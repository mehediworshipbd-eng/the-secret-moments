{{-- Only inside the dashboard's live editor preview (never on the public site). --}}
<style>
.hs-block{position:relative;cursor:pointer;transition:opacity .2s}
.hs-block::after{content:'';position:absolute;inset:2px;border:2px dashed transparent;border-radius:14px;pointer-events:none;transition:border-color .15s;z-index:40}
.hs-block:hover::after{border-color:rgba(201,162,74,.75)}
.hs-block.hs-sel::after{border:2px solid #C9A24A;box-shadow:0 0 0 4px rgba(201,162,74,.18)}
.hs-block::before{content:attr(data-hs-label);position:absolute;top:8px;left:8px;z-index:41;background:#16110C;color:#E9C979;font:600 11px/1 Jost,system-ui,sans-serif;letter-spacing:.06em;text-transform:uppercase;padding:6px 9px;border-radius:7px;opacity:0;transition:opacity .15s;pointer-events:none}
.hs-block:hover::before,.hs-block.hs-sel::before{opacity:1}
.hs-off{opacity:.38}
.hs-off::before{opacity:1;content:'Hidden · ' attr(data-hs-label)}
.hs-empty{max-width:1160px;margin:8px auto;padding:22px;border:2px dashed #E9DCC2;border-radius:14px;text-align:center;color:#6B5640;font-size:14px;background:#FBF6EC}
</style>
<script>
(function () {
  try { localStorage.setItem('tsm_age18', '1'); } catch (e) {}
  var post = function (m) { parent.postMessage(m, location.origin); };
  document.addEventListener('click', function (e) {
    var blk = e.target.closest('[data-hs]');
    var a = e.target.closest('a,button,form');
    if (a && !(a.closest('[data-slider]') && a.matches('button'))) e.preventDefault();
    if (blk) post({ hs: 'select', uid: blk.getAttribute('data-hs') });
  }, true);
  document.addEventListener('submit', function (e) { e.preventDefault(); }, true);
  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin || !e.data || !e.data.hs) return;
    var d = e.data;
    if (d.hs === 'select' || d.hs === 'labels') {
      (d.labels || []).forEach(function (l) { var el = document.querySelector('[data-hs="' + l.uid + '"]'); if (el) el.setAttribute('data-hs-label', l.label); });
      document.querySelectorAll('.hs-sel').forEach(function (el) { el.classList.remove('hs-sel'); });
      var el = d.uid && document.querySelector('[data-hs="' + d.uid + '"]');
      if (el) { el.classList.add('hs-sel'); if (d.scroll) el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    }
    if (d.hs === 'text') {
      var blk = document.querySelector('[data-hs="' + d.uid + '"]');
      var t = blk && blk.querySelector('[data-live="' + d.field + '"]');
      if (t) t.textContent = d.value;
    }
  });
  addEventListener('scroll', function () { post({ hs: 'scroll', y: scrollY }); }, { passive: true });
  post({ hs: 'ready' });
})();
</script>
