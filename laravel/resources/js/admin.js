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

  // ---------- categories page (WordPress style) ----------
  var cats = document.querySelector('[data-cats]');
  if (cats) {
    var token = document.querySelector('meta[name=csrf-token]').content;
    var post = function (url, body) {
      return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || 'Error'); return j; }); });
    };
    cats.addEventListener('click', function (e) {
      var b;
      if ((b = e.target.closest('[data-quick]'))) {
        var q = cats.querySelector('[data-quick-row="' + b.dataset.quick + '"]');
        q.classList.toggle('hidden'); if (!q.classList.contains('hidden')) q.querySelector('input[name=name_en]').focus();
      } else if ((b = e.target.closest('[data-del]'))) {
        cats.querySelector('[data-del-row="' + b.dataset.del + '"]').classList.toggle('hidden');
      } else if ((b = e.target.closest('[data-toggle]'))) {
        b.disabled = true;
        post(b.dataset.toggle, { field: b.dataset.field }).then(function (j) { b.classList.toggle('on', j.value); b.setAttribute('aria-pressed', j.value); })
          .catch(function (err) { window.alert(err.message); }).then(function () { b.disabled = false; });
      }
    });
    // drag a row among its siblings (same parent); its sub-categories move with it
    var drag = null;
    $$('tr[draggable]', cats).forEach(function (tr) {
      tr.addEventListener('dragstart', function (e) { drag = tr; tr.classList.add('opacity-40'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', tr.dataset.row); } catch (x) {} });
      tr.addEventListener('dragend', function () { tr.classList.remove('opacity-40'); $$('.drop-before,.drop-after', cats).forEach(function (x) { x.classList.remove('drop-before', 'drop-after'); }); });
      tr.addEventListener('dragover', function (e) {
        if (!drag || tr === drag || tr.dataset.parent !== drag.dataset.parent) return;
        e.preventDefault();
        var r = tr.getBoundingClientRect(), after = e.clientY > r.top + r.height / 2;
        $$('.drop-before,.drop-after', cats).forEach(function (x) { x.classList.remove('drop-before', 'drop-after'); });
        tr.classList.add(after ? 'drop-after' : 'drop-before');
      });
      tr.addEventListener('drop', function (e) {
        if (!drag || tr === drag || tr.dataset.parent !== drag.dataset.parent) return;
        e.preventDefault();
        var after = tr.classList.contains('drop-after');
        var ids = $$('tr[data-parent="' + drag.dataset.parent + '"]', cats).map(function (x) { return x.dataset.row; }).filter(function (id) { return id !== drag.dataset.row; });
        ids.splice(ids.indexOf(tr.dataset.row) + (after ? 1 : 0), 0, drag.dataset.row);
        post(cats.dataset.reorder, { ids: ids.map(Number) }).then(function () { location.reload(); }).catch(function (err) { window.alert(err.message); });
      });
    });
  }

  // ---------- product form: category checkbox tree + primary ----------
  var ct = document.querySelector('[data-cat-tree]');
  if (ct) {
    var filter = ct.querySelector('[data-cat-filter]');
    var sync = function () {
      // the primary category is always ticked; only ticked categories can be primary
      $$('input[name=category_id]', ct).forEach(function (r) {
        var box = ct.querySelector('input[data-cat-box="' + r.value + '"]');
        if (r.checked) box.checked = true;
        r.disabled = !box.checked;
        r.closest('label').classList.toggle('opacity-30', !box.checked);
      });
      if (!ct.querySelector('input[name=category_id]:checked')) {
        var first = ct.querySelector('input[data-cat-box]:checked');
        if (first) ct.querySelector('input[name=category_id][value="' + first.dataset.catBox + '"]').checked = true;
      }
    };
    ct.addEventListener('change', sync);
    if (filter) filter.addEventListener('input', function () {
      var v = filter.value.trim().toLowerCase();
      $$('[data-cat-item]', ct).forEach(function (li) { li.classList.toggle('hidden', v !== '' && li.dataset.catItem.indexOf(v) < 0); });
    });
    sync();
    var firstOn = ct.querySelector('input[data-cat-box]:checked');
    if (firstOn) { var ul = firstOn.closest('ul'); ul.scrollTop = firstOn.closest('li').offsetTop - ul.offsetTop - 8; }
  }
})();
