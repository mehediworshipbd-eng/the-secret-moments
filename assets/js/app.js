/* The Secret Moments: client preview interactions (no framework, ~4 KB). */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var tk = function (n) { return '৳' + Number(n).toLocaleString('en-US'); };
  var lang = 'en'; /* English only */
  var products = null;

  /* ---------- language (English / Bangla) ---------- */
  function applyLang() {
    document.documentElement.lang = lang === 'bn' ? 'bn' : 'en';
    $$('[data-bn]').forEach(function (el) {
      if (el.dataset.en === undefined) el.dataset.en = el.textContent;
      el.textContent = lang === 'bn' ? el.dataset.bn : el.dataset.en;
    });
  }
  function L(en, bn) { return lang === 'bn' ? bn : en; }
  $$('[data-lang-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      lang = lang === 'bn' ? 'en' : 'bn';
      localStorage.setItem('tsm_lang', lang);
      applyLang();
      renderCart();
    });
  });

  /* ---------- mobile menu (drawer) ---------- */
  var menu = $('[data-menu]');
  function setMenu(open) {
    if (!menu) return;
    menu.classList.toggle('hidden', !open);
    document.documentElement.style.overflow = open ? 'hidden' : '';
  }
  $$('[data-menu-open]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); setMenu(menu.classList.contains('hidden')); }); });
  $$('[data-menu-close]').forEach(function (b) { b.addEventListener('click', function () { setMenu(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  var path = location.pathname.split('/').pop() || 'index.html';
  $$('[data-tab]').forEach(function (a) {
    var on = (a.dataset.tab === 'home' && path === 'index.html') || (a.dataset.tab === 'cart' && path === 'cart.html') || (a.dataset.tab === 'wishlist' && path === 'wishlist.html') || (a.dataset.tab === 'account' && path === 'account.html');
    a.classList.toggle('text-goldd', on);
    a.classList.toggle('font-semibold', on);
    a.classList.toggle('text-mute', !on);
  });

  /* ---------- cart (saved in the browser) ---------- */
  function getCart() { try { return JSON.parse(localStorage.getItem('tsm_cart')) || {}; } catch (e) { return {}; } }
  function setCart(c) { localStorage.setItem('tsm_cart', JSON.stringify(c)); updateCount(); }
  function add(id, qty) { var c = getCart(); c[id] = (c[id] || 0) + (qty || 1); setCart(c); }
  function updateCount() {
    var c = getCart(), n = 0;
    Object.keys(c).forEach(function (k) { n += c[k]; });
    $$('[data-cart-count]').forEach(function (el) { el.textContent = n; });
  }
  var toastTimer;
  function toast(msg) {
    var t = $('[data-toast]');
    if (!t) return;
    t.textContent = msg;
    t.style.opacity = '1';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.style.opacity = '0'; }, 1800);
  }
  function qtyValue() { var i = $('[data-qty-input]'); return i ? Math.max(1, parseInt(i.value, 10) || 1) : 1; }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-add]');
    if (a) {
      e.preventDefault();
      add(a.dataset.add, a.hasAttribute('data-with-qty') ? qtyValue() : 1);
      toast(L('Added to your bag ✓', 'ব্যাগে যোগ হয়েছে ✓'));
      return;
    }
    var buy = e.target.closest('[data-buy]');
    if (buy) { add(buy.dataset.buy, qtyValue()); return; }
    var q = e.target.closest('[data-qty]');
    if (q) {
      var i = $('[data-qty-input]');
      i.value = Math.max(1, (parseInt(i.value, 10) || 1) + parseInt(q.dataset.qty, 10));
      return;
    }
    if (e.target.closest('[data-add-bundle]')) {
      $$('[data-bundle]:checked').forEach(function (b) { add(b.dataset.bundle, 1); });
      toast(L('Secret Box added ✓', 'সিক্রেট বক্স যোগ হয়েছে ✓'));
      return;
    }
    var sz = e.target.closest('[data-size]');
    if (sz) {
      $$('[data-size]').forEach(function (b) {
        var on = b === sz;
        b.setAttribute('aria-checked', on);
        b.className = b.className.replace(/bg-ink text-goldl border-ink|border-line text-txt bg-white/, on ? 'bg-ink text-goldl border-ink' : 'border-line text-txt bg-white');
      });
      return;
    }
    var w = e.target.closest('[data-wish]');
    if (w) {
      var wl = getWish(), id = w.dataset.wish, i = wl.indexOf(id);
      if (i > -1) wl.splice(i, 1); else wl.push(id);
      localStorage.setItem('tsm_wish', JSON.stringify(wl));
      paintWish();
      toast(i > -1 ? 'Removed from wishlist' : 'Saved to wishlist ♡');
      if ($('[data-wish-list]')) renderWish();
      return;
    }
    var ch = e.target.closest('[data-cart-qty]');
    if (ch) {
      var c = getCart(), id = ch.dataset.id;
      c[id] = (c[id] || 0) + parseInt(ch.dataset.cartQty, 10);
      if (c[id] <= 0) delete c[id];
      setCart(c); renderCart();
    }
  });

  /* "Frequently bought together": price updates as boxes are ticked */
  function bundlePrice() {
    var total = 0;
    $$('[data-bundle]:checked').forEach(function (b) { total += +b.dataset.price; });
    var p = $('[data-bundle-price]'), t = $('[data-bundle-total]');
    if (p) p.textContent = tk(Math.round(total * 0.9));
    if (t) t.textContent = tk(total);
  }
  $$('[data-bundle]').forEach(function (b) { b.addEventListener('change', bundlePrice); });

  /* ---------- cart & checkout pages ---------- */
  function card(id, p) {
    var bag = '<svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18l-2 10H5z"/><path d="M7 10l4-6M17 10l-4-6"/><path d="M9 14v3M12 14v3M15 14v3"/></svg>';
    return '<article class="w-full flex flex-col bg-white border border-line rounded-2xl p-2 md:p-2.5 shadow-soft"><div class="relative">' +
      '<a href="product-' + p.slug + '.html" class="block overflow-hidden rounded-xl" tabindex="-1" aria-hidden="true"><img src="assets/img/' + p.img + '-sm.webp" alt="" width="420" height="420" loading="lazy" class="w-full aspect-square object-cover bg-tile"></a>' +
      '<button class="absolute bottom-1.5 right-1.5 w-9 h-9 rounded-full bg-white/90 text-goldd grid place-items-center" aria-label="Add ' + p.en + ' to cart" data-add="' + id + '">' + bag + '</button></div>' +
      '<a href="product-' + p.slug + '.html" class="px-1 pt-2 pb-1 flex flex-col gap-1 text-txt"><span class="text-[14px] md:text-[15px] leading-snug font-medium">' + p.en + '</span>' +
      '<span class="text-[15px] font-semibold text-[#8A2A2A]">' + tk(p.price) + '</span></a></article>';
  }
  function renderCart() {
    if (!products) return;
    var c = getCart(), ids = Object.keys(c).filter(function (k) { return products[k]; }), sub = 0;
    ids.forEach(function (k) { sub += products[k].price * c[k]; });
    $$('[data-subtotal]').forEach(function (el) { el.textContent = tk(sub); });

    var list = $('[data-cart-list]');
    if (list) {
      list.innerHTML = ids.length ? ids.map(function (k) {
        var p = products[k];
        return '<div class="flex items-center gap-4 p-3 bg-white border border-line rounded-xl">' +
          '<img src="assets/img/' + p.img + '-sm.webp" alt="" width="72" height="90" class="w-[72px] h-[90px] object-cover rounded-lg">' +
          '<div class="flex-1"><a href="product-' + p.slug + '.html" class="text-txt">' + L(p.en, p.bn) + '</a><div class="text-[14px] font-semibold mt-1">' + tk(p.price) + '</div></div>' +
          '<div class="flex items-center border border-line rounded-full"><button class="w-10 h-10" data-cart-qty="-1" data-id="' + k + '" aria-label="Less">−</button><span class="w-6 text-center">' + c[k] + '</span><button class="w-10 h-10" data-cart-qty="1" data-id="' + k + '" aria-label="More">+</button></div></div>';
      }).join('') : '<div class="p-10 text-center bg-sand rounded-2xl"><p class="font-serif text-2xl">' + L('Your bag is empty', 'আপনার ব্যাগ খালি') + '</p><a href="index.html" class="btn-ink mt-4">' + L('START SHOPPING', 'কেনাকাটা শুরু করুন') + '</a></div>';
    }
    var sug = $('[data-cart-suggest]');
    if (sug) {
      var seen = {}, out = [];
      ids.forEach(function (k) { products[k].pairs.forEach(function (x) { if (!c[x] && !seen[x]) { seen[x] = 1; out.push(x); } }); });
      if (!out.length) out = Object.keys(products).filter(function (k) { return !c[k]; }).slice(0, 4);
      sug.innerHTML = out.slice(0, 4).map(function (k) { return card(k, products[k]); }).join('');
    }
    var sum = $('[data-summary]');
    if (sum) {
      sum.innerHTML = ids.map(function (k) {
        return '<div class="flex justify-between gap-3"><span>' + L(products[k].en, products[k].bn) + ' × ' + c[k] + '</span><span>' + tk(products[k].price * c[k]) + '</span></div>';
      }).join('') || '<span class="text-mute">' + L('Your bag is empty', 'আপনার ব্যাগ খালি') + '</span>';
      var ship = +($('[data-ship]:checked') || { value: 60 }).value;
      $('[data-shipping]').textContent = tk(ship);
      $('[data-total]').textContent = tk(sub + (ids.length ? ship : 0));
    }
  }
  $$('[data-ship]').forEach(function (r) { r.addEventListener('change', renderCart); });
  var form = $('[data-checkout]');
  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      setCart({});
      form.classList.add('hidden');
      $('[data-done]').classList.remove('hidden');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }
  if ($('[data-cart-list]') || $('[data-summary]')) {
    fetch('assets/js/products.json').then(function (r) { return r.json(); }).then(function (d) { products = d; renderCart(); });
  }

  /* ---------- hero slider (native swipe + auto play) ---------- */
  $$('[data-slider]').forEach(function (sl) {
    var tr = $('[data-track]', sl), dots = $$('[data-dot]', sl), sl_ = $$('[data-s]', sl), n = dots.length, cur = 1, timer, settle;
    function left(k) { var e = sl_[k]; return e.offsetLeft - (tr.clientWidth - e.clientWidth) / 2; }
    function jump(k) { tr.style.scrollSnapType = 'none'; tr.scrollLeft = left(k); tr.offsetHeight; tr.style.scrollSnapType = ''; cur = k; }
    function go(k) { cur = k; tr.scrollTo({ left: left(k), behavior: 'smooth' }); }
    function nearest() { var best = 0, d = 1e9; sl_.forEach(function (e, k) { var x = Math.abs(left(k) - tr.scrollLeft); if (x < d) { d = x; best = k; } }); return best; }
    function mark() {
      var k = nearest(), real = (k - 1 + n) % n; cur = k;
      dots.forEach(function (d, i) {
        d.classList.toggle('w-6', i === real); d.classList.toggle('bg-goldd', i === real);
        d.classList.toggle('w-2', i !== real); d.classList.toggle('bg-[#CDAE6E]', i !== real);
      });
      clearTimeout(settle);
      settle = setTimeout(function () { var k2 = nearest(); if (k2 === 0) jump(n); else if (k2 === n + 1) jump(1); }, 160);
    }
    function play() {
      clearInterval(timer);
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      timer = setInterval(function () { go(cur + 1); }, 5000);
    }
    jump(1);
    window.addEventListener('resize', function () { jump(cur); });
    var raf; tr.addEventListener('scroll', function () { cancelAnimationFrame(raf); raf = requestAnimationFrame(mark); }, { passive: true });
    dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.dataset.dot + 1); play(); }); });
    $$('[data-slide]', sl).forEach(function (b) { b.addEventListener('click', function () { go(cur + (+b.dataset.slide)); play(); }); });
    sl.addEventListener('touchstart', function () { clearInterval(timer); }, { passive: true });
    sl.addEventListener('touchend', play, { passive: true });
    play();
  });

  /* ---------- header search (slides down under the header) ---------- */
  var sp = $('[data-search-panel]');
  $$('[data-search-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var open = sp.classList.toggle('grid-rows-[1fr]');
      sp.classList.toggle('grid-rows-[0fr]', !open);
      $$('[data-search-toggle]').forEach(function (x) { x.setAttribute('aria-expanded', open); });
      $$('input,button', sp).forEach(function (el) { el.tabIndex = open ? 0 : -1; });
      if (open) setTimeout(function () { $('input', sp).focus(); }, 150);
    });
  });

  /* ---------- wishlist + search (saved in the browser) ---------- */
  function getWish() { try { return JSON.parse(localStorage.getItem('tsm_wish')) || []; } catch (e) { return []; } }
  function paintWish() {
    var wl = getWish();
    $$('[data-wish]').forEach(function (b) { var s = b.querySelector('svg'); if (s) s.setAttribute('fill', wl.indexOf(b.dataset.wish) > -1 ? 'currentColor' : 'none'); });
  }
  function grid(ids, el, emptyMsg) {
    el.innerHTML = ids.length ? ids.map(function (k) { return card(k, products[k]); }).join('')
      : '<div class="col-span-full p-10 text-center bg-sand rounded-2xl text-mute">' + emptyMsg + '</div>';
  }
  function renderWish() { var el = $('[data-wish-list]'); if (el && products) grid(getWish().filter(function (k) { return products[k]; }), el, 'No saved products yet. Tap the ♡ on any product.'); }
  function renderSearch() {
    var el = $('[data-search-results]'); if (!el || !products) return;
    var inp = $('[data-search-input]'), q = (inp.value || '').trim().toLowerCase(), note = $('[data-search-note]');
    var ids = Object.keys(products).filter(function (k) { var p = products[k]; return !q || (p.en + ' ' + p.cat + ' ' + (p.sub || '')).toLowerCase().indexOf(q) > -1; });
    note.textContent = q ? ids.length + ' result' + (ids.length === 1 ? '' : 's') + ' for "' + inp.value.trim() + '"' : 'All products';
    grid(ids, el, 'Nothing found. Try "condom", "lace" or "perfume".');
  }
  paintWish();
  if ($('[data-wish-list]') || $('[data-search-results]')) {
    var si = $('[data-search-input]');
    if (si) { si.value = new URLSearchParams(location.search).get('q') || ''; si.addEventListener('input', renderSearch); }
    fetch('assets/js/products.json').then(function (r) { return r.json(); }).then(function (d) { products = d; renderWish(); renderSearch(); });
  }

  /* ---------- sub-category capsule filter ---------- */
  $$('[data-fscope]').forEach(function (sc) {
    var caps = $$('[data-f]', sc), cards = $$('[data-sub]', sc), empty = $('[data-fempty]', sc);
    caps.forEach(function (b) {
      b.addEventListener('click', function () {
        var f = b.dataset.f, shown = 0;
        caps.forEach(function (c) {
          var on = c === b;
          c.setAttribute('aria-pressed', on);
          ['bg-ink', 'text-goldl', 'border-ink'].forEach(function (k) { c.classList.toggle(k, on); });
          ['bg-white', 'text-txt', 'border-line'].forEach(function (k) { c.classList.toggle(k, !on); });
        });
        cards.forEach(function (el) { var ok = f === 'all' || el.dataset.sub === f; el.classList.toggle('hidden', !ok); if (ok) shown++; });
        if (empty) empty.classList.toggle('hidden', shown > 0);
      });
    });
  });

  var gate = $('[data-agegate]');
  if (gate && localStorage.getItem('tsm_age18') !== '1') {
    gate.classList.remove('hidden');
    $('[data-age-yes]', gate).addEventListener('click', function () { localStorage.setItem('tsm_age18', '1'); gate.classList.add('hidden'); });
  }
  updateCount();
  if (lang === 'bn') applyLang();
})();
