/* Dashboard helpers (tiny, no framework) */
(function () {
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var sb = document.querySelector('[data-sidebar]');
  $$('[data-sidebar-open]').forEach(function (b) { b.addEventListener('click', function () { sb.classList.remove('hidden'); sb.classList.add('fixed', 'inset-y-0', 'left-0', 'z-50', 'w-[260px]'); }); });
  $$('[data-sidebar-close]').forEach(function (b) { b.addEventListener('click', function () { sb.classList.add('hidden'); }); });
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
