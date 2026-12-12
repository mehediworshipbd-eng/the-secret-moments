"""Static page generator for The Secret Moments client preview.

Run:  python3 tools/build.py && npm run build:css
Writes the .html pages in the repo root. Product data lives in PRODUCTS below;
later the Laravel dashboard will replace this with database content.
"""
import json
import os

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = "The Secret Moments"

CATS = [
    ("health-care", "Health Care", "হেলথ কেয়ার", "hc"),
    ("inner-garments", "Inner Garments", "ইনার গার্মেন্টস", "ig"),
    ("cosmetic", "Cosmetic", "কসমেটিকস", "co"),
    ("jewelry", "Jewelry", "জুয়েলারি", "je"),
    ("pets-food", "Pets Food", "পেটস ফুড", "pf"),
]
CAT = {c[0]: c for c in CATS}

SUBCATS = {
    "health-care": ["General", "Slimming Product", "Personal Lubricant", "Secret Care", "Condom / Contraceptive", "Breast Care", "Emergency Pill", "Pregnancy Strip", "Female Hygiene Care", "Personal Toy"],
    "inner-garments": ["Bras", "Panties", "Push Up", "Lace", "Strapless / Convertible", "Full Cover", "Balconette / Demi", "Wireless", "Thong / G-String", "Bikini", "Seamless"],
    "cosmetic": ["Eye Makeup", "Face Makeup", "Lips", "Brushes", "Fragrance", "Skin Care", "Bath & Body", "Hair Care", "Grooming Tools"],
    "jewelry": ["Pendants", "Earrings", "Rings", "Mangalsutra", "Bangles & Bracelets", "Necklaces", "Occasional"],
    "pets-food": ["Cat Food", "Dog Food", "Treats"],
}

# Demo products (sample names and prices for the client preview)
PRODUCTS = [
    dict(id=1, slug="lilac-bloom-lace-set", cat="inner-garments", en="Lilac Bloom Lace Set", bn="লাইল্যাক ব্লুম লেস সেট", price=1850, old=2200, img="p3", new=True, pairs=[4, 5, 2]),
    dict(id=2, slug="sky-lace-bralette-set", cat="inner-garments", en="Sky Lace Bralette Set", bn="স্কাই লেস ব্রালেট সেট", price=1650, old=1990, img="p2", new=True, pairs=[8, 5, 1]),
    dict(id=3, slug="burgundy-lace-gift-box", cat="inner-garments", en="Burgundy Lace Gift Box", bn="বারগান্ডি লেস গিফট বক্স", price=2450, old=2900, img="p4", new=False, pairs=[8, 9, 5]),
    dict(id=4, slug="amber-attar-perfume", cat="cosmetic", en="Amber Attar Perfume", bn="অ্যাম্বার আতর পারফিউম", price=1200, old=1500, img="p1", new=True, pairs=[5, 1, 7]),
    dict(id=5, slug="golden-argan-elixir", cat="cosmetic", en="Golden Argan Elixir", bn="গোল্ডেন আরগান এলিক্সির", price=1450, old=None, img="p5", new=False, pairs=[4, 1, 8]),
    dict(id=6, slug="emerald-oud-perfume", cat="cosmetic", en="Emerald Oud Perfume", bn="এমারেল্ড উদ পারফিউম", price=1750, old=2100, img="p6", new=False, pairs=[7, 5, 9]),
    dict(id=7, slug="royal-oud-eau-de-parfum", cat="cosmetic", en="Royal Oud Eau de Parfum", bn="রয়্যাল উদ ইও দ্য পারফাম", price=2200, old=None, img="p7", new=True, pairs=[6, 9, 5]),
    dict(id=8, slug="rose-heer-eau-de-parfum", cat="cosmetic", en="Rose Heer Eau de Parfum", bn="রোজ হির ইও দ্য পারফাম", price=2650, old=3100, img="p8", new=False, pairs=[3, 1, 5]),
    dict(id=9, slug="noir-gold-eau-de-parfum", cat="cosmetic", en="Noir Gold Eau de Parfum", bn="নোয়া গোল্ড ইও দ্য পারফাম", price=2950, old=None, img="p9", new=False, pairs=[7, 3, 5]),
]
P = {p["id"]: p for p in PRODUCTS}


def tk(n):
    return "৳" + f"{n:,}"


def t(en, bn):
    """English text with Bangla translation for the language switch."""
    return f'<span data-bn="{bn}">{en}</span>'


# ---------- icons ----------
def svg(path, size=22, sw=1.5, cls=""):
    return f'<svg aria-hidden="true" class="{cls}" width="{size}" height="{size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{sw}" stroke-linecap="round" stroke-linejoin="round">{path}</svg>'

I_SEARCH = '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>'
I_USER = '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>'
I_HEART = '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>'
I_BAG = '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'
I_HOME = '<path d="M4 11l8-7 8 7v9H4z"/>'
I_GRID = '<rect x="4" y="4" width="7" height="7"/><rect x="13" y="4" width="7" height="7"/><rect x="4" y="13" width="7" height="7"/><rect x="13" y="13" width="7" height="7"/>'
I_MENU = '<path d="M4 7h16M4 12h16M4 17h10"/>'
I_LOCK = '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>'
I_TRUCK = '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>'
I_CARD = '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/>'
I_SHIELD = '<path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="M9 12l2 2 4-4"/>'

BADGE_ICONS = {
    "hc": '<path d="M30 4 L52 12 V32 C52 46 42 56 30 62 C18 56 8 46 8 32 V12 Z"/><path d="M30 24 C26 18 17 20 17 28 C17 35 30 43 30 43 C30 43 43 35 43 28 C43 20 34 18 30 24 Z"/><path d="M4 50 C10 50 14 54 16 60 M56 50 C50 50 46 54 44 60"/>',
    "ig": '<path d="M4 18 L10 4 M56 18 L50 4"/><path d="M4 18 C14 18 22 24 26 34 C28 38 32 38 34 34 C38 24 46 18 56 18"/><path d="M4 18 C4 30 10 38 22 40 C26 40 28 38 30 36 C32 38 34 40 38 40 C50 38 56 30 56 18"/><path d="M8 26 q3 3 6 0 q3 3 6 0 M40 26 q3 3 6 0 q3 3 6 0"/><path d="M14 46 C22 52 38 52 46 46"/><circle cx="30" cy="52" r="1.6"/>',
    "co": '<rect x="6" y="30" width="16" height="28" rx="2"/><path d="M9 30 V20 L14 12 L19 20 V30"/><path d="M6 40 H22"/><path d="M34 26 H54 V58 H34 Z"/><path d="M38 26 V18 H50 V26"/><rect x="41" y="10" width="6" height="8"/><path d="M34 38 H54 M40 46 L48 46"/>',
    "je": '<circle cx="30" cy="40" r="17"/><circle cx="30" cy="40" r="12"/><path d="M20 12 L26 4 H34 L40 12 L30 24 Z"/><path d="M20 12 H40 M26 4 L30 12 L34 4 M30 12 V24"/><path d="M8 8 l2 4 4 2 -4 2 -2 4 -2 -4 -4 -2 4 -2z"/>',
    "pf": '<path d="M6 40 H54 C54 52 44 58 30 58 C16 58 6 52 6 40 Z"/><path d="M4 40 H56"/><ellipse cx="30" cy="22" rx="7" ry="6"/><ellipse cx="17" cy="12" rx="4" ry="5"/><ellipse cx="43" cy="12" rx="4" ry="5"/><ellipse cx="24" cy="6" rx="3.5" ry="4.5"/><ellipse cx="36" cy="6" rx="3.5" ry="4.5"/>',
}


def svg_gold(key, n, w=40):
    return (f'<svg aria-hidden="true" width="{w}" height="{w}" viewBox="0 0 60 62"><defs><linearGradient id="gl{n}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#C9973A"/><stop offset=".45" stop-color="#FFF0A8"/><stop offset="1" stop-color="#B27E2B"/></linearGradient></defs>'
            f'<g fill="none" stroke="url(#gl{n})" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{BADGE_ICONS[key]}</g></svg>')


def badge(key, n, w=92):
    h = round(w * 120 / 104)
    return (f'<svg aria-hidden="true" width="{w}" height="{h}" viewBox="0 0 104 120"><defs><linearGradient id="gg{n}" x1="0" y1="0" x2="1" y2="1">'
            f'<stop offset="0" stop-color="#B27E2B"/><stop offset=".35" stop-color="#F9E380"/><stop offset=".65" stop-color="#FFF18D"/><stop offset="1" stop-color="#996B28"/></linearGradient></defs>'
            f'<path d="M52 4 L56 10 L52 16 L48 10 Z" fill="url(#gg{n})"/><path d="M6 116 V52 Q6 22 52 16 Q98 22 98 52 V116 Z" fill="#16110C" stroke="url(#gg{n})" stroke-width="2.5"/>'
            f'<path d="M13 110 V54 Q13 30 52 24 Q91 30 91 54 V110 Z" fill="none" stroke="url(#gg{n})" stroke-width=".8" opacity=".8"/>'
            f'<g transform="translate(22 38)" fill="none" stroke="url(#gg{n})" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{BADGE_ICONS[key]}</g></svg>')

LANTERN = '<svg aria-hidden="true" width="70" height="150" viewBox="0 0 70 150" fill="none" stroke="#B8913F" stroke-width="1.2"><path d="M35 0v34"/><circle cx="35" cy="38" r="4"/><path d="M24 50h22l-4-8H28z"/><path d="M22 50c-6 10-6 50 0 64h26c6-14 6-54 0-64z"/><path d="M35 54v56M27 58c-3 12-3 36 0 50M43 58c3 12 3 36 0 50"/><path d="M26 114h18l-3 10H29z"/><path d="M35 124v10"/><path d="M35 134l-3 6h6z"/></svg>'
ARCH = '<svg aria-hidden="true" width="260" height="360" viewBox="0 0 260 360" fill="none" stroke="#B8913F" stroke-width="1" opacity=".5"><path d="M10 360V140Q10 40 130 6Q250 40 250 140V360"/><path d="M26 360V146Q26 56 130 24Q234 56 234 146V360"/></svg>'
STAR = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 20 20"><path d="M10 0l2.4 7.6L20 10l-7.6 2.4L10 20l-2.4-7.6L0 10l7.6-2.4z" fill="#B8913F" opacity=".75"/></svg>'


# ---------- layout ----------
def head(title, desc, canonical):
    return f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{title}</title>
<meta name="claude:search" content="A luxury e-commerce website preview for The Secret Moments, a Bangladeshi shop for health care, inner garments, cosmetics, jewelry and pet food. Shoppers browse categories, open products, add items and Secret Box bundles to a bag and check out with cash on delivery. Black and gold header, cream pages, gold Arabian line art and serif type.">
<meta name="description" content="{desc}">
<meta name="theme-color" content="#16110C">
<link rel="canonical" href="{canonical}">
<meta property="og:title" content="{title}">
<meta property="og:description" content="{desc}">
<meta property="og:type" content="website">
<link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Pinyon+Script&family=Jost:wght@400;500;600&family=Hind+Siliguri:wght@400;600&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
<script defer src="assets/js/app.js"></script>
</head>
<body class="pb-[72px] md:pb-0">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-white p-2 z-50">Skip to content</a>
'''


def header():
    nav = "".join(f'<a href="category-{c[0]}.html" class="text-goldl hover:text-[#F9E380]">{t(c[1], c[2])}</a>' for c in CATS)
    return f'''<div class="bg-sand text-[11px] md:text-[12px] text-[#5A4632] py-1.5 md:py-2 px-4 flex flex-wrap justify-center gap-x-8 gap-y-1">
<span>{t("Discreet packaging, always", "সবসময় গোপন প্যাকেজিং")}</span>
<span class="hidden sm:inline">{t("Cash on delivery all over Bangladesh", "সারা বাংলাদেশে ক্যাশ অন ডেলিভারি")}</span>
<span class="hidden sm:inline">{t("100% privacy guaranteed", "গোপনীয়তা ১০০% নিশ্চিত")}</span>
</div>
<header class="sticky top-0 z-40 bg-ink">
<div class="max-w-[1240px] mx-auto px-3 md:px-6 py-2 flex items-center gap-3">
<div class="md:flex-1 flex items-center gap-2">
<button class="md:hidden w-10 h-11 grid place-items-center text-goldl" aria-label="Open menu" data-menu-open>{svg(I_MENU)}</button>
<nav class="hidden md:flex flex-wrap gap-x-6 gap-y-1 text-[14px]" aria-label="Main">{nav}</nav>
</div>
<a href="index.html" aria-label="{SITE} home" class="shrink-0 mr-auto md:mr-0"><img src="assets/img/logo.svg" alt="{SITE}" width="134" height="76" class="h-[54px] md:h-[74px] w-auto"></a>
<div class="md:flex-1 flex justify-end items-center">
<button class="hidden sm:inline-flex items-center min-h-[44px] px-3 whitespace-nowrap text-[12px] text-goldl border border-[#6B5228] rounded-full mr-1" data-lang-toggle aria-label="Switch language">বাংলা | EN</button>
<a href="#search" class="w-10 md:w-11 h-11 grid place-items-center text-goldl" aria-label="Search">{svg(I_SEARCH)}</a>
<a href="#" class="w-10 md:w-11 h-11 grid place-items-center text-goldl" aria-label="Wishlist">{svg(I_HEART)}</a>
<a href="cart.html" class="relative w-11 h-11 grid place-items-center text-goldl" aria-label="Bag">{svg(I_BAG)}<span data-cart-count class="absolute top-1 right-0 min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-[#1A1008] text-[11px] font-semibold grid place-items-center">0</span></a>
</div>
</div>
<div class="gold-line"></div>
<div class="md:hidden hidden bg-ink border-t border-[#3A2A17] px-4 pb-4" data-menu>
<nav class="flex flex-col text-[15px]" aria-label="Mobile">{"".join(f'<a href="category-{c[0]}.html" class="py-3 border-b border-[#2E2418] text-goldl">{t(c[1], c[2])}</a>' for c in CATS)}<a href="cart.html" class="py-3 border-b border-[#2E2418] text-goldl">{t("My bag", "আমার ব্যাগ")}</a><button class="py-3 text-left text-goldl" data-lang-toggle>বাংলা | English</button></nav>
</div>
</header>
<main id="main">
'''


def footer():
    cats = "".join(f'<a href="category-{c[0]}.html" class="text-[#D9C08A]">{t(c[1], c[2])}</a>' for c in CATS)
    return f'''</main>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-10">
<div class="bg-[#FCF8F0] border border-line rounded-xl p-3 md:p-6 grid grid-cols-4 gap-2 md:gap-5 text-[11px] md:text-[13px] text-[#5A4632] [&>div]:flex-col [&>div]:items-center [&>div]:text-center md:[&>div]:flex-row md:[&>div]:items-start md:[&>div]:text-left [&_div>div]:hidden md:[&_div>div]:block [&_b]:hidden md:[&_b]:block">
<div class="flex gap-3 items-start"><span class="text-goldd">{svg(I_LOCK, 26)}</span><span class="md:hidden">{t("Discreet", "গোপন")}</span><div><b class="block text-txt tracking-wide">{t("Discreet packaging", "গোপন প্যাকেজিং")}</b>{t("No product name on the box", "বক্সে পণ্যের নাম থাকে না")}</div></div>
<div class="flex gap-3 items-start"><span class="text-goldd">{svg(I_TRUCK, 26)}</span><span class="md:hidden">{t("Fast delivery", "দ্রুত ডেলিভারি")}</span><div><b class="block text-txt tracking-wide">{t("Fast delivery", "দ্রুত ডেলিভারি")}</b>Steadfast · Pathao · RedX</div></div>
<div class="flex gap-3 items-start"><span class="text-goldd">{svg(I_CARD, 26)}</span><span class="md:hidden">{t("Secure payment", "নিরাপদ পেমেন্ট")}</span><div><b class="block text-txt tracking-wide">{t("Secure payment", "নিরাপদ পেমেন্ট")}</b>{t("Cash on delivery or SSLCommerz", "ক্যাশ অন ডেলিভারি বা SSLCommerz")}</div></div>
<div class="flex gap-3 items-start"><span class="text-goldd">{svg(I_SHIELD, 26)}</span><span class="md:hidden">{t("100% original", "১০০% অরিজিনাল")}</span><div><b class="block text-txt tracking-wide">{t("100% original", "১০০% অরিজিনাল")}</b>{t("Authentic products only", "শুধু আসল পণ্য")}</div></div>
</div>
</section>
<footer class="bg-ink text-[#D9C08A]">
<div class="gold-line"></div>
<div class="max-w-[1160px] mx-auto px-6 py-12 grid gap-10 md:grid-cols-4 text-[14px]">
<div><img src="assets/img/logo.svg" alt="{SITE}" width="200" height="114" loading="lazy" class="w-[200px] h-auto"></div>
<div class="flex flex-col gap-2"><b class="text-[#F5ECD9] font-serif text-lg">{t("Shop", "শপ")}</b>{cats}</div>
<div class="flex flex-col gap-2"><b class="text-[#F5ECD9] font-serif text-lg">{t("Help", "সাহায্য")}</b><a href="#" class="text-[#D9C08A]">{t("Track order", "অর্ডার ট্র্যাক")}</a><a href="#" class="text-[#D9C08A]">{t("Delivery &amp; returns", "ডেলিভারি ও রিটার্ন")}</a><a href="#" class="text-[#D9C08A]">{t("Privacy policy", "প্রাইভেসি পলিসি")}</a><a href="#" class="text-[#D9C08A]">{t("Contact", "যোগাযোগ")}</a></div>
<form class="flex flex-col gap-2" onsubmit="event.preventDefault();this.querySelector('button').textContent='✓';">
<b class="text-[#F5ECD9] font-serif text-lg">{t("Secret offers by email", "ইমেইলে সিক্রেট অফার")}</b>
<label for="nl" class="text-[13px]">{t("Email address", "ইমেইল ঠিকানা")}</label>
<div class="flex gap-2"><input id="nl" type="email" required placeholder="you@example.com" class="flex-1 min-w-0 min-h-[44px] px-4 rounded-full bg-[#221A12] border border-[#6B5228] text-[#F5ECD9] placeholder:text-[#8F7E64]"><button class="btn-gold rounded-full px-5">{t("Join", "যোগ দিন")}</button></div>
</form>
</div>
<div class="border-t border-[#2E2418] text-center text-[12px] text-[#A8977A] py-4">© 2026 {SITE}. {t("All rights reserved.", "সর্বস্বত্ব সংরক্ষিত।")}</div>
</footer>
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-line grid grid-cols-5 text-[11px] pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(90,60,20,.08)]" aria-label="App" data-appnav>
<a href="index.html" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="home">{svg(I_HOME)}{t("Home", "হোম")}</a>
<button class="flex flex-col items-center gap-0.5 py-2 text-mute" data-menu-open>{svg(I_GRID)}{t("Shop", "শপ")}</button>
<a href="#" class="flex flex-col items-center gap-0.5 py-2 text-mute">{svg(I_HEART)}{t("Wishlist", "উইশলিস্ট")}</a>
<a href="cart.html" class="relative flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="cart">{svg(I_BAG)}<span data-cart-count class="absolute top-1 left-1/2 ml-1 min-w-[17px] h-[17px] px-1 rounded-full bg-[#B3261E] text-white text-[10px] grid place-items-center">0</span>{t("Cart", "কার্ট")}</a>
<a href="#" class="flex flex-col items-center gap-0.5 py-2 text-mute">{svg(I_USER)}{t("Account", "অ্যাকাউন্ট")}</a>
</nav>
<div data-toast class="fixed left-1/2 -translate-x-1/2 bottom-24 md:bottom-8 z-50 bg-ink text-goldl px-5 py-3 rounded-full shadow-lift text-sm opacity-0 pointer-events-none transition-opacity"></div>
</body>
</html>
'''


def product_card(p, lazy=True, size="md"):
    cat = CAT[p["cat"]]
    off = round((1 - p["price"] / p["old"]) * 100) if p["old"] else 0
    tag = f'<span class="absolute top-2.5 left-2.5 bg-gradient-to-br from-[#F3D98B] to-[#C9A24A] text-[#1A1008] text-[11px] font-semibold px-2 py-0.5 rounded-full">-{off}%</span>' if off else (f'<span class="absolute top-2.5 left-2.5 bg-ink text-goldl text-[10px] tracking-[.14em] px-2 py-1 rounded-full">{t("NEW", "নতুন")}</span>' if p["new"] else "")
    old = f'<s class="text-mute text-[12px] md:text-[13px] font-normal ml-1.5">{tk(p["old"])}</s>' if p["old"] else ""
    return f'''<article class="group w-full flex flex-col bg-white border border-line rounded-2xl p-2 md:p-2.5 shadow-soft">
<div class="relative">
<a href="product-{p["slug"]}.html" class="block overflow-hidden rounded-xl">
<img src="assets/img/{p["img"]}-sm.webp" srcset="assets/img/{p["img"]}-sm.webp 420w, assets/img/{p["img"]}.webp 800w" sizes="(min-width:768px) 25vw, 50vw" alt="{p["en"]}" width="420" height="525" {'loading="lazy" decoding="async"' if lazy else 'fetchpriority="high"'} class="w-full aspect-[4/5] object-cover bg-tile transition-transform duration-500 group-hover:scale-[1.04]">
</a>
{tag}
<button class="absolute top-1.5 right-1.5 w-9 h-9 rounded-full bg-white/90 text-goldd grid place-items-center" aria-label="Save {p["en"]}" data-wish>{svg(I_HEART, 17)}</button>
</div>
<div class="px-1 pt-2 flex flex-col gap-1 flex-1">
<span class="text-[10px] md:text-[11px] tracking-[.14em] text-[#9A7428] uppercase">{t(cat[1], cat[2])}</span>
<a href="product-{p["slug"]}.html" class="text-[14px] md:text-[15px] text-txt leading-snug font-medium">{t(p["en"], p["bn"])}</a>
<span class="text-[15px] font-semibold text-[#8A2A2A] mt-auto">{tk(p["price"])}{old}</span>
</div>
<button class="mt-2 min-h-[40px] rounded-full text-[13px] font-medium text-[#1A1008] flex items-center justify-center gap-1.5 shadow-soft" style="background:linear-gradient(135deg,#C9A24A,#F3D98B 50%,#C9A24A)" aria-label="Add {p["en"]} to bag" data-add="{p["id"]}">{svg(I_BAG, 16, 1.8)}{t("Add to Cart", "কার্টে যোগ")}</button>
</article>'''


def sec_head(en, bn, link=None):
    right = f'<a href="{link}" class="text-[14px] text-txt">{t("View all →", "সব দেখুন →")}</a>' if link else '<span></span>'
    return f'<div class="flex items-center justify-between gap-3 mb-4 md:mb-6"><span class="hidden md:block w-24"></span><div class="flex items-center gap-3">{STAR}<h2 class="h-sec">{t(en, bn)}</h2>{STAR}</div>{right}</div>'


ARCH_OUT = "M4 125V52C4 42 10 37 20 36C18 28 22 22 32 21C34 14 42 10 50 1C58 10 66 14 68 21C78 22 82 28 80 36C90 37 96 42 96 52V125Z"
ARCH_IN = "M12 125V55C12 48 16 44 25 44C24 36 28 30 37 29C39 22 45 18 50 12C55 18 61 22 63 29C72 30 76 36 75 44C84 44 88 48 88 55V125Z"


def arch_tile(key, n):
    return (f'<svg aria-hidden="true" viewBox="0 0 100 125" class="w-full h-auto drop-shadow-[0_8px_12px_rgba(90,60,20,.35)]"><defs>'
            f'<linearGradient id="ao{n}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8C6320"/><stop offset=".3" stop-color="#F9E380"/><stop offset=".55" stop-color="#B88A35"/><stop offset=".8" stop-color="#FFF0B0"/><stop offset="1" stop-color="#8C6320"/></linearGradient>'
            f'<radialGradient id="ai{n}" cx=".5" cy=".35" r=".8"><stop offset="0" stop-color="#3A2A17"/><stop offset=".6" stop-color="#16110C"/><stop offset="1" stop-color="#0B0805"/></radialGradient></defs>'
            f'<path d="{ARCH_OUT}" fill="url(#ao{n})"/><path d="M8 125V53C8 45 13 40 22 40C21 32 25 26 34.5 25C36.5 18 43.5 14 50 6.5C56.5 14 63.5 18 65.5 25C75 26 79 32 78 40C87 40 92 45 92 53V125" fill="none" stroke="#5A3E14" stroke-width=".8" opacity=".6"/>'
            f'<path d="{ARCH_IN}" fill="url(#ai{n})" stroke="#F3D98B" stroke-width="1"/>'
            f'<path d="M50 0l2 3-2 3-2-3z" fill="#FFF0B0"/>'
            f'<g transform="translate(29 60) scale(.7)" fill="none" stroke="url(#ao{n})" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">{BADGE_ICONS[key]}</g></svg>')


def mcat_cards():
    out = []
    for i, c in enumerate(CATS):
        out.append(f'<a href="category-{c[0]}.html" class="flex flex-col items-center gap-1.5 text-center">'
                   f'<span class="block w-full max-w-[66px]">{arch_tile(c[3], 30 + i)}</span>'
                   f'<span class="font-serif text-[13px] font-semibold leading-[1.1] text-txt">{c[1]}</span></a>')
    return "".join(out)


def cat_cards():
    out = []
    for i, (slug, en, bn, key) in enumerate(CATS):
        out.append(f'<a href="category-{slug}.html" class="shrink-0 w-[150px] snap-start lg:w-auto bg-white border border-line rounded-2xl px-3 pt-6 pb-5 flex flex-col items-center gap-2 text-center shadow-soft text-txt hover:-translate-y-1 transition-transform">'
                   f'{badge(key, i)}<span class="font-serif text-[21px] md:text-[23px] font-semibold leading-tight mt-1">{en}</span><span class="text-[13px] text-mute">{bn}</span>'
                   f'<span class="text-[11px] tracking-[.16em] text-goldd">{t("SHOP NOW →", "এখনই কিনুন →")}</span></a>')
    return "".join(out)


def discreet_band():
    return f'''<section class="max-w-[1160px] mx-auto px-4 md:px-6 pt-4">
<div class="relative overflow-hidden rounded-2xl bg-ink text-[#F5ECD9] flex items-center gap-4 p-5 md:p-8">
<svg aria-hidden="true" width="64" height="72" viewBox="0 0 64 72" class="shrink-0"><defs><linearGradient id="gdb" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#B27E2B"/><stop offset=".5" stop-color="#F9E380"/><stop offset="1" stop-color="#996B28"/></linearGradient></defs><path d="M32 3l26 9v22c0 18-12 30-26 35C18 64 6 52 6 34V12z" fill="none" stroke="url(#gdb)" stroke-width="2.5"/><rect x="21" y="33" width="22" height="17" rx="3" fill="url(#gdb)"/><path d="M25 33v-5a7 7 0 0 1 14 0v5" fill="none" stroke="url(#gdb)" stroke-width="2.5"/></svg>
<div class="flex-1"><h2 class="font-serif text-[24px] md:text-3xl font-semibold text-goldl leading-tight">{t("Discreet Packaging", "গোপন প্যাকেজিং")}</h2><p class="text-[13px] md:text-[15px] text-[#D9C08A]">{t("Your privacy, our priority. No product name on the box.", "আপনার গোপনীয়তাই আমাদের অগ্রাধিকার। বক্সে কোনো নাম থাকে না।")}</p></div>
<div class="absolute -right-6 -bottom-8 opacity-30 hidden sm:block">{LANTERN}</div>
</div>
</section>'''


def secret_box():
    return f'''<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<div class="flex flex-col md:flex-row rounded-2xl overflow-hidden bg-sand">
<img src="assets/img/p4.webp" alt="Gold Secret Box gift set" width="800" height="1000" loading="lazy" class="md:w-1/2 h-[300px] md:h-[400px] object-cover object-[50%_40%]">
<div class="relative md:w-1/2 p-8 md:p-12 flex flex-col gap-3 justify-center">
<div class="absolute right-6 top-4 hidden sm:block">{LANTERN}</div>
<span class="font-script text-[32px] text-[#A27A2E]">{t("Our signature", "আমাদের সিগনেচার")}</span>
<h2 class="font-serif font-semibold text-4xl text-txt">The Secret Box</h2>
<p class="text-[15px] text-[#5A4632] max-w-sm">{t("Pick an item, we add its perfect pairs and wrap it in gold. A plain outer box, a palace inside.", "একটি পণ্য বাছুন, আমরা তার সাথে মানানসই পণ্য যোগ করে সোনালি বক্সে মুড়িয়ে দেব। একসাথে কিনুন, বেশি সাশ্রয়।")}</p>
<a href="product-lilac-bloom-lace-set.html#together" class="btn-gold self-start mt-2">{t("BUILD MY BOX · SAVE 10%", "আমার বক্স বানান · ১০% সাশ্রয়")}</a>
</div>
</div>
</section>'''


HERO_SLIDES = [
    dict(img="riad", pos="50% 45%", eyebrow=("Welcome to the palace", "প্রাসাদে স্বাগতম"), title="Where Secrets<br>Feel Royal",
         text=("Premium care, intimates and beauty, delivered privately to your door.", "প্রিমিয়াম কেয়ার, ইনার আর বিউটি, গোপনে পৌঁছে যাবে আপনার দরজায়।"),
         cta=("SHOP NOW", "এখনই কিনুন"), href="category-inner-garments.html"),
    dict(img="p8", pos="50% 40%", eyebrow=("Arabian fragrance", "অ্যারাবিয়ান সুগন্ধি"), title="Scents of<br>a Golden Night",
         text=("Oud, amber and rose, bottled like treasure.", "উদ, অ্যাম্বার আর গোলাপ, গুপ্তধনের মতো বোতলে।"),
         cta=("DISCOVER PERFUMES", "পারফিউম দেখুন"), href="category-cosmetic.html"),
    dict(img="p4", pos="50% 45%", eyebrow=("Secret nights", "সিক্রেট নাইটস"), title="Lace, Wrapped<br>in Gold",
         text=("Elegant intimates in a gift box, with no name on the parcel.", "গিফট বক্সে এলিগ্যান্ট ইনার, পার্সেলে কোনো নাম থাকে না।"),
         cta=("SHOP INTIMATES", "ইনার দেখুন"), href="category-inner-garments.html"),
]

ARCH_FRAME = '<svg aria-hidden="true" class="absolute -inset-y-3 md:-inset-y-6 -left-4 md:-left-10 h-[calc(100%+24px)] md:h-[calc(100%+48px)] w-auto pointer-events-none" viewBox="0 0 300 420" preserveAspectRatio="xMinYMid meet" fill="none" stroke="#B8913F"><path d="M8 420V150Q8 52 150 8Q292 52 292 150V420" stroke-width="1.4" opacity=".55"/><path d="M22 420V156Q22 66 150 26Q278 66 278 156V420" stroke-width=".8" opacity=".4"/><path d="M150 8V-4" stroke-width="1.4" opacity=".55"/><path d="M150 -10l4 6-4 6-4-6z" fill="#B8913F" opacity=".7"/></svg>'
PATTERN = '<svg aria-hidden="true" class="absolute inset-y-0 left-0 w-full md:w-1/2 h-full opacity-[.07] pointer-events-none"><defs><pattern id="hp" width="56" height="56" patternUnits="userSpaceOnUse"><path d="M28 4l6 16 16 6-16 6-6 16-6-16-16-6 16-6z" fill="none" stroke="#8A6420" stroke-width="1"/><rect x="18" y="18" width="20" height="20" transform="rotate(45 28 28)" fill="none" stroke="#8A6420" stroke-width=".8"/></pattern></defs><rect width="100%" height="100%" fill="url(#hp)"/></svg>'
DIVIDER = '<div aria-hidden="true" class="flex items-center gap-2"><span class="w-10 h-px bg-gradient-to-r from-transparent to-[#B8913F]"></span><svg width="14" height="14" viewBox="0 0 20 20"><path d="M10 0l2.4 7.6L20 10l-7.6 2.4L10 20l-2.4-7.6L0 10l7.6-2.4z" fill="#B8913F"/></svg><span class="w-10 h-px bg-gradient-to-l from-transparent to-[#B8913F]"></span></div>'


def hero_slider():
    slides = []
    for i, h in enumerate(HERO_SLIDES):
        load = 'fetchpriority="high"' if i == 0 else 'loading="lazy" decoding="async"'
        tag = "h1" if i == 0 else "h2"
        slides.append(f'''<div class="relative shrink-0 w-full snap-start h-[230px] md:h-[600px] overflow-hidden bg-cream" role="group" aria-roledescription="slide" aria-label="{i + 1} of {len(HERO_SLIDES)}">
<img src="assets/img/{h["img"]}.webp" srcset="assets/img/{h["img"]}-sm.webp 420w, assets/img/{h["img"]}.webp 800w" sizes="(min-width:768px) 65vw, 90vw" alt="" width="800" height="1000" {load} class="absolute right-0 top-0 h-full w-[88%] md:w-[66%] object-cover" style="object-position:{h["pos"]}">
<div class="absolute inset-0 md:hidden" style="background:linear-gradient(90deg,#FBF6EC 0%,#FBF6EC 34%,rgba(251,246,236,.9) 52%,rgba(251,246,236,.35) 78%,rgba(251,246,236,0) 100%)"></div>
<div class="absolute inset-0 hidden md:block" style="background:linear-gradient(90deg,#FBF6EC 0%,#FBF6EC 34%,rgba(251,246,236,.92) 44%,rgba(251,246,236,.45) 58%,rgba(251,246,236,0) 72%)"></div>
<div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-[#FBF6EC]/70 to-transparent"></div>
{PATTERN}
<div class="absolute left-3 top-0 hidden md:block">{LANTERN}</div>
<div class="relative h-full max-w-[1240px] mx-auto px-5 md:px-16 flex items-center">
<div class="relative w-[62%] md:w-[40%] py-4 md:py-10 pl-1 md:pl-8 flex flex-col gap-1.5 md:gap-4">
{ARCH_FRAME}
<span class="relative font-script text-[18px] md:text-[38px] leading-none text-[#A27A2E]">{t(*h["eyebrow"])}</span>
<{tag} class="relative font-serif font-semibold text-[24px] md:text-[60px] leading-[1.02] text-txt">{h["title"]}</{tag}>
<div class="relative hidden md:block">{DIVIDER}</div>
<p class="relative hidden md:block text-[13px] md:text-[16px] leading-relaxed text-[#5A4632] max-w-sm">{t(*h["text"])}</p>
<a href="{h["href"]}" class="relative btn-gold self-start whitespace-nowrap rounded-full min-h-[36px] md:min-h-[44px] px-4 md:px-7 tracking-[.08em] md:tracking-[.12em] text-[11px] md:text-sm mt-1">{t(*h["cta"])}</a>
</div>
</div>
</div>''')
    dots = "".join(f'<button class="h-2 rounded-full transition-all {"w-6 bg-goldd" if i == 0 else "w-2 bg-[#CDAE6E]"}" aria-label="Slide {i + 1}" data-dot="{i}"></button>' for i in range(len(HERO_SLIDES)))
    def arrow(d, lab, p):
        path = '<path d="M9 6l6 6-6 6"/>' if p == "1" else '<path d="M15 6l-6 6 6 6"/>'
        return f'<button class="hidden md:grid absolute top-1/2 -translate-y-1/2 {d} w-12 h-12 rounded-full bg-white/90 border border-[#CDAE6E] text-goldd place-items-center shadow-soft z-10" aria-label="{lab}" data-slide="{p}">{svg(path, 20)}</button>'
    return f'''<section class="relative mx-4 mt-3 md:mx-0 md:mt-0 rounded-3xl md:rounded-none overflow-hidden shadow-lift md:shadow-none" aria-roledescription="carousel" aria-label="Featured" data-slider>
<div class="flex overflow-x-auto snap-x snap-mandatory no-sb" data-track>{"".join(slides)}</div>
{arrow("left-5", "Previous slide", "-1")}{arrow("right-5", "Next slide", "1")}
<div class="absolute bottom-2.5 md:bottom-4 left-1/2 -translate-x-1/2 flex gap-2 z-10">{dots}</div>
<div class="absolute bottom-0 inset-x-0 gold-line hidden md:block"></div>
</section>'''


# ---------- pages ----------
def page_index():
    hero = f'''<section class="hidden md:block relative overflow-hidden bg-gradient-to-b from-cream to-[#F2E6CF]">
<div class="absolute left-4 top-4 hidden md:block">{LANTERN}</div>
<div class="absolute right-8 top-0 hidden md:block">{LANTERN}</div>
<div class="absolute right-24 -bottom-3 hidden lg:block">{ARCH}</div>
<div class="relative max-w-[1240px] mx-auto px-5 md:px-6 py-10 md:py-16 flex flex-col md:flex-row items-center gap-10">
<div class="md:w-1/2 md:pl-14 flex flex-col gap-4 text-center md:text-left items-center md:items-start">
<span class="font-script text-[32px] md:text-[40px] text-[#A27A2E] leading-none">{t("Arabian Nights Collection", "অ্যারাবিয়ান নাইটস কালেকশন")}</span>
<h1 class="font-serif font-semibold text-[44px] md:text-[64px] leading-[1.05] text-txt">Secret Nights,<br>Golden Moments</h1>
<p class="text-[16px] leading-relaxed text-[#5A4632] max-w-md">{t("Soft lace, gentle care and gold details, delivered privately to your door.", "নরম লেস, যত্নের পণ্য আর সোনালি ছোঁয়া, গোপনে পৌঁছে যাবে আপনার দরজায়।")}</p>
<a href="category-inner-garments.html" class="btn-gold mt-2">{t("SHOP NOW", "এখনই কিনুন")}</a>
</div>
<div class="md:w-1/2 relative h-[360px] md:h-[440px] w-full max-w-[460px]">
<div class="absolute left-[4%] top-0 w-[56%] bg-white p-2.5 pb-8 shadow-lift -rotate-[4deg]"><img src="assets/img/p8.webp" alt="Rose Heer perfume" width="800" height="993" fetchpriority="high" class="w-full aspect-[4/5] object-cover"></div>
<div class="absolute right-[2%] top-[22%] w-[50%] bg-white p-2.5 pb-7 shadow-lift rotate-[5deg]"><img src="assets/img/p3-sm.webp" alt="Lilac lace set" width="420" height="530" class="w-full aspect-[4/5] object-cover"></div>
</div>
</div>
</section>'''
    mhero = f'''<div class="md:hidden px-4 pt-3" id="search">
<form class="flex gap-2" onsubmit="event.preventDefault()" role="search"><label for="q" class="sr-only">Search</label>
<div class="flex-1 flex items-center gap-2 bg-white border border-line rounded-full px-4 min-h-[46px] text-mute">{svg(I_SEARCH, 18)}<input id="q" type="search" placeholder="Search products…" class="flex-1 min-w-0 bg-transparent outline-none text-[15px] text-txt"></div>
<button type="button" aria-label="Filter" class="w-[46px] h-[46px] rounded-full bg-ink text-goldl grid place-items-center">{svg('<path d="M4 6h16M7 12h10M10 18h4"/>', 20)}</button></form>
</div>
{hero_slider()}
<div class="md:hidden px-4">
<div class="mt-5 flex items-baseline justify-between"><h2 class="font-serif text-[22px] font-semibold">{t("Shop by Category", "ক্যাটাগরি")}</h2><a href="#" data-menu-open class="text-[12px] text-goldd">{t("View all", "সব দেখুন")}</a></div>
<div class="grid grid-cols-5 gap-2 pt-3">{mcat_cards()}</div>
</div>'''
    cats = f'<section class="hidden md:block max-w-[1160px] mx-auto px-4 md:px-6 pt-10 pb-4"><h2 class="sr-only">{t("Categories", "ক্যাটাগরি")}</h2><div class="flex gap-3 overflow-x-auto snap-x pb-2 -mx-4 px-4 lg:mx-0 lg:px-0 lg:grid lg:grid-cols-5 lg:gap-5 lg:overflow-visible">{cat_cards()}</div></section>'
    new = [p for p in PRODUCTS if p["new"]][:4]
    best = [P[i] for i in (5, 3, 9, 6, 8)]
    newsec = f'<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-7 md:py-10">{sec_head("New Arrivals", "নতুন পণ্য", "category-inner-garments.html")}<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">{"".join(product_card(p) for p in new)}</div></section>'
    bestsec = f'<section class="max-w-[1240px] mx-auto px-4 md:px-6 py-6">{sec_head("Bestsellers", "বেস্ট সেলার", "category-cosmetic.html")}<div class="flex gap-3 overflow-x-auto snap-x -mx-4 px-4 pb-2 md:mx-0 md:px-0 md:grid md:grid-cols-5 md:gap-5 md:overflow-visible">{"".join('<div class="shrink-0 w-[46%] snap-start md:w-auto flex">' + product_card(p) + "</div>" for p in best)}</div></section>'
    ld = {"@context": "https://schema.org", "@type": "OnlineStore", "name": SITE, "url": "https://the-secret-moments.example/", "logo": "assets/img/logo.svg"}
    return (head(f"{SITE} | Luxury care, intimates & beauty in Bangladesh", "Premium health care, inner garments, cosmetics and jewelry with discreet packaging and cash on delivery all over Bangladesh.", "index.html")
            + header() + mhero + cats + newsec + bestsec + discreet_band() + secret_box()
            + f'<script type="application/ld+json">{json.dumps(ld)}</script>' + footer())


def page_category(slug):
    _, en, bn, key = CAT[slug]
    items = [p for p in PRODUCTS if p["cat"] == slug]
    chips = "".join(f'<a href="#" class="shrink-0 px-4 min-h-[40px] inline-flex items-center rounded-full border border-line text-[13px] text-txt bg-white">{s}</a>' for s in SUBCATS[slug])
    if items:
        grid = f'<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">{"".join(product_card(p, lazy=i > 3) for i, p in enumerate(items))}</div>'
    else:
        grid = f'<div class="text-center py-16 bg-sand rounded-2xl"><div class="flex justify-center mb-4">{badge(key, 9, 80)}</div><p class="font-serif text-2xl">{t("New products arriving soon", "শীঘ্রই নতুন পণ্য আসছে")}</p><p class="text-mute text-sm mt-2">{t("Products will be added from the dashboard.", "ড্যাশবোর্ড থেকে পণ্য যোগ করা হবে।")}</p></div>'
    body = f'''<section class="bg-gradient-to-b from-cream to-white">
<div class="max-w-[1160px] mx-auto px-4 md:px-6 pt-8 pb-6 flex items-center gap-5">
<div class="shrink-0 hidden sm:block">{badge(key, 8, 70)}</div>
<div><nav class="text-[12px] text-mute mb-1" aria-label="Breadcrumb"><a href="index.html" class="text-mute">{t("Home", "হোম")}</a> / {en}</nav>
<h1 class="font-serif font-semibold text-4xl md:text-5xl">{t(en, bn)}</h1></div>
</div>
<div class="max-w-[1160px] mx-auto px-4 md:px-6 pb-4 flex gap-2 overflow-x-auto">{chips}</div>
</section>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">{grid}</section>'''
    return head(f"{en} | {SITE}", f"Shop {en} at {SITE}: premium quality, discreet packaging, cash on delivery in Bangladesh.", f"category-{slug}.html") + header() + body + footer()


def page_product(p):
    cat = CAT[p["cat"]]
    pairs = [P[i] for i in p["pairs"]]
    bundle_ids = [p["id"]] + [x["id"] for x in pairs[:2]]
    bundle_total = sum(P[i]["price"] for i in bundle_ids)
    bundle_price = round(bundle_total * 0.9)
    together = "".join(
        f'<label class="flex items-center gap-3 p-2 rounded-xl border border-line bg-white cursor-pointer"><input type="checkbox" checked class="w-5 h-5 accent-[#8A6420]" data-bundle="{P[i]["id"]}" data-price="{P[i]["price"]}"><img src="assets/img/{P[i]["img"]}-sm.webp" alt="" width="56" height="70" loading="lazy" class="w-14 h-[70px] object-cover rounded-md"><span class="flex-1 text-[14px]">{t(P[i]["en"], P[i]["bn"])}</span><span class="text-[14px] font-semibold">{tk(P[i]["price"])}</span></label>'
        for i in bundle_ids)
    old = f'<s class="text-mute text-lg ml-3">{tk(p["old"])}</s>' if p["old"] else ""
    opts = ["S", "M", "L", "XL"] if p["cat"] == "inner-garments" else ["50 ml", "100 ml"]
    sizes = '<div><span class="text-[13px] text-mute">' + t("Size", "সাইজ") + '</span><div class="flex gap-2 mt-2" role="radiogroup">' + "".join(f'<button type="button" role="radio" aria-checked="{str(i == 1).lower()}" data-size class="min-w-[56px] min-h-[42px] px-4 rounded-full border text-[14px] ' + ('bg-ink text-goldl border-ink' if i == 1 else 'border-line text-txt bg-white') + f'">{o}</button>' for i, o in enumerate(opts)) + '</div></div>'
    mbar = f'<div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-line p-3 pb-[calc(12px+env(safe-area-inset-bottom))] flex gap-2"><button class="flex-1 min-h-[48px] rounded-full border border-ink text-ink text-[14px] font-medium flex items-center justify-center gap-2" data-add="{p["id"]}" data-with-qty>{svg(I_BAG, 18)}{t("Add to Cart", "কার্টে যোগ")}</button><a href="checkout.html" class="flex-1 min-h-[48px] rounded-full bg-ink text-goldl text-[14px] font-medium grid place-items-center" data-buy="{p["id"]}">{t("Buy Now", "এখনই কিনুন")}</a></div>'
    ld = {"@context": "https://schema.org", "@type": "Product", "name": p["en"], "image": f'assets/img/{p["img"]}.webp', "category": cat[1],
          "brand": {"@type": "Brand", "name": SITE}, "offers": {"@type": "Offer", "priceCurrency": "BDT", "price": p["price"], "availability": "https://schema.org/InStock"}}
    body = f'''<div class="max-w-[1160px] mx-auto px-4 md:px-6 pt-5 text-[12px] text-mute"><a href="index.html" class="text-mute">{t("Home", "হোম")}</a> / <a href="category-{cat[0]}.html" class="text-mute">{cat[1]}</a> / {p["en"]}</div>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-6 grid md:grid-cols-2 gap-8 md:gap-12">
<div class="relative -mx-4 md:mx-0"><img src="assets/img/{p["img"]}.webp" alt="{p["en"]}" width="800" height="1000" fetchpriority="high" class="w-full aspect-[4/5] object-cover md:rounded-2xl bg-tile shadow-soft"><button class="absolute top-3 right-3 w-11 h-11 rounded-full bg-white/90 text-goldd grid place-items-center" aria-label="Save" data-wish>{svg(I_HEART, 20)}</button></div>
<div class="flex flex-col gap-4">
<span class="text-[12px] tracking-[.16em] text-[#9A7428] uppercase">{t(cat[1], cat[2])}</span>
<h1 class="font-serif font-semibold text-[32px] md:text-5xl leading-tight">{t(p["en"], p["bn"])}</h1>
<div class="text-2xl font-semibold">{tk(p["price"])}{old}</div>
<p class="text-[15px] leading-relaxed text-[#5A4632]">{t("Premium quality, chosen with care. Delivered in plain, discreet packaging with no product name on the box.", "প্রিমিয়াম মানের, যত্ন করে বাছাই করা। কোনো নাম ছাড়া সাধারণ গোপন প্যাকেটে ডেলিভারি।")}</p>
{sizes}
<div class="flex items-center gap-3 mt-1">
<div class="flex items-center border border-line rounded-full"><button class="w-11 h-11 text-xl" data-qty="-1" aria-label="Less">−</button><input type="number" min="1" value="1" class="w-10 text-center bg-transparent" data-qty-input aria-label="Quantity"><button class="w-11 h-11 text-xl" data-qty="1" aria-label="More">+</button></div>
<button class="btn-ink flex-1" data-add="{p["id"]}" data-with-qty>{t("ADD TO BAG", "ব্যাগে যোগ করুন")}</button>
</div>
<a href="checkout.html" class="btn-gold" data-buy="{p["id"]}">{t("BUY NOW · CASH ON DELIVERY", "এখনই কিনুন · ক্যাশ অন ডেলিভারি")}</a>
<ul class="text-[13px] text-mute grid gap-1 mt-2"><li>✦ {t("Discreet packaging", "গোপন প্যাকেজিং")}</li><li>✦ {t("Delivery in 1–3 days in Dhaka, 3–5 days outside", "ঢাকায় ১–৩ দিন, ঢাকার বাইরে ৩–৫ দিনে ডেলিভারি")}</li><li>✦ {t("Pay by cash on delivery or SSLCommerz", "ক্যাশ অন ডেলিভারি বা SSLCommerz দিয়ে পেমেন্ট")}</li></ul>
</div>
</section>
<section id="together" class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<div class="rounded-2xl bg-sand p-5 md:p-8 grid md:grid-cols-[1fr_320px] gap-6 items-start">
<div><span class="font-script text-[28px] text-[#A27A2E]">{t("Complete the moment", "মুহূর্তটি পূর্ণ করুন")}</span>
<h2 class="font-serif font-semibold text-3xl mb-4">{t("Frequently bought together", "একসাথে বেশি কেনা হয়")}</h2>
<div class="grid gap-2">{together}</div></div>
<div class="bg-white rounded-xl border border-line p-5 flex flex-col gap-3">
<span class="text-[13px] text-mute">{t("Secret Box price (10% off)", "সিক্রেট বক্স মূল্য (১০% ছাড়)")}</span>
<div><span class="text-3xl font-semibold" data-bundle-price>{tk(bundle_price)}</span> <s class="text-mute ml-2" data-bundle-total>{tk(bundle_total)}</s></div>
<button class="btn-gold" data-add-bundle>{t("ADD SECRET BOX TO BAG", "সিক্রেট বক্স ব্যাগে যোগ করুন")}</button>
</div>
</div>
</section>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-6">{sec_head("You may also love", "আপনার পছন্দ হতে পারে")}<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">{"".join(product_card(x) for x in (pairs + [q for q in PRODUCTS if q["id"] not in p["pairs"] and q["id"] != p["id"]])[:4])}</div></section>
{mbar}<style>@media(max-width:767px){{[data-appnav]{{display:none}}}}</style>
<script type="application/ld+json">{json.dumps(ld, ensure_ascii=False)}</script>'''
    return head(f'{p["en"]} | {SITE}', f'{p["en"]}: premium {cat[1].lower()} with discreet packaging and cash on delivery in Bangladesh.', f'product-{p["slug"]}.html') + header() + body + footer()


def page_cart():
    body = f'''<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<h1 class="font-serif font-semibold text-4xl mb-6">{t("Your bag", "আপনার ব্যাগ")}</h1>
<div class="grid md:grid-cols-[1fr_340px] gap-8 items-start">
<div data-cart-list class="grid gap-3"></div>
<aside class="bg-sand rounded-2xl p-6 flex flex-col gap-3 md:sticky md:top-28">
<div class="flex justify-between text-[15px]"><span>{t("Subtotal", "সাবটোটাল")}</span><b data-subtotal>৳0</b></div>
<label class="flex items-center gap-2 bg-white rounded-xl border border-line px-3 min-h-[48px] text-[14px]"><span class="text-goldd">✦</span><input placeholder="Promo code" aria-label="Promo code" class="flex-1 min-w-0 bg-transparent outline-none"><span class="text-goldd text-[13px]">{t("Apply", "প্রয়োগ")}</span></label>
<div class="flex justify-between text-[13px] text-mute"><span>{t("Delivery", "ডেলিভারি")}</span><span>{t("Calculated at checkout", "চেকআউটে হিসাব হবে")}</span></div>
<a href="checkout.html" class="btn-gold rounded-full min-h-[52px] mt-2">{t("CHECKOUT", "চেকআউট")}</a>
<a href="index.html" class="text-center text-[14px]">{t("Continue shopping", "কেনাকাটা চালিয়ে যান")}</a>
</aside>
</div>
</section>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-6" data-cart-suggest-wrap>{sec_head("Complete the moment", "এগুলোও নিতে পারেন")}<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6" data-cart-suggest></div></section>'''
    return head(f"Your bag | {SITE}", "Your shopping bag.", "cart.html") + header() + body + footer()


def page_checkout():
    inp = 'class="w-full min-h-[48px] px-4 rounded-lg border border-line bg-white focus:border-gold outline-none"'
    body = f'''<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<h1 class="font-serif font-semibold text-4xl mb-6">{t("Checkout", "চেকআউট")}</h1>
<form class="grid md:grid-cols-[1fr_360px] gap-8 items-start" data-checkout>
<div class="grid gap-4">
<div><label for="nm" class="block text-[14px] mb-1">{t("Full name", "পুরো নাম")}</label><input id="nm" required autocomplete="name" {inp}></div>
<div><label for="ph" class="block text-[14px] mb-1">{t("Mobile number", "মোবাইল নম্বর")}</label><input id="ph" required type="tel" inputmode="tel" pattern="01[0-9]{{9}}" placeholder="01XXXXXXXXX" autocomplete="tel" {inp}></div>
<div><label for="ad" class="block text-[14px] mb-1">{t("Full address", "সম্পূর্ণ ঠিকানা")}</label><textarea id="ad" required rows="3" autocomplete="street-address" class="w-full px-4 py-3 rounded-lg border border-line bg-white focus:border-gold outline-none"></textarea></div>
<fieldset class="grid gap-2"><legend class="text-[14px] mb-1">{t("Delivery area", "ডেলিভারি এলাকা")}</legend>
<label class="flex items-center gap-3 p-3 rounded-lg border border-line bg-white"><input type="radio" name="area" value="60" checked class="accent-[#8A6420] w-5 h-5" data-ship>{t("Inside Dhaka", "ঢাকার ভিতরে")} <b class="ml-auto">৳60</b></label>
<label class="flex items-center gap-3 p-3 rounded-lg border border-line bg-white"><input type="radio" name="area" value="120" class="accent-[#8A6420] w-5 h-5" data-ship>{t("Outside Dhaka", "ঢাকার বাইরে")} <b class="ml-auto">৳120</b></label>
</fieldset>
<fieldset class="grid gap-2"><legend class="text-[14px] mb-1">{t("Payment", "পেমেন্ট")}</legend>
<label class="flex items-center gap-3 p-3 rounded-lg border border-line bg-white"><input type="radio" name="pay" value="cod" checked class="accent-[#8A6420] w-5 h-5">{t("Cash on delivery", "ক্যাশ অন ডেলিভারি")}</label>
<label class="flex items-center gap-3 p-3 rounded-lg border border-line bg-white"><input type="radio" name="pay" value="ssl" class="accent-[#8A6420] w-5 h-5">{t("Pay online (SSLCommerz: card, bKash, Nagad)", "অনলাইন পেমেন্ট (SSLCommerz: কার্ড, বিকাশ, নগদ)")}</label>
</fieldset>
</div>
<aside class="bg-sand rounded-2xl p-6 flex flex-col gap-3 md:sticky md:top-28">
<h2 class="font-serif text-2xl font-semibold">{t("Order summary", "অর্ডার সারাংশ")}</h2>
<div data-summary class="grid gap-2 text-[14px]"></div>
<div class="flex justify-between text-[14px] border-t border-line pt-3"><span>{t("Subtotal", "সাবটোটাল")}</span><span data-subtotal>৳0</span></div>
<div class="flex justify-between text-[14px]"><span>{t("Delivery", "ডেলিভারি")}</span><span data-shipping>৳60</span></div>
<div class="flex justify-between text-lg font-semibold"><span>{t("Total", "মোট")}</span><span data-total>৳0</span></div>
<button class="btn-gold rounded-full min-h-[52px] mt-2">{t("CONFIRM ORDER", "অর্ডার কনফার্ম করুন")}</button>
<p class="text-[12px] text-mute">{t("Preview site: no real order is placed.", "প্রিভিউ সাইট: আসল অর্ডার হবে না।")}</p>
</aside>
</form>
<div data-done class="hidden text-center py-16"><div class="flex justify-center mb-4">{badge("hc", 7, 80)}</div><h2 class="font-serif text-4xl font-semibold">{t("Thank you!", "ধন্যবাদ!")}</h2><p class="text-mute mt-2">{t("Your order is confirmed. We will call you shortly.", "আপনার অর্ডার কনফার্ম হয়েছে। শীঘ্রই আমরা কল করব।")}</p><a href="index.html" class="btn-ink mt-6">{t("BACK TO HOME", "হোমে ফিরে যান")}</a></div>
</section>'''
    return head(f"Checkout | {SITE}", "Checkout.", "checkout.html") + header() + body + footer()


def write(name, html):
    with open(os.path.join(ROOT, name), "w", encoding="utf-8") as f:
        f.write(html)


def main():
    write("index.html", page_index())
    for c in CATS:
        write(f"category-{c[0]}.html", page_category(c[0]))
    for p in PRODUCTS:
        write(f"product-{p['slug']}.html", page_product(p))
    write("cart.html", page_cart())
    write("checkout.html", page_checkout())
    data = {p["id"]: {k: p[k] for k in ("en", "bn", "price", "img", "slug", "pairs", "cat")} for p in PRODUCTS}
    with open(os.path.join(ROOT, "assets/js/products.json"), "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False)
    # sitemap for SEO
    pages = ["index.html", "cart.html"] + [f"category-{c[0]}.html" for c in CATS] + [f"product-{p['slug']}.html" for p in PRODUCTS]
    with open(os.path.join(ROOT, "sitemap.xml"), "w") as f:
        f.write('<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n' + "".join(f"<url><loc>{p}</loc></url>\n" for p in pages) + "</urlset>\n")
    print("built", 3 + len(CATS) + len(PRODUCTS), "pages")


if __name__ == "__main__":
    main()
