/* Dashboard helpers (tiny, no framework) */
(function () {
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  // sidebar: drawer on mobile, icon-only "mini" mode on desktop (remembered)
  var root = document.documentElement;
  $$('[data-sidebar-open]').forEach(function (b) { b.addEventListener('click', function () { root.classList.add('sb-open'); }); });
  $$('[data-sidebar-close]').forEach(function (b) { b.addEventListener('click', function () { root.classList.remove('sb-open'); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') root.classList.remove('sb-open'); });
  $$('[data-sidebar-mini]').forEach(function (b) {
    var sync = function () { var m = root.classList.contains('sb-mini'); b.setAttribute('aria-label', m ? 'Expand menu' : 'Collapse menu'); b.title = m ? 'Expand menu' : 'Collapse menu'; };
    sync();
    b.addEventListener('click', function () {
      var m = root.classList.toggle('sb-mini'); sync();
      try { localStorage.setItem('tsm-sb', m ? 'mini' : 'full'); } catch (e) {}
    });
  });
  // confirm before destructive actions
  document.addEventListener('submit', function (e) { var m = e.target.getAttribute('data-confirm'); if (m && !window.confirm(m)) e.preventDefault(); });
  // select-all checkbox for bulk actions
  $$('[data-check-all]').forEach(function (a) { a.addEventListener('change', function () { $$('[data-check]').forEach(function (c) { c.checked = a.checked; }); }); });
  // product form: add / remove variant rows
  var vt = document.querySelector('[data-variants]');
  if (vt) {
    var tpl = document.querySelector('#variant-row');
    document.querySelector('[data-add-variant]').addEventListener('click', function () {
      var i = Date.now(); vt.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, 'n' + i));
    });
    vt.addEventListener('click', function (e) { var b = e.target.closest('[data-remove-variant]'); if (b && vt.children.length > 1) b.closest('tr').remove(); });
  }
  // courier form: show the right options per courier
  var cs = document.querySelector('[data-courier-select]');
  if (cs) {
    var sync = function () { var code = cs.options[cs.selectedIndex].dataset.code; $$('[data-courier-opt]').forEach(function (el) { el.classList.toggle('hidden', el.dataset.courierOpt.split(' ').indexOf(code) < 0); }); };
    cs.addEventListener('change', sync); sync();
  }
  // auto slug from name
  var nm = document.querySelector('[data-slug-from]'), sl = document.querySelector('[data-slug]');
  if (nm && sl && !sl.value) nm.addEventListener('input', function () { sl.value = nm.value.toLowerCase().replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); });
})();
