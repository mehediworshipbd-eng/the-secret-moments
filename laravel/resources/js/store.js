/* The Secret Moments storefront (no framework). Cart + wishlist live in localStorage so
   every page can be served from the full-page cache; prices are always re-checked by the server. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var tk = function (n) { return '৳' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 }); };
  var T = window.TSM || {};
  function api(path, body, method) {
    return fetch(T.api + path, {
      method: method || (body ? 'POST' : 'GET'),
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': T.csrf, 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin', body: body ? JSON.stringify(body) : undefined
    }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; }); });
  }
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };

  /* ---------- mobile menu ---------- */
  var menu = $('[data-menu]');
  function setMenu(open) { if (!menu) return; menu.classList.toggle('hidden', !open); document.documentElement.style.overflow = open ? 'hidden' : ''; }
  $$('[data-menu-open]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); setMenu(menu.classList.contains('hidden')); }); });
  $$('[data-menu-close]').forEach(function (b) { b.addEventListener('click', function () { setMenu(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  var path = location.pathname.replace(/\/$/, '') || '/';
  $$('[data-tab]').forEach(function (a) {
    var on = a.dataset.tab === path || (a.dataset.tab === '/' && path === '');
    a.classList.toggle('text-goldd', on); a.classList.toggle('font-semibold', on); a.classList.toggle('text-mute', !on);
  });

  /* ---------- cart ---------- */
  function getCart() { try { return JSON.parse(localStorage.getItem('tsm_cart_v2')) || {}; } catch (e) { return {}; } }
  function getBoxes() { try { return JSON.parse(localStorage.getItem('tsm_boxes')) || []; } catch (e) { return []; } }
  function setCart(c) { localStorage.setItem('tsm_cart_v2', JSON.stringify(c)); updateCount(); }
  function add(id, qty) { if (!id) return; var c = getCart(); c[id] = Math.min(50, (c[id] || 0) + (qty || 1)); setCart(c); }
  function items() { var c = getCart(); return Object.keys(c).map(function (k) { return { variant_id: +k, qty: c[k] }; }); }
  function updateCount() { var c = getCart(), n = 0; Object.keys(c).forEach(function (k) { n += c[k]; }); $$('[data-cart-count]').forEach(function (el) { el.textContent = n; }); }
  var toastTimer;
  function toast(msg) { var t = $('[data-toast]'); if (!t) return; t.textContent = msg; t.style.opacity = '1'; clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.style.opacity = '0'; }, 1800); }
  function qtyValue() { var i = $('[data-qty-input]'); return i ? Math.max(1, parseInt(i.value, 10) || 1) : 1; }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-add]');
    if (a) {
      e.preventDefault();
      if (a.dataset.pick) { location.href = a.dataset.pick; return; } // product has sizes: choose on product page
      add(a.dataset.add, a.hasAttribute('data-with-qty') ? qtyValue() : 1);
      toast('Added to your bag ✓');
      return;
    }
    var buy = e.target.closest('[data-buy]');
    if (buy) { add(buy.dataset.buy, qtyValue()); return; }
    var q = e.target.closest('[data-qty]');
    if (q) { var i = $('[data-qty-input]'); i.value = Math.max(1, (parseInt(i.value, 10) || 1) + parseInt(q.dataset.qty, 10)); return; }
    if (e.target.closest('[data-add-bundle]')) {
      var ids = $$('[data-bundle]:checked').map(function (b) { return b.dataset.bundle; });
      ids.forEach(function (id) { add(id, 1); });
      if (ids.length > 1) { var bx = getBoxes(); bx.push(ids.map(Number)); localStorage.setItem('tsm_boxes', JSON.stringify(bx.slice(-20))); }
      toast('Secret Box added ✓');
      return;
    }
    var v = e.target.closest('[data-variant]');
    if (v) {
      $$('[data-variant]').forEach(function (b) {
        var on = b === v; b.setAttribute('aria-checked', on);
        ['bg-ink', 'text-goldl', 'border-ink'].forEach(function (k) { b.classList.toggle(k, on); });
        ['border-line', 'text-txt', 'bg-white'].forEach(function (k) { b.classList.toggle(k, !on); });
      });
      $('[data-price]').textContent = v.dataset.vprice;
      var cp = $('[data-compare]'); cp.textContent = v.dataset.vcompare; cp.classList.toggle('hidden', !v.dataset.vcompare);
      var st = +v.dataset.vstock, note = $('[data-stock-note]');
      note.textContent = st > 0 ? (st <= 5 ? 'Only ' + st + ' left in stock' : 'In stock') : 'Out of stock';
      note.className = 'text-[13px] ' + (st > 0 ? 'text-[#2F6B3A]' : 'text-[#8A2A2A]');
      $$('[data-main-add]').forEach(function (b) { if (b.hasAttribute('data-add')) b.dataset.add = v.dataset.variant; else b.dataset.buy = v.dataset.variant; });
      return;
    }
    var th = e.target.closest('[data-thumb]');
    if (th) { $('[data-main-img]').src = th.dataset.thumb; return; }
    var w = e.target.closest('[data-wish]');
    if (w) {
      var wl = getWish(), id = w.dataset.wish, k = wl.indexOf(id);
      if (k > -1) wl.splice(k, 1); else wl.push(id);
      localStorage.setItem('tsm_wish', JSON.stringify(wl)); paintWish();
      toast(k > -1 ? 'Removed from wishlist' : 'Saved to wishlist ♡');
      if ($('[data-wish-list]')) renderWish();
      return;
    }
    var ch = e.target.closest('[data-cart-qty]');
    if (ch) {
      var c = getCart(), cid = ch.dataset.id;
      c[cid] = (c[cid] || 0) + parseInt(ch.dataset.cartQty, 10);
      if (c[cid] <= 0 || ch.dataset.cartQty === 'x') delete c[cid];
      setCart(c); renderCart();
    }
  });

  function bundlePrice() {
    var total = 0; $$('[data-bundle]:checked').forEach(function (b) { total += +b.dataset.price; });
    var p = $('[data-bundle-price]'), t = $('[data-bundle-total]'), n = $$('[data-bundle]:checked').length;
    if (p) p.textContent = tk(Math.round(total * (n > 1 ? (100 - (+p.dataset.pct || 0)) / 100 : 1)));
    if (t) t.textContent = tk(total);
  }
  $$('[data-bundle]').forEach(function (b) { b.addEventListener('change', bundlePrice); });

  /* ---------- cart & checkout ---------- */
  var priced = null, couponDiscount = 0, freeShip = false;
  function renderCart() {
    var list = $('[data-cart-list]'), sum = $('[data-summary]');
    if (!list && !sum) return;
    api('/cart/validate', { items: items(), boxes: getBoxes(), suggest: !!list }).then(function (d) {
      priced = d;
      // keep local cart in sync with what the server accepted
      var c = {}; (d.lines || []).forEach(function (l) { c[l.variant_id] = l.qty; }); setCart(c);
      (d.errors || []).forEach(function (m) { toast(m); });
      $$('[data-subtotal]').forEach(function (el) { el.textContent = tk(d.subtotal || 0); });
      var box = d.box_discount || 0;
      var br = $('[data-box-row]'); if (br) { br.classList.toggle('hidden', !box); $('[data-box-discount]').textContent = '−' + tk(box); }
      if (list) {
        list.innerHTML = (d.lines || []).length ? d.lines.map(function (l) {
          return '<div class="flex items-center gap-4 p-3 bg-white border border-line rounded-xl">' +
            '<img src="' + l.image + '" alt="" width="72" height="72" class="w-[72px] h-[72px] object-cover rounded-lg">' +
            '<div class="flex-1 min-w-0"><a href="' + T.base + '/p/' + l.slug + '" class="text-txt">' + esc(l.name) + '</a>' + (l.variant ? '<div class="text-[13px] text-mute">' + esc(l.variant) + '</div>' : '') +
            '<div class="text-[14px] font-semibold mt-1">' + tk(l.price) + (l.price < l.regular_price ? ' <s class="text-mute font-normal">' + tk(l.regular_price) + '</s>' : '') + '</div>' +
            '<button class="text-[12px] text-mute underline mt-1" data-cart-qty="x" data-id="' + l.variant_id + '">Remove</button></div>' +
            '<div class="flex items-center border border-line rounded-full"><button class="w-10 h-10" data-cart-qty="-1" data-id="' + l.variant_id + '" aria-label="Less">−</button><span class="w-6 text-center">' + l.qty + '</span><button class="w-10 h-10" data-cart-qty="1" data-id="' + l.variant_id + '" aria-label="More">+</button></div></div>';
        }).join('') : '<div class="p-10 text-center bg-sand rounded-2xl"><p class="font-serif text-2xl">Your bag is empty</p><a href="' + T.base + '" class="btn-ink mt-4">START SHOPPING</a></div>';
        var sw = $('[data-cart-suggest-wrap]');
        if (sw) { sw.classList.toggle('hidden', !d.suggest); $('[data-cart-suggest]').innerHTML = d.suggest || ''; paintWish(); }
      }
      if (sum) {
        sum.innerHTML = (d.lines || []).map(function (l) {
          return '<div class="flex justify-between gap-3"><span>' + esc(l.name) + (l.variant ? ' (' + esc(l.variant) + ')' : '') + ' × ' + l.qty + '</span><span>' + tk(l.line_total) + '</span></div>';
        }).join('') || '<span class="text-mute">Your bag is empty. <a href="' + T.base + '">Shop now</a></span>';
        totals();
      }
    });
  }
  function totals() {
    if (!priced) return;
    var sub = priced.subtotal || 0, r = $('[data-ship]:checked'), ship = r ? +r.dataset.ship : 0, free = r ? +r.dataset.free : 0;
    if ((free && sub >= free) || freeShip || !(priced.lines || []).length) ship = 0;
    var disc = Math.min(sub, couponDiscount + (priced.box_discount || 0));
    $('[data-shipping]').textContent = ship ? tk(ship) : 'Free';
    $('[data-discount-row]').classList.toggle('hidden', !disc);
    $('[data-discount]').textContent = '−' + tk(disc);
    $('[data-total]').textContent = tk(Math.max(0, sub - disc + ship));
  }
  $$('[data-ship]').forEach(function (r) { r.addEventListener('change', totals); });

  var form = $('[data-checkout]');
  if (form) {
    var cmsg = $('[data-coupon-msg]');
    var applyCoupon = function () {
      var code = $('[data-coupon]').value.trim();
      if (!code) { couponDiscount = 0; freeShip = false; cmsg.classList.add('hidden'); totals(); return; }
      api('/coupon/apply', { code: code, items: items(), phone: form.phone.value }).then(function (r) {
        couponDiscount = r.ok ? r.discount : 0; freeShip = !!(r.ok && r.free_shipping);
        cmsg.textContent = r.message; cmsg.className = 'text-[13px] ' + (r.ok ? 'text-[#2F6B3A]' : 'text-[#8A2A2A]'); totals();
      });
    };
    $('[data-coupon-apply]').addEventListener('click', applyCoupon);
    var err = $('[data-error]'), btn = $('[data-submit]'), otpBox = $('[data-otp-box]'), otpIn = $('[data-otp-input]'), otpMsg = $('[data-otp-msg]');
    var verified = form.dataset.verifiedPhone || '';
    var showErr = function (m) { err.textContent = m; err.classList.toggle('hidden', !m); };
    var saveIncomplete = function () { if (/^01[3-9]\d{8}$/.test(form.phone.value)) api('/checkout/incomplete', { phone: form.phone.value, name: form.name.value, address: form.address.value, items: items() }); };
    form.phone.addEventListener('change', saveIncomplete);
    var sendOtp = function () {
      otpMsg.textContent = 'Sending code…';
      return api('/otp/send', { phone: form.phone.value, purpose: 'checkout' }).then(function (r) {
        otpBox.classList.remove('hidden'); $('[data-otp-phone]').textContent = form.phone.value;
        otpMsg.innerHTML = esc(r.message) + (r.dev_code ? ' <b class="text-txt">Code: ' + r.dev_code + '</b>' : '');
        if (!r.ok) showErr(r.message); else { otpIn.focus(); btn.textContent = 'VERIFY & CONFIRM ORDER'; }
      });
    };
    $('[data-otp-resend]').addEventListener('click', sendOtp);
    var place = function () {
      var fd = new FormData(form), body = {};
      fd.forEach(function (v, k) { body[k] = v; });
      body.items = items(); body.boxes = getBoxes();
      btn.disabled = true; btn.textContent = 'PLACING ORDER…';
      api('/checkout', body).then(function (r) {
        btn.disabled = false; btn.textContent = 'CONFIRM ORDER';
        if (r._status === 409 && r.otp_required) { sendOtp(); return; }
        if (r._status === 422) { showErr(Object.values(r.errors || {}).map(function (x) { return x[0]; }).join(' ') || r.message); return; }
        if (!r.redirect) { showErr(r.message || 'Something went wrong. Please try again or call us.'); return; }
        localStorage.removeItem('tsm_cart_v2'); localStorage.removeItem('tsm_boxes');
        location.href = r.redirect;
      }).catch(function () { btn.disabled = false; btn.textContent = 'CONFIRM ORDER'; showErr('Network problem. Please try again.'); });
    };
    form.addEventListener('submit', function (e) {
      e.preventDefault(); showErr('');
      if (!items().length) { showErr('Your bag is empty.'); return; }
      if (!form.reportValidity()) return;
      var needOtp = form.dataset.otp === '1' && verified !== form.phone.value;
      if (!needOtp) { place(); return; }
      if (otpBox.classList.contains('hidden') || !otpIn.value) { sendOtp(); return; }
      api('/otp/verify', { phone: form.phone.value, code: otpIn.value, purpose: 'checkout' }).then(function (r) {
        if (!r.ok) { otpMsg.textContent = r.message; return; }
        verified = form.phone.value; otpBox.classList.add('hidden'); place();
      });
    });
  }
  renderCart();
  if ($('[data-clear-cart="1"]')) { localStorage.removeItem('tsm_cart_v2'); localStorage.removeItem('tsm_boxes'); }

  /* ---------- phone OTP login ---------- */
  var lf = $('[data-login]');
  if (lf) {
    var step = 0, lm = $('[data-login-msg]');
    lf.addEventListener('submit', function (e) {
      e.preventDefault();
      if (step === 0) {
        api('/otp/send', { phone: lf.phone.value, purpose: 'login' }).then(function (r) {
          lm.innerHTML = esc(r.message) + (r.dev_code ? ' <b class="text-txt">Code: ' + r.dev_code + '</b>' : '');
          if (r.ok) { step = 1; $('[data-login-otp]').classList.remove('hidden'); $('[data-login-btn]').textContent = 'Log in'; lf.code.focus(); }
        });
      } else {
        api('/otp/verify', { phone: lf.phone.value, code: lf.code.value, purpose: 'login' }).then(function (r) { if (r.ok) location.reload(); else lm.textContent = r.message; });
      }
    });
  }

  /* ---------- hero slider ---------- */
  $$('[data-slider]').forEach(function (sl) {
    var tr = $('[data-track]', sl), dots = $$('[data-dot]', sl), sl_ = $$('[data-s]', sl), n = dots.length, cur = 1, timer, settle;
    if (n < 2) return;
    function left(k) { var e = sl_[k]; return e.offsetLeft - (tr.clientWidth - e.clientWidth) / 2; }
    function jump(k) { tr.style.scrollSnapType = 'none'; tr.scrollLeft = left(k); tr.offsetHeight; tr.style.scrollSnapType = ''; cur = k; }
    function go(k) { cur = k; tr.scrollTo({ left: left(k), behavior: 'smooth' }); }
    function nearest() { var best = 0, d = 1e9; sl_.forEach(function (e, k) { var x = Math.abs(left(k) - tr.scrollLeft); if (x < d) { d = x; best = k; } }); return best; }
    function mark() {
      var k = nearest(), real = (k - 1 + n) % n; cur = k;
      dots.forEach(function (d, i) { d.classList.toggle('w-6', i === real); d.classList.toggle('bg-goldd', i === real); d.classList.toggle('w-2', i !== real); d.classList.toggle('bg-[#CDAE6E]', i !== real); });
      clearTimeout(settle);
      settle = setTimeout(function () { var k2 = nearest(); if (k2 === 0) jump(n); else if (k2 === n + 1) jump(1); }, 160);
    }
    function play() { clearInterval(timer); if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; timer = setInterval(function () { go(cur + 1); }, 5000); }
    jump(1);
    window.addEventListener('resize', function () { jump(cur); });
    var raf; tr.addEventListener('scroll', function () { cancelAnimationFrame(raf); raf = requestAnimationFrame(mark); }, { passive: true });
    dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.dataset.dot + 1); play(); }); });
    $$('[data-slide]', sl).forEach(function (b) { b.addEventListener('click', function () { go(cur + (+b.dataset.slide)); play(); }); });
    sl.addEventListener('touchstart', function () { clearInterval(timer); }, { passive: true });
    sl.addEventListener('touchend', play, { passive: true });
    play();
  });

  /* ---------- product slider rows (delegated, so rows added later also work) ---------- */
  function pState(sl) {
    var tr = $('[data-ptrack]', sl), pv = $('[data-pprev]', sl), nx = $('[data-pnext]', sl);
    if (!tr || !pv) return;
    pv.disabled = tr.scrollLeft < 8;
    nx.disabled = tr.scrollLeft + tr.clientWidth >= tr.scrollWidth - 8;
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pprev],[data-pnext]');
    if (!b) return;
    var tr = $('[data-ptrack]', b.closest('[data-pslider]'));
    tr.scrollBy({ left: (b.hasAttribute('data-pnext') ? 1 : -1) * tr.clientWidth * 0.9, behavior: 'smooth' });
  });
  document.addEventListener('scroll', function (e) {
    var t = e.target; if (t.nodeType === 1 && t.hasAttribute('data-ptrack')) pState(t.closest('[data-pslider]'));
  }, { capture: true, passive: true });
  function pAll() { $$('[data-pslider]').forEach(pState); }
  pAll(); window.addEventListener('resize', pAll);
  window.addEventListener('load', pAll);

  /* ---------- header search ---------- */
  var sp = $('[data-search-panel]');
  $$('[data-search-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var open = sp.classList.toggle('grid-rows-[1fr]'); sp.classList.toggle('grid-rows-[0fr]', !open);
      $$('[data-search-toggle]').forEach(function (x) { x.setAttribute('aria-expanded', open); });
      $$('input,button', sp).forEach(function (el) { el.tabIndex = open ? 0 : -1; });
      if (open) setTimeout(function () { $('input', sp).focus(); }, 150);
    });
  });

  /* ---------- wishlist ---------- */
  function getWish() { try { return JSON.parse(localStorage.getItem('tsm_wish')) || []; } catch (e) { return []; } }
  function paintWish() { var wl = getWish(); $$('[data-wish]').forEach(function (b) { var s = b.querySelector('svg'); if (s) s.setAttribute('fill', wl.indexOf(b.dataset.wish) > -1 ? 'currentColor' : 'none'); }); }
  function renderWish() {
    var el = $('[data-wish-list]'); if (!el) return;
    var ids = getWish();
    if (!ids.length) { el.innerHTML = '<div class="col-span-full p-10 text-center bg-sand rounded-2xl text-mute">No saved products yet. Tap the ♡ on any product.</div>'; return; }
    api('/cards?ids=' + ids.join(',')).then(function (r) { el.innerHTML = r.html || ''; paintWish(); });
  }
  paintWish(); renderWish();

  /* ---------- sub-category capsule filter ---------- */
  $$('[data-fscope]').forEach(function (sc) {
    var caps = $$('[data-f]', sc), cards = $$('[data-sub]', sc), empty = $('[data-fempty]', sc);
    caps.forEach(function (b) {
      b.addEventListener('click', function () {
        var f = b.dataset.f, shown = 0;
        caps.forEach(function (c) {
          var on = c === b; c.setAttribute('aria-pressed', on);
          ['bg-ink', 'text-goldl', 'border-ink'].forEach(function (k) { c.classList.toggle(k, on); });
          ['bg-white', 'text-txt', 'border-line'].forEach(function (k) { c.classList.toggle(k, !on); });
        });
        cards.forEach(function (el) { var ok = f === 'all' || (' ' + el.dataset.sub + ' ').indexOf(' ' + f + ' ') > -1; el.classList.toggle('hidden', !ok); if (ok) shown++; });
        if (empty) empty.classList.toggle('hidden', shown > 0);
      });
    });
  });

  /* ---------- newsletter ---------- */
  $$('[data-newsletter]').forEach(function (f) {
    f.addEventListener('submit', function (e) { e.preventDefault(); api('/newsletter', { email: f.email.value }).then(function () { f.querySelector('button').textContent = '✓'; }); });
  });

  var gate = $('[data-agegate]');
  if (gate && localStorage.getItem('tsm_age18') !== '1') {
    gate.classList.remove('hidden');
    $('[data-age-yes]', gate).addEventListener('click', function () { localStorage.setItem('tsm_age18', '1'); gate.classList.add('hidden'); });
  }
  updateCount();
})();
