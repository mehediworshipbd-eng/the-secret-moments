/* Live home page editor (dashboard only, never loaded on the shop). No framework. */
(function () {
  var root = document.querySelector('[data-home-editor]');
  if (!root) return;
  var U = root.dataset;
  var data = JSON.parse(document.getElementById('he-data').textContent);
  var sections = data.sections;
  var hasDraft = data.hasDraft;
  var categories = data.categories;
  var productInfo = {};
  data.picked.forEach(function (p) { productInfo[p.id] = p; });

  var panel = root.querySelector('[data-panel]');
  var statusEl = root.querySelector('[data-status]');
  var frame = root.querySelector('[data-frame]');
  var loading = root.querySelector('[data-loading]');
  var publishBtn = root.querySelector('[data-publish-btn]');
  var csrf = document.querySelector('meta[name=csrf-token]').content;

  var selected = null;       // uid being edited (null = list view)
  var saving = false, dirty = false, needReload = false, saveTimer = null, lastY = 0, scrollOnLoad = false;

  var TYPE = {
    hero: { name: 'Hero banner slider', icon: 'M3 5h18v14H3zM3 15l5-5 5 5 3-3 5 5', fixed: true },
    flash_sale: { name: 'Flash sale', icon: 'M13 2L4 14h7l-1 8 9-12h-7z', fixed: true },
    products: { name: 'Product section', icon: 'M3 7l9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10' },
    info: { name: 'Info box', icon: 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z' }
  };
  var SOURCES = [['best_sellers', 'Best sellers'], ['featured', 'Featured products'], ['newest', 'Newest products'], ['category', 'From a category'], ['manual', 'Pick products by hand']];

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function icon(d, size) { return '<svg width="' + (size || 18) + '" height="' + (size || 18) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + d + '"/></svg>'; }
  function find(uid) { for (var i = 0; i < sections.length; i++) if (sections[i].uid === uid) return sections[i]; return null; }
  function uid() { return Math.random().toString(36).slice(2, 10); }
  function label(s) {
    if (s.type === 'hero' || s.type === 'flash_sale') return TYPE[s.type].name;
    if (s.title) return s.title;
    if (s.type === 'products' && s.source === 'category') { var c = categories.filter(function (x) { return x.id === s.category_id; })[0]; if (c) return c.name; }
    return TYPE[s.type].name;
  }
  function sub(s) {
    if (s.type !== 'products') return TYPE[s.type].name;
    var src = SOURCES.filter(function (x) { return x[0] === s.source; })[0];
    return (src ? src[1] : '') + ' · ' + s.limit + ' items';
  }
  function api(url, body, isForm) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: isForm ? { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } : { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
      body: isForm ? body : JSON.stringify(body || {})
    }).then(function (r) {
      if (!r.ok) return r.json().catch(function () { return {}; }).then(function (j) { throw new Error(j.message || ('Error ' + r.status)); });
      return r.json();
    });
  }

  /* ---------- status + saving ---------- */
  function setStatus(msg, cls) {
    if (!msg) {
      msg = hasDraft ? 'Unpublished changes · customers can’t see them yet' : 'Published · this is what customers see';
      cls = hasDraft ? 'draft' : 'live';
    }
    statusEl.textContent = msg; statusEl.className = 'he-status ' + (cls || '');
    publishBtn.disabled = !hasDraft || saving || dirty;
  }
  function change(reload) {
    dirty = true; if (reload !== false) needReload = true;
    setStatus('Saving…', 'busy');
    clearTimeout(saveTimer); saveTimer = setTimeout(save, 550);
  }
  function save() {
    if (saving) { saveTimer = setTimeout(save, 300); return; }
    saving = true; dirty = false;
    var reload = needReload; needReload = false;
    api(U.draft, { sections: sections }).then(function (j) {
      saving = false; hasDraft = true;
      // keep server-cleaned values (ids, limits) but keep the current selection
      if (dirty) return; // newer edits are queued; they will be saved next
      sections = j.sections;
      setStatus();
      if (reload) reloadFrame();
    }).catch(function (e) { saving = false; setStatus('Could not save: ' + e.message, 'err'); });
  }

  /* ---------- preview frame ---------- */
  function reloadFrame(scroll) {
    scrollOnLoad = !!scroll;
    loading.classList.add('on');
    frame.src = U.preview + '?t=' + Date.now();
  }
  function tellFrame(msg) { try { frame.contentWindow.postMessage(msg, location.origin); } catch (e) {} }
  function syncFrame(scroll) {
    tellFrame({ hs: 'select', uid: selected, scroll: !!scroll, labels: sections.map(function (s) { return { uid: s.uid, label: label(s) }; }) });
  }
  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin || !e.data || !e.data.hs) return;
    if (e.data.hs === 'ready') {
      loading.classList.remove('on');
      if (!scrollOnLoad) frame.contentWindow.scrollTo(0, lastY);
      syncFrame(scrollOnLoad); scrollOnLoad = false;
    } else if (e.data.hs === 'scroll') {
      lastY = e.data.y;
    } else if (e.data.hs === 'select') {
      select(e.data.uid, false);
    }
  });
  root.querySelectorAll('[data-device]').forEach(function (b) {
    b.addEventListener('click', function () {
      root.querySelectorAll('[data-device]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b); });
      root.querySelector('[data-frame-wrap]').classList.toggle('mobile', b.dataset.device === 'mobile');
      fit();
    });
  });
  // desktop preview: render at a real 1280px width and scale it down to fit the panel
  var wrap = root.querySelector('[data-frame-wrap]');
  function fit() {
    if (wrap.classList.contains('mobile')) { frame.style.cssText = ''; return; }
    var k = Math.min(1, wrap.clientWidth / 1280);
    frame.style.cssText = 'width:1280px;height:' + (wrap.clientHeight / k) + 'px;transform:scale(' + k + ');transform-origin:0 0';
  }
  window.addEventListener('resize', fit);
  fit();
  root.querySelector('[data-reload]').addEventListener('click', function () { reloadFrame(); });

  /* ---------- list view ---------- */
  function renderList() {
    var h = '<p class="he-hint">Drag <span aria-hidden="true">⠿</span> to change the order. Click a section to edit it.</p><ol class="he-list" data-list>';
    sections.forEach(function (s, i) {
      h += '<li class="he-item' + (s.active ? '' : ' off') + '" draggable="true" data-i="' + i + '">' +
        '<span class="he-grip" title="Drag to move" aria-hidden="true">⠿</span>' +
        '<button type="button" class="he-open" data-open="' + esc(s.uid) + '"><span class="he-ico">' + icon(TYPE[s.type].icon, 17) + '</span>' +
        '<span class="min-w-0 flex-1 text-left"><span class="block truncate font-medium">' + esc(label(s)) + '</span><span class="block truncate text-[11px] text-mute">' + esc(sub(s)) + '</span></span></button>' +
        '<button type="button" class="he-eye" data-eye="' + i + '" title="' + (s.active ? 'Hide from website' : 'Show on website') + '" aria-label="' + (s.active ? 'Hide' : 'Show') + ' ' + esc(label(s)) + '">' +
        icon(s.active ? 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z' : 'M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.8 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2', 17) + '</button></li>';
    });
    h += '</ol><div class="he-add"><span class="text-[12px] font-semibold uppercase tracking-[.1em] text-[#A8977E]">Add section</span>' +
      '<div class="grid grid-cols-2 gap-2"><button type="button" class="btn" data-add="products">+ Products</button><button type="button" class="btn" data-add="info">+ Info box</button></div></div>';
    panel.innerHTML = h;
    bindDrag(panel.querySelector('[data-list]'));
  }
  panel.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('[data-open]'))) return select(t.dataset.open, true);
    if ((t = e.target.closest('[data-eye]'))) { var s = sections[+t.dataset.eye]; s.active = !s.active; renderList(); change(); return; }
    if ((t = e.target.closest('[data-add]'))) {
      var n = t.dataset.add === 'products'
        ? { uid: uid(), type: 'products', active: true, title: 'New section', eyebrow: 'Collection', text: '', image: null, link: '', source: 'featured', category_id: null, product_ids: [], limit: 8 }
        : { uid: uid(), type: 'info', active: true, title: 'Free delivery over ৳2,000', eyebrow: '', text: 'Write a short line here.', image: null, link: '', source: 'featured', category_id: null, product_ids: [], limit: 8 };
      var infoAt = sections.length; // insert before the last info box so it stays at the bottom
      for (var k = sections.length - 1; k >= 0; k--) if (sections[k].type === 'info') { infoAt = k; break; }
      sections.splice(n.type === 'products' ? infoAt : sections.length, 0, n);
      selected = n.uid; scrollOnLoad = true;
      needReload = true; change(); renderEdit();
      return;
    }
    if ((t = e.target.closest('[data-back]'))) { selected = null; renderList(); syncFrame(); return; }
  });

  function bindDrag(list) {
    var from = null;
    list.querySelectorAll('.he-item').forEach(function (li) {
      li.addEventListener('dragstart', function (e) { from = +li.dataset.i; li.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', from); } catch (x) {} });
      li.addEventListener('dragend', function () { li.classList.remove('dragging'); list.querySelectorAll('.drop-before,.drop-after').forEach(function (x) { x.classList.remove('drop-before', 'drop-after'); }); });
      li.addEventListener('dragover', function (e) {
        e.preventDefault();
        var r = li.getBoundingClientRect(), after = e.clientY > r.top + r.height / 2;
        list.querySelectorAll('.drop-before,.drop-after').forEach(function (x) { x.classList.remove('drop-before', 'drop-after'); });
        li.classList.add(after ? 'drop-after' : 'drop-before');
      });
      li.addEventListener('drop', function (e) {
        e.preventDefault();
        if (from === null) return;
        var to = +li.dataset.i, after = li.classList.contains('drop-after');
        var item = sections.splice(from, 1)[0];
        if (from < to) to--;
        sections.splice(after ? to + 1 : to, 0, item);
        from = null; renderList(); change();
      });
    });
  }

  /* ---------- edit view ---------- */
  function select(id, scroll) {
    if (!find(id)) return;
    selected = id; renderEdit(); syncFrame(scroll);
  }
  function field(lbl, inner, hint) {
    return '<label class="he-field"><span class="lbl">' + lbl + '</span>' + inner + (hint ? '<span class="he-note">' + hint + '</span>' : '') + '</label>';
  }
  function imageField(s, fallbackNote) {
    var src = s.image ? U.asset + s.image : '';
    return '<div class="he-field"><span class="lbl">Banner image</span><div class="he-img">' +
      (src ? '<img src="' + esc(src) + '" alt="">' : '<span class="he-img-empty">' + esc(fallbackNote) + '</span>') +
      '<div class="grid gap-1.5"><label class="btn min-h-[32px] px-3 cursor-pointer">Upload image<input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-upload></label>' +
      (s.image ? '<button type="button" class="text-[12px] text-mute underline" data-noimg>Use default</button>' : '') +
      '</div></div><span class="he-note">Wide photo works best (about 1200 × 600). JPG, PNG or WebP, up to 6 MB.</span></div>';
  }
  function renderEdit() {
    var s = find(selected);
    if (!s) { selected = null; return renderList(); }
    var h = '<button type="button" class="he-back" data-back>' + icon('M15 18l-6-6 6-6', 16) + 'All sections</button>' +
      '<div class="he-head"><span class="he-ico">' + icon(TYPE[s.type].icon, 18) + '</span><div class="min-w-0"><div class="font-semibold truncate">' + esc(label(s)) + '</div><div class="text-[11px] text-mute">' + TYPE[s.type].name + '</div></div></div>' +
      '<label class="he-switch"><input type="checkbox" data-f="active"' + (s.active ? ' checked' : '') + '><span></span>Show on website</label>';

    if (s.type === 'hero') {
      h += '<div class="he-info">The slides of this slider come from <a href="' + U.banners + '" class="text-goldd underline">Banners</a>. Add, remove or change slide images there.</div>';
    } else if (s.type === 'flash_sale') {
      h += '<div class="he-info">The title, products and end time come from the running <a href="' + U.flash + '" class="text-goldd underline">Flash sale</a>. When no sale is running, this section hides itself.</div>' + imageField(s, 'Default image');
    } else if (s.type === 'info') {
      h += field('Title', '<input class="inp" data-f="title" maxlength="150" value="' + esc(s.title) + '">') +
        field('Text', '<textarea class="inp py-2 min-h-[80px]" data-f="text" maxlength="300">' + esc(s.text) + '</textarea>');
    } else {
      h += field('Title', '<input class="inp" data-f="title" maxlength="150" value="' + esc(s.title) + '">') +
        field('Small text above the title', '<input class="inp" data-f="eyebrow" maxlength="80" value="' + esc(s.eyebrow) + '">') +
        imageField(s, s.source === 'category' ? 'Category photo' : 'Default image') +
        field('Products to show', '<select class="inp" data-f="source">' + SOURCES.map(function (o) { return '<option value="' + o[0] + '"' + (o[0] === s.source ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>');
      if (s.source === 'category') {
        h += field('Category', '<select class="inp" data-f="category_id"><option value="">Choose a category</option>' + categories.map(function (c) { return '<option value="' + c.id + '"' + (c.id === s.category_id ? ' selected' : '') + '>' + esc(c.name) + '</option>'; }).join('') + '</select>');
      }
      if (s.source === 'manual') {
        h += '<div class="he-field"><span class="lbl">Chosen products (' + s.product_ids.length + ')</span><ul class="he-picked">' +
          (s.product_ids.length ? s.product_ids.map(function (id, i) {
            var p = productInfo[id] || { name: 'Product #' + id, img: '' };
            return '<li>' + (p.img ? '<img src="' + esc(p.img) + '" alt="">' : '') + '<span class="flex-1 min-w-0 truncate">' + esc(p.name) + '</span>' +
              '<button type="button" data-pmove="' + i + '" title="Move up" ' + (i ? '' : 'disabled') + '>↑</button><button type="button" data-premove="' + i + '" title="Remove">×</button></li>';
          }).join('') : '<li class="text-mute text-[12px]">No products yet. Search below to add.</li>') +
          '</ul><input class="inp mt-2" placeholder="Search product name or SKU…" data-psearch><ul class="he-results" data-presults></ul></div>';
      }
      h += field('How many products', '<select class="inp" data-f="limit">' + [4, 8, 12, 16].map(function (n) { return '<option' + (n === s.limit ? ' selected' : '') + '>' + n + '</option>'; }).join('') + '</select>', 'Shown 4 per row on computer, 2 per row on phone.') +
        field('Link when the banner is clicked', '<input class="inp" data-f="link" maxlength="255" placeholder="Automatic" value="' + esc(s.link) + '">', 'Leave empty to link to the category or search page automatically. Example: /c/jewelry');
    }
    if (!TYPE[s.type].fixed) h += '<button type="button" class="he-del" data-del>' + icon('M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3', 15) + 'Delete this section</button>';
    panel.innerHTML = h;
    if (s.source === 'manual' && s.type === 'products') searchProducts('');
  }

  var searchTimer = null;
  function searchProducts(q) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      fetch(U.products + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (rows) {
        var ul = panel.querySelector('[data-presults]'); var s = find(selected);
        if (!ul || !s) return;
        rows.forEach(function (p) { productInfo[p.id] = p; });
        ul.innerHTML = rows.filter(function (p) { return s.product_ids.indexOf(p.id) < 0; }).slice(0, 8).map(function (p) {
          return '<li><button type="button" data-padd="' + p.id + '"><img src="' + esc(p.img) + '" alt=""><span class="flex-1 min-w-0 truncate text-left">' + esc(p.name) + '</span><span class="text-goldd font-semibold">+ Add</span></button></li>';
        }).join('') || '<li class="text-mute text-[12px] px-2 py-1">No products found.</li>';
      });
    }, 250);
  }

  panel.addEventListener('input', function (e) {
    var t = e.target, s = find(selected);
    if (!s) return;
    if (t.matches('[data-psearch]')) return searchProducts(t.value);
    var f = t.dataset.f;
    if (!f || t.tagName === 'SELECT' || t.type === 'checkbox') return;
    s[f] = t.value;
    if (f === 'title' || f === 'eyebrow' || f === 'text') {
      tellFrame({ hs: 'text', uid: s.uid, field: f, value: t.value });
      var head = panel.querySelector('.he-head .font-semibold'); if (head) head.textContent = label(s);
      change(false); syncFrame();
    } else change();
  });
  panel.addEventListener('change', function (e) {
    var t = e.target, s = find(selected);
    if (!s) return;
    if (t.matches('[data-upload]') && t.files[0]) {
      var fd = new FormData(); fd.append('image', t.files[0]);
      setStatus('Uploading image…', 'busy');
      api(U.upload, fd, true).then(function (j) { s.image = j.path; renderEdit(); change(); })
        .catch(function (err) { setStatus('Upload failed: ' + err.message, 'err'); });
      return;
    }
    var f = t.dataset.f;
    if (!f) return;
    if (t.type === 'checkbox') s[f] = t.checked;
    else if (f === 'limit' || f === 'category_id') s[f] = t.value ? +t.value : null;
    else s[f] = t.value;
    if (f === 'source' || f === 'active') renderEdit();
    change();
  });
  panel.addEventListener('click', function (e) {
    var t, s = find(selected);
    if (!s) return;
    if ((t = e.target.closest('[data-noimg]'))) { s.image = null; renderEdit(); change(); }
    else if ((t = e.target.closest('[data-padd]'))) { s.product_ids.push(+t.dataset.padd); renderEdit(); change(); }
    else if ((t = e.target.closest('[data-premove]'))) { s.product_ids.splice(+t.dataset.premove, 1); renderEdit(); change(); }
    else if ((t = e.target.closest('[data-pmove]'))) { var i = +t.dataset.pmove; var x = s.product_ids.splice(i, 1)[0]; s.product_ids.splice(i - 1, 0, x); renderEdit(); change(); }
    else if ((t = e.target.closest('[data-del]'))) {
      if (!window.confirm('Delete "' + label(s) + '"? You can still use "Discard unpublished changes" before publishing.')) return;
      sections = sections.filter(function (x) { return x !== s; }); selected = null; renderList(); change();
    }
  });

  /* ---------- publish / discard ---------- */
  publishBtn.addEventListener('click', function () {
    publishBtn.disabled = true; setStatus('Publishing…', 'busy');
    api(U.publish).then(function () { hasDraft = false; setStatus('Published! Customers now see the new home page.', 'live'); setTimeout(function () { setStatus(); }, 4000); })
      .catch(function (e) { setStatus('Could not publish: ' + e.message, 'err'); });
  });
  root.querySelector('[data-discard-btn]').addEventListener('click', function () {
    if (!hasDraft || !window.confirm('Throw away all changes that are not published yet?')) return;
    api(U.discard).then(function (j) { sections = j.sections; hasDraft = false; selected = null; renderList(); setStatus(); reloadFrame(); });
  });

  window.addEventListener('beforeunload', function (e) { if (dirty || saving) { e.preventDefault(); e.returnValue = ''; } });

  renderList();
  setStatus();
})();
