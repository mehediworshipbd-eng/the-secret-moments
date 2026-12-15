"""Static page generator for The Secret Moments client preview.

Run:  python3 tools/build.py && npm run build:css
Writes the .html pages in the repo root. Product data lives in PRODUCTS below;
later the Laravel dashboard will replace this with database content.
"""
import json
import os
import sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from icons import SUB_ICONS  # noqa: E402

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

# Full category tree from the client's "Product Categories" doc: {main: [(group, [sub, ...]), ...]}
TREE = {
    "health-care": [("Health Care", ["General", "Slimming Product", "Personal Lubricant", "Secret Care", "Condom / Contraceptive", "Breast Care", "Emergency Pill", "Pregnancy Strip", "Female Hygiene Care", "Personal Toy"])],
    "inner-garments": [
        ("Bras", ["T-Shirt", "Push Up", "Lace", "Strapless / Convertible", "Full Cover", "Balconette / Demi", "Wireless"]),
        ("Panties", ["Thong / G-String", "Bikini", "Lace", "Seamless", "Brief / Hipster", "Boy Shorts"]),
        ("Nightwear", ["Baby Dolls", "Pajamas", "Short Nightdress", "Nightwear Sets", "Long Nightdress", "Shorts", "Lace", "Wraps / Gowns", "Sleep Shirt", "Camis / Tanks / Tops", "Cotton", "Leggings"]),
        ("Swim", ["Two Piece Bikini", "One Piece Swimsuit", "Two Piece Tankini", "Skirted Swimsuit", "Sarong / Cover-Ups", "Beachwear"]),
        ("Shape", ["Tummy Tucker", "Corset", "Hip & Thigh Cover"]),
    ],
    "cosmetic": [
        ("Eye Makeup", ["Eye Shadow", "Eyeliner", "Eyebrows", "Mascara", "Concealers & Primer"]),
        ("Face Makeup", ["Foundation", "Blush", "Concealers", "Primer", "Bronzer"]),
        ("Lips", ["Lipstick", "Lip Gloss & Lip Lacquer", "Lip Liner"]),
        ("Brushes", ["Face Brushes", "Eye Brushes", "Blending Brushes"]),
        ("Health & Beauty", ["Health Products"]),
        ("Fragrance", ["Deodorants & Anti-perspirants", "Perfumes"]),
        ("Skin Care", ["Day Cream", "Night Cream"]),
        ("Bath & Body", ["Shampoo & Conditioner", "Beauty Soap", "Face Wash", "Shower Gel"]),
        ("Hair Care", ["Dry Shampoo", "Hair Color", "Hair Dryers", "Hair Straightener", "Hair Spray", "Hair Styling Mousse", "Hair Oil"]),
        ("Grooming Tools", ["Electric & Nose", "Electric Shaver & Trimmer", "Men's Care"]),
    ],
    "jewelry": [("Artificial & Fashion", ["Pendants", "Earrings", "Rings", "Mangalsutra", "Bangles & Bracelets", "Necklaces", "Occasional"])],
    "pets-food": [("Pets Food", ["Birds", "Cats", "Dogs", "Fish", "Pet Food", "Small Animals"])],
}
SUBCATS = {k: [g for g, _ in v] if len(v) > 1 else v[0][1] for k, v in TREE.items()}


def esc(x):
    return x.replace("&", "&amp;")


def mega(slug):
    cols = "".join(f'<div class="break-inside-avoid mb-5"><a href="category-{slug}.html" class="block text-[13px] font-semibold tracking-[.12em] uppercase text-goldd mb-2">{esc(g)}</a>'
                   + "".join(f'<a href="category-{slug}.html" class="block py-1 text-[14px] text-txt hover:text-goldd">{esc(x)}</a>' for x in subs) + '</div>'
                   for g, subs in TREE[slug])
    n = len(TREE[slug])
    cc = "columns-4" if n > 4 else ("columns-3" if n > 1 else "columns-3")
    if n == 1:
        g, subs = TREE[slug][0]
        cols = f'<div class="text-[13px] font-semibold tracking-[.12em] uppercase text-goldd mb-2">{esc(g)}</div>' + "".join(f'<a href="category-{slug}.html" class="block py-1 text-[14px] text-txt hover:text-goldd">{esc(x)}</a>' for x in subs)
    img = f'<a href="category-{slug}.html" class="shrink-0 w-[220px]"><img src="assets/img/cat-{slug}.webp" alt="" width="480" height="480" loading="lazy" class="w-full aspect-square object-cover rounded-2xl border border-gold"></a>'
    return f'<div class="absolute left-0 right-0 top-full hidden group-hover:block group-focus-within:block bg-white border-t border-gold shadow-lift"><div class="max-w-[1240px] mx-auto px-6 py-7 flex gap-10"><div class="flex-1 {cc} gap-8">{cols}</div>{img}</div></div>'


def mobile_tree(slug, en, bn):
    inner = "".join(f'<div class="pl-3 py-1"><div class="text-[12px] tracking-[.12em] uppercase text-gold mt-2 mb-1">{esc(g)}</div>' + "".join(f'<a href="category-{slug}.html" class="block py-1.5 text-[14px] text-[#E8DCC4]">{esc(x)}</a>' for x in subs) + '</div>' for g, subs in TREE[slug])
    return f'<details class="group border-b border-[#2E2418]"><summary class="py-3 text-goldl flex justify-between items-center cursor-pointer list-none">{t(en, bn)}<span class="text-gold text-xl leading-none transition-transform group-open:rotate-45">+</span></summary>{inner}<a href="category-{slug}.html" class="block pl-3 py-2 text-[13px] text-gold">{t("View all", "সব দেখুন")} →</a></details>'


# Demo products (sample names and prices for the client preview)
PRODUCTS = [
    dict(id=1, sub="Bras", slug="lilac-bloom-lace-set", cat="inner-garments", en="Lilac Bloom Lace Set", bn="", price=1850, old=2200, img="p3", new=True, pairs=[4, 13, 2]),
    dict(id=2, sub="Bras", slug="sky-lace-bralette-set", cat="inner-garments", en="Sky Lace Bralette Set", bn="", price=1650, old=1990, img="p2", new=True, pairs=[8, 13, 1]),
    dict(id=3, sub="Panties", slug="burgundy-lace-gift-box", cat="inner-garments", en="Burgundy Lace Gift Box", bn="", price=2450, old=2900, img="p4", new=False, pairs=[8, 11, 10]),
    dict(id=4, sub="Fragrance", slug="amber-attar-perfume", cat="cosmetic", en="Amber Attar Perfume", bn="", price=1200, old=1500, img="p1", new=True, pairs=[5, 1, 7]),
    dict(id=5, sub="Skin Care", slug="golden-argan-elixir", cat="cosmetic", en="Golden Argan Elixir", bn="", price=1450, old=None, img="p5", new=False, pairs=[4, 1, 8]),
    dict(id=6, sub="Fragrance", slug="emerald-oud-perfume", cat="cosmetic", en="Emerald Oud Perfume", bn="", price=1750, old=2100, img="p6", new=False, pairs=[7, 5, 9]),
    dict(id=7, sub="Fragrance", slug="royal-oud-eau-de-parfum", cat="cosmetic", en="Royal Oud Eau de Parfum", bn="", price=2200, old=None, img="p7", new=True, pairs=[6, 9, 5]),
    dict(id=8, sub="Fragrance", slug="rose-heer-eau-de-parfum", cat="cosmetic", en="Rose Heer Eau de Parfum", bn="", price=2650, old=3100, img="p8", new=False, pairs=[3, 1, 5]),
    dict(id=9, sub="Fragrance", slug="noir-gold-eau-de-parfum", cat="cosmetic", en="Noir Gold Eau de Parfum", bn="", price=2950, old=None, img="p9", new=False, pairs=[7, 3, 5]),
    dict(id=10, sub="Condom / Contraceptive", slug="durex-extra-safe-condoms-12", cat="health-care", en="Durex Extra Safe Condoms (12 pcs)", bn="", price=650, old=750, img="hc-durex", new=True, pairs=[11, 12, 13]),
    dict(id=11, sub="Personal Lubricant", slug="silk-touch-personal-lubricant", cat="health-care", en="Silk Touch Personal Lubricant 100 ml", bn="", price=890, old=1050, img="hc-lube", new=True, pairs=[10, 12, 13]),
    dict(id=12, sub="Secret Care", slug="gentle-intimate-wash", cat="health-care", en="Gentle Intimate Wash (Secret Care)", bn="", price=550, old=None, img="ph-secret-care", new=True, pairs=[11, 10, 15]),
    dict(id=13, sub="Condom / Contraceptive", slug="dotted-strawberry-condoms", cat="health-care", en="Dotted Strawberry Condoms (10 pcs)", bn="", price=420, old=500, img="ph-condom", new=False, pairs=[11, 10, 12]),
    dict(id=14, sub="Breast Care", slug="breast-firming-cream", cat="health-care", en="Breast Firming Cream 100 g", bn="", price=980, old=1200, img="ph-breast-cream", new=False, pairs=[12, 1, 11]),
    dict(id=15, sub="Emergency Pill", slug="emergency-contraceptive-pill", cat="health-care", en="Emergency Contraceptive Pill", bn="", price=180, old=None, img="ph-emergency-pill", new=False, pairs=[16, 10, 12]),
    dict(id=16, sub="Pregnancy Strip", slug="pregnancy-test-strip", cat="health-care", en="Pregnancy Test Strip", bn="", price=120, old=None, img="ph-pregnancy-strip", new=False, pairs=[15, 12, 10]),
    dict(id=17, sub="Personal Toy", slug="personal-body-massager", cat="health-care", en="Personal Body Massager", bn="", price=2490, old=2990, img="ph-personal-toy", new=True, pairs=[11, 10, 12]),
    dict(id=18, sub="Nightwear", slug="satin-lace-babydoll", cat="inner-garments", en="Satin Lace Babydoll", bn="", price=1950, old=2400, img="ig-babydoll", new=True, pairs=[11, 10, 8]),
    dict(id=19, sub="Necklaces", slug="bridal-necklace-ring-set", cat="jewelry", en="Bridal Necklace & Ring Set", bn="", price=3450, old=3990, img="x-jewelry", new=True, pairs=[20, 21, 8]),
    dict(id=20, sub="Earrings", slug="crystal-drop-earrings", cat="jewelry", en="Crystal Drop Earrings", bn="", price=890, old=1100, img="ph-earrings", new=False, pairs=[19, 21, 4]),
    dict(id=21, sub="Bangles & Bracelets", slug="gold-plated-bangle-pair", cat="jewelry", en="Gold Plated Bangle Pair", bn="", price=1290, old=None, img="ph-bangles", new=False, pairs=[19, 20, 8]),
    dict(id=26, sub="Pendants", slug="golden-heart-pendant", cat="jewelry", en="Golden Heart Pendant", bn="", price=1150, old=1400, img="ph-pendant", new=True, pairs=[19, 20, 21]),
    dict(id=22, sub="Pet Food", slug="premium-pet-food-combo", cat="pets-food", en="Premium Dog & Cat Food Combo", bn="", price=2200, old=2500, img="x-pets-food", new=True, pairs=[23, 24, 25]),
    dict(id=23, sub="Cats", slug="ocean-fish-cat-food", cat="pets-food", en="Ocean Fish Cat Food 1.2 kg", bn="", price=950, old=None, img="ph-cat-food", new=False, pairs=[22, 24, 25]),
    dict(id=24, sub="Dogs", slug="chicken-adult-dog-food", cat="pets-food", en="Chicken Adult Dog Food 3 kg", bn="", price=1650, old=1850, img="ph-dog-food", new=False, pairs=[22, 23, 25]),
    dict(id=25, sub="Birds", slug="mixed-seed-bird-food", cat="pets-food", en="Mixed Seed Bird Food 1 kg", bn="", price=380, old=None, img="ph-bird-food", new=False, pairs=[22, 23, 24]),
]
P = {p["id"]: p for p in PRODUCTS}


def tk(n):
    return "৳" + f"{n:,}"


def t(en, bn):
    """English only (client decision Dec 14). Bangla kept in data for later, not shown."""
    return en


# ---------- icons ----------
def svg(path, size=22, sw=1.5, cls=""):
    return f'<svg aria-hidden="true" class="{cls}" width="{size}" height="{size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{sw}" stroke-linecap="round" stroke-linejoin="round">{path}</svg>'

I_SEARCH = '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>'
I_USER = '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>'
I_HEART = '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>'
I_BASKET = '<path d="M3 10h18l-2 10H5z"/><path d="M7 10l4-6M17 10l-4-6"/><path d="M9 14v3M12 14v3M15 14v3"/>'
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
    return (f'<svg aria-hidden="true" width="{w}" height="{w}" viewBox="0 0 100 100"><defs><linearGradient id="gg{n}" x1="0" y1="0" x2="1" y2="1">'
            f'<stop offset="0" stop-color="#B27E2B"/><stop offset=".45" stop-color="#F9E380"/><stop offset="1" stop-color="#996B28"/></linearGradient></defs>'
            f'<circle cx="50" cy="50" r="48" fill="#16110C"/><circle cx="50" cy="50" r="47" fill="none" stroke="url(#gg{n})" stroke-width="1.5" opacity=".7"/>'
            f'<g transform="translate(29 29) scale(.7)" fill="none" stroke="url(#gg{n})" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">{BADGE_ICONS[key]}</g></svg>')



# ---------- layout ----------
def head(title, desc, canonical):
    return f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{title}</title>
<meta name="claude:search" content="A luxury e-commerce website preview for The Secret Moments, a Bangladeshi shop for health care, inner garments, cosmetics, jewelry and pet food. Shoppers browse categories, open products, add items and Secret Box bundles to a bag and check out with cash on delivery. Black and gold header, cream pages, clean modern sans-serif type and product photography.">
<meta name="description" content="{desc}">
<meta name="theme-color" content="#16110C">
<link rel="canonical" href="{canonical}">
<meta property="og:title" content="{title}">
<meta property="og:description" content="{desc}">
<meta property="og:type" content="website">
<link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Hind+Siliguri:wght@400;600&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
<script defer src="assets/js/app.js"></script>
</head>
<body>
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-white p-2 z-50">Skip to content</a>
'''


I_WA = '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9.5 8.5c0 3 2.5 6 6 6l1-1.5-2-1-1 .8c-1-.5-2-1.5-2.3-2.3l.8-1-1-2z"/>'
I_X = '<path d="M6 6l12 12M18 6L6 18"/>'


def header():
    nav = "".join(f'<div class="group"><a href="category-{c[0]}.html" class="inline-block py-3 text-goldl hover:text-[#F9E380]">{c[1]}</a>{mega(c[0])}</div>' for c in CATS)
    return f'''<div class="bg-sand text-[11px] md:text-[12px] text-[#5A4632] py-1.5 md:py-2 px-4 flex flex-wrap justify-center gap-x-8 gap-y-1">
<span>Discreet packaging, always</span>
<span class="hidden md:inline">Customer care: <a href="tel:+8801669242140" class="text-[#5A4632] font-medium">01669242140</a></span>
<span class="hidden sm:inline">Cash on delivery all over Bangladesh</span>
<span class="hidden sm:inline">100% privacy guaranteed</span>
</div>
<header class="sticky top-0 z-40 bg-ink">
<div class="max-w-[1240px] mx-auto px-3 md:px-6 py-2 flex items-center gap-3">
<div class="flex-1 flex items-center gap-2">
<button class="md:hidden w-11 h-11 grid place-items-center text-goldl" aria-label="Open menu" data-menu-open>{svg(I_MENU)}</button>
<nav class="hidden md:flex flex-wrap gap-x-6 text-[14px]" aria-label="Main">{nav}</nav>
</div>
<a href="index.html" aria-label="{SITE} home" class="shrink-0"><img src="assets/img/logo.svg" alt="{SITE}" width="134" height="76" class="h-[54px] md:h-[74px] w-auto"></a>
<div class="flex-1 flex justify-end items-center">
<button type="button" class="md:hidden w-11 h-11 grid place-items-center text-goldl" aria-label="Search" aria-expanded="false" data-search-toggle>{svg(I_SEARCH)}</button>
<button type="button" class="hidden md:grid w-11 h-11 place-items-center text-goldl" aria-label="Search" aria-expanded="false" data-search-toggle>{svg(I_SEARCH)}</button>
<a href="wishlist.html" class="hidden md:grid w-11 h-11 place-items-center text-goldl" aria-label="Wishlist">{svg(I_HEART)}</a>
<a href="cart.html" class="relative hidden md:grid w-11 h-11 place-items-center text-goldl" aria-label="Bag">{svg(I_BAG)}<span data-cart-count class="absolute top-1 right-0 min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-[#1A1008] text-[11px] font-semibold grid place-items-center">0</span></a>
</div>
</div>
<div class="gold-line"></div>
<div class="grid grid-rows-[0fr] transition-[grid-template-rows] duration-300 bg-cream" data-search-panel>
<div class="overflow-hidden"><form action="search.html" method="get" role="search" class="max-w-[760px] mx-auto px-3 md:px-6 py-3 flex gap-2">
<label for="hq" class="sr-only">Search products</label>
<div class="flex-1 flex items-center gap-2 bg-white border border-line rounded-full px-4 min-h-[46px] text-mute">{svg(I_SEARCH, 18)}<input id="hq" name="q" type="search" placeholder="Search condoms, lingerie, perfume…" class="flex-1 min-w-0 bg-transparent outline-none text-[15px] text-txt" tabindex="-1"></div>
<button type="submit" class="btn-ink px-5" tabindex="-1">Search</button></form></div>
</div>
</header>
<div class="md:hidden fixed inset-0 z-50 hidden" data-menu>
<div class="absolute inset-0 bg-black/50" data-menu-close></div>
<aside class="absolute left-0 top-0 h-full w-[86%] max-w-[360px] bg-ink overflow-y-auto overscroll-contain shadow-lift" aria-label="Menu">
<div class="flex items-center justify-between px-4 py-3 border-b border-[#2E2418]"><img src="assets/img/logo.svg" alt="{SITE}" width="110" height="63" class="h-[46px] w-auto"><button class="w-11 h-11 grid place-items-center text-goldl" aria-label="Close menu" data-menu-close>{svg(I_X)}</button></div>
<nav class="flex flex-col text-[15px] px-4 pb-24" aria-label="Mobile"><a href="index.html" class="py-3 border-b border-[#2E2418] text-goldl">Home</a>{"".join(mobile_tree(c[0], c[1], c[2]) for c in CATS)}<a href="cart.html" class="py-3 border-b border-[#2E2418] text-goldl">My bag</a></nav>
</aside>
</div>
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
<div class="flex flex-col gap-2"><b class="text-[#F5ECD9] font-serif text-lg">{t("Help", "সাহায্য")}</b><a href="account.html" class="text-[#D9C08A]">{t("Track order", "অর্ডার ট্র্যাক")}</a><a href="help.html#delivery" class="text-[#D9C08A]">{t("Delivery &amp; returns", "ডেলিভারি ও রিটার্ন")}</a><a href="help.html#privacy" class="text-[#D9C08A]">{t("Privacy policy", "প্রাইভেসি পলিসি")}</a><a href="help.html#contact" class="text-[#D9C08A]">{t("Contact", "যোগাযোগ")}</a><a href="tel:+8801669242140" class="text-[#D9C08A]">Call: 01669242140</a><a href="mailto:thesecretmoments.ko@gmail.com" class="text-[#D9C08A] break-all">thesecretmoments.ko@gmail.com</a></div>
<form class="flex flex-col gap-2" onsubmit="event.preventDefault();this.querySelector('button').textContent='✓';">
<b class="text-[#F5ECD9] font-serif text-lg">{t("Secret offers by email", "ইমেইলে সিক্রেট অফার")}</b>
<label for="nl" class="text-[13px]">{t("Email address", "ইমেইল ঠিকানা")}</label>
<div class="flex gap-2"><input id="nl" type="email" required placeholder="you@example.com" class="flex-1 min-w-0 min-h-[44px] px-4 rounded-full bg-[#221A12] border border-[#6B5228] text-[#F5ECD9] placeholder:text-[#8F7E64]"><button class="btn-gold rounded-full px-5">{t("Join", "যোগ দিন")}</button></div>
</form>
</div>
<div class="border-t border-[#2E2418] text-center text-[12px] text-[#A8977A] pt-4 pb-[calc(88px+env(safe-area-inset-bottom))] md:pb-4">© 2026 {SITE}. {t("All rights reserved.", "সর্বস্বত্ব সংরক্ষিত।")}</div>
</footer>
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-line grid grid-cols-5 text-[11px] pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(90,60,20,.08)]" aria-label="App" data-appnav>
<a href="index.html" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="home">{svg(I_HOME)}{t("Home", "হোম")}</a>
<button class="flex flex-col items-center gap-0.5 py-2 text-mute" data-menu-open>{svg(I_GRID)}{t("Shop", "শপ")}</button>
<a href="wishlist.html" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="wishlist">{svg(I_HEART)}{t("Wishlist", "উইশলিস্ট")}</a>
<a href="cart.html" class="relative flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="cart">{svg(I_BAG)}<span data-cart-count class="absolute top-1 left-1/2 ml-1 min-w-[17px] h-[17px] px-1 rounded-full bg-[#B3261E] text-white text-[10px] grid place-items-center">0</span>{t("Cart", "কার্ট")}</a>
<a href="account.html" class="flex flex-col items-center gap-0.5 py-2 text-mute" data-tab="account">{svg(I_USER)}{t("Account", "অ্যাকাউন্ট")}</a>
</nav>
<div data-agegate class="hidden fixed inset-0 z-[60] bg-[#16110C]/80 backdrop-blur-sm grid place-items-center p-5" role="dialog" aria-modal="true" aria-labelledby="ag-t">
<div class="bg-cream rounded-2xl max-w-sm w-full p-7 text-center shadow-lift">
<img src="assets/img/logo-light.svg" alt="{SITE}" width="160" height="91" class="w-[160px] h-auto mx-auto">
<div class="mx-auto mt-4 w-14 h-14 rounded-full bg-ink text-goldl grid place-items-center font-semibold text-lg">18+</div>
<h2 id="ag-t" class="mt-3 text-xl font-semibold">{t("Adults only", "শুধুমাত্র প্রাপ্তবয়স্কদের জন্য")}</h2>
<p class="text-[14px] text-mute mt-1">{t("This website has adult products. Please confirm you are 18 or older.", "এই ওয়েবসাইটে প্রাপ্তবয়স্কদের পণ্য আছে। দয়া করে নিশ্চিত করুন আপনার বয়স ১৮ বা তার বেশি।")}</p>
<div class="mt-5 grid gap-2"><button class="btn-gold" data-age-yes>{t("I AM 18 OR OLDER", "আমার বয়স ১৮+")}</button><a href="https://www.google.com" class="btn-ink" rel="nofollow">{t("I am under 18", "আমার বয়স ১৮ এর কম")}</a></div>
</div>
</div>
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
<a href="product-{p["slug"]}.html" class="block overflow-hidden rounded-xl" tabindex="-1" aria-hidden="true">
<img src="assets/img/{p["img"]}-sm.webp" srcset="assets/img/{p["img"]}-sm.webp 420w, assets/img/{p["img"]}.webp 800w" sizes="(min-width:768px) 25vw, 50vw" alt="" width="420" height="420" {'loading="lazy" decoding="async"' if lazy else 'fetchpriority="high"'} class="w-full aspect-square object-cover bg-tile transition-transform duration-500 group-hover:scale-[1.04]">
</a>
{tag}
<button class="absolute top-1.5 right-1.5 w-9 h-9 rounded-full bg-white/90 text-goldd grid place-items-center" aria-label="Save {p["en"]}" data-wish="{p["id"]}">{svg(I_HEART, 17)}</button>
<button class="absolute bottom-1.5 right-1.5 w-9 h-9 rounded-full bg-white/90 text-goldd grid place-items-center active:scale-95 transition-transform" aria-label="Add {p["en"]} to cart" data-add="{p["id"]}">{svg(I_BASKET, 17)}</button>
</div>
<a href="product-{p["slug"]}.html" class="px-1 pt-2 pb-1 flex flex-col gap-1 flex-1 text-txt">
<span class="text-[14px] md:text-[15px] leading-snug font-medium">{p["en"]}</span>
<span class="text-[15px] font-semibold text-[#8A2A2A] mt-auto">{tk(p["price"])}{old}</span>
</a>
</article>'''


def sec_head(en, bn, link=None):
    right = f'<a href="{link}" class="inline-flex items-center min-h-[40px] text-[13px] font-medium text-goldd whitespace-nowrap">{t("View all", "সব দেখুন")} →</a>' if link else ''
    return f'<div class="flex items-end justify-between gap-3 mb-4 md:mb-6"><div><span class="block w-8 h-[3px] rounded bg-gold mb-2"></span><h2 class="h-sec">{t(en, bn)}</h2></div>{right}</div>'


def arch_tile(key, n):
    return badge(key, n, 60).replace('width="60" height="60"', 'class="w-full h-auto"')


def cat_tile(slug, en, bn, cls=""):
    return (f'<a href="category-{slug}.html" class="group flex flex-col items-center gap-2 text-center {cls}">'
            f'<span class="block w-full aspect-square rounded-2xl p-[2px] bg-gradient-to-br from-[#F9E380] via-[#B27E2B] to-[#F3D98B] shadow-soft">'
            f'<img src="assets/img/cat-{slug}.webp" alt="{en}" width="480" height="480" loading="lazy" class="w-full h-full object-cover rounded-[14px] transition-transform duration-500 group-hover:scale-[1.03]"></span>'
            f'<span class="font-medium text-[14px] md:text-[17px] leading-tight text-txt">{t(en, bn)}</span></a>')


def mcat_cards():
    return "".join(cat_tile(c[0], c[1], c[2], "shrink-0 w-[30%] snap-start") for c in CATS)


def cat_cards():
    return "".join(cat_tile(slug, en, bn) for slug, en, bn, key in CATS)


def discreet_band():
    return f'''<section class="max-w-[1160px] mx-auto px-4 md:px-6 pt-4">
<div class="relative overflow-hidden rounded-2xl bg-ink text-[#F5ECD9] flex items-center gap-4 p-5 md:p-8">
<svg aria-hidden="true" width="64" height="72" viewBox="0 0 64 72" class="shrink-0"><defs><linearGradient id="gdb" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#B27E2B"/><stop offset=".5" stop-color="#F9E380"/><stop offset="1" stop-color="#996B28"/></linearGradient></defs><path d="M32 3l26 9v22c0 18-12 30-26 35C18 64 6 52 6 34V12z" fill="none" stroke="url(#gdb)" stroke-width="2.5"/><rect x="21" y="33" width="22" height="17" rx="3" fill="url(#gdb)"/><path d="M25 33v-5a7 7 0 0 1 14 0v5" fill="none" stroke="url(#gdb)" stroke-width="2.5"/></svg>
<div class="flex-1"><h2 class="font-serif text-[24px] md:text-3xl font-semibold text-goldl leading-tight">{t("Discreet Packaging", "গোপন প্যাকেজিং")}</h2><p class="text-[13px] md:text-[15px] text-[#D9C08A]">{t("Your privacy, our priority. No product name on the box.", "আপনার গোপনীয়তাই আমাদের অগ্রাধিকার। বক্সে কোনো নাম থাকে না।")}</p></div>
</div>
</section>'''


def secret_box():
    return f'''<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<div class="flex flex-col md:flex-row rounded-2xl overflow-hidden bg-sand">
<img src="assets/img/p4.webp" alt="Gold Secret Box gift set" width="800" height="1000" loading="lazy" class="md:w-1/2 h-[300px] md:h-[400px] object-cover object-[50%_40%]">
<div class="relative md:w-1/2 p-8 md:p-12 flex flex-col gap-3 justify-center">
<span class="text-[11px] md:text-[12px] font-semibold tracking-[.2em] uppercase text-goldd">{t("Our signature", "আমাদের সিগনেচার")}</span>
<h2 class="font-serif font-semibold text-3xl md:text-4xl text-txt">The Secret Box</h2>
<p class="text-[15px] text-[#5A4632] max-w-sm">{t("Pick an item, we add its perfect pairs and wrap it in gold. Plain outer box, premium inside.", "একটি পণ্য বাছুন, আমরা তার সাথে মানানসই পণ্য যোগ করে সোনালি বক্সে মুড়িয়ে দেব। একসাথে কিনুন, বেশি সাশ্রয়।")}</p>
<a href="product-lilac-bloom-lace-set.html#together" class="btn-gold self-start mt-2">{t("BUILD MY BOX · SAVE 10%", "আমার বক্স বানান · ১০% সাশ্রয়")}</a>
</div>
</div>
</section>'''


HERO_SLIDES = [
    dict(img="hb-durex", alt="Durex condoms, premium protection", href="category-health-care.html"),
    dict(img="hb-night", alt="Premium nightwear", href="category-inner-garments.html"),
    dict(img="hb-lube", alt="Personal lubricant", href="category-health-care.html"),
]


def hero_slider():
    n = len(HERO_SLIDES)
    order = [(n - 1, True)] + [(i, False) for i in range(n)] + [(0, True)]
    slides = []
    for k, (i, clone) in enumerate(order):
        h = HERO_SLIDES[i]
        load = 'fetchpriority="high"' if (k == 1) else 'loading="lazy" decoding="async"'
        extra = ' aria-hidden="true" tabindex="-1" data-clone' if clone else f' role="group" aria-roledescription="slide" aria-label="{i + 1} of {n}"'
        slides.append(f'<a href="{h["href"]}" class="shrink-0 snap-center w-full block overflow-hidden" data-s{extra}>'
                      f'<img src="assets/img/{h["img"]}.webp" srcset="assets/img/{h["img"]}-sm.webp 1000w, assets/img/{h["img"]}.webp 1672w" sizes="100vw" alt="{"" if clone else h["alt"]}" width="1672" height="941" {load} class="w-full aspect-[2.2/1] md:aspect-auto md:h-[calc(100svh-126px)] md:min-h-[480px] object-cover object-[50%_35%] md:object-[50%_45%]"></a>')
    dots = "".join(f'<button class="relative h-2 rounded-full transition-all after:absolute after:-inset-3 after:content-[''] {"w-6 bg-goldd" if i == 0 else "w-2 bg-[#CDAE6E]"}" aria-label="Slide {i + 1}" data-dot="{i}"></button>' for i in range(n))

    def arrow(d, lab, p):
        path = '<path d="M9 6l6 6-6 6"/>' if p == "1" else '<path d="M15 6l-6 6 6 6"/>'
        return f'<button class="absolute top-1/2 -translate-y-1/2 {d} w-8 h-8 md:w-11 md:h-11 rounded-full bg-white/85 text-txt hidden md:grid place-items-center shadow-soft z-10" aria-label="{lab}" data-slide="{p}">{svg(path, 18)}</button>'
    return f'''<section class="relative" aria-roledescription="carousel" aria-label="Featured" data-slider>
<div class="flex overflow-x-auto snap-x snap-mandatory no-sb" data-track>{"".join(slides)}</div>
{arrow("left-2 md:left-5", "Previous slide", "-1")}{arrow("right-2 md:right-5", "Next slide", "1")}
<div class="absolute bottom-2 md:bottom-4 inset-x-0 flex justify-center gap-2">{dots}</div>
</section>'''

# ---------- pages ----------
HC_FOCUS = [("lubricant", "Personal Lubricant"), ("secret-care", "Secret Care"), ("condom", "Condoms"), ("breast-cream", "Breast Cream"),
            ("emergency-pill", "Emergency Pill"), ("pregnancy-strip", "Pregnancy Strip"), ("personal-toy", "Personal Toy")]
IG_FOCUS = [("bras", "Bras"), ("panties", "Panties"), ("nightwear", "Nightwear"), ("swim", "Swimwear"), ("shape", "Shapewear")]


def sub_tile(icon, name, href):
    return (f'<a href="{href}" class="shrink-0 w-[23%] md:w-[132px] snap-start flex flex-col items-center gap-2 text-center group">'
            f'<span class="w-full aspect-square rounded-2xl grid place-items-center border border-[#E2C98F] shadow-soft transition-transform group-hover:-translate-y-1" style="background:radial-gradient(circle at 50% 35%,#FFFBF2,#F3E4C6)">'
            f'<span class="w-[64%] aspect-square rounded-full bg-ink grid place-items-center ring-1 ring-gold ring-offset-2 ring-offset-[#F8EDD8]">'
            f'<svg aria-hidden="true" class="w-[58%] h-[58%]" viewBox="0 0 24 24" fill="none" stroke="#E9C979" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">{SUB_ICONS[icon]}</svg></span></span>'
            f'<span class="text-[12px] md:text-[14px] font-medium leading-tight text-txt">{name}</span></a>')


def sub_row(title, link, items, href):
    return (f'<div class="mt-6 md:mt-8 first:mt-0"><div class="flex items-end justify-between mb-3"><h3 class="text-[17px] md:text-[22px] font-semibold text-txt">{title}</h3><a href="{link}" class="text-[13px] font-medium text-goldd">View all →</a></div>'
            f'<div class="flex gap-2.5 md:gap-5 overflow-x-auto snap-x scroll-px-4 no-sb -mx-4 px-4 pb-2 md:mx-0 md:px-0 md:flex-wrap md:overflow-visible">{"".join(sub_tile(i, n, href) for i, n in items)}</div></div>')


def promo_banner(img, href, alt):
    return (f'<section class="max-w-[1180px] mx-auto px-4 md:px-6 py-3 md:py-6"><a href="{href}" class="block rounded-2xl md:rounded-3xl overflow-hidden">'
            f'<img src="assets/img/{img}-sm.webp" srcset="assets/img/{img}-sm.webp 1000w, assets/img/{img}.webp 1672w" sizes="(min-width:1200px) 1130px, 92vw" alt="{alt}" width="1672" height="941" loading="lazy" class="w-full aspect-[2.45/1] object-cover object-[50%_40%]"></a></section>')


def title_banner(title, eyebrow, img, href):
    return (f'<a href="{href}" class="group relative block h-[110px] md:h-[150px] rounded-2xl overflow-hidden bg-ink mb-3 md:mb-5 shadow-soft">'
            f'<img src="assets/img/{img}.webp" alt="" width="800" height="800" loading="lazy" class="absolute right-0 top-0 h-full w-[58%] md:w-[46%] object-cover object-center transition-transform duration-700 group-hover:scale-105">'
            f'<span class="absolute inset-0" style="background:linear-gradient(90deg,#16110C 0%,#16110C 42%,rgba(22,17,12,.75) 62%,rgba(22,17,12,.15) 100%)"></span>'
            f'<span class="absolute inset-0" style="background:radial-gradient(circle at 12% 50%,rgba(201,162,74,.30),transparent 55%)"></span>'
            f'<span class="absolute inset-[5px] md:inset-[7px] rounded-[12px] border border-[#C9A24A]/60 pointer-events-none"></span>'
            f'<span class="relative h-full flex flex-col justify-center pl-6 md:pl-12 gap-1 md:gap-1.5">'
            f'<span class="flex items-center gap-2 text-[10px] md:text-[12px] tracking-[.32em] uppercase text-[#C9A24A]"><span class="w-6 md:w-10 h-px bg-[#C9A24A]"></span>{eyebrow}</span>'
            f'<span class="font-display font-bold text-[26px] md:text-[44px] leading-none text-transparent bg-clip-text" style="background-image:linear-gradient(100deg,#B27E2B,#F9E380 35%,#FFF18D 50%,#C9A24A 75%,#996B28)">{title}</span>'
            f'</span></a>')


def cat_section(slug, title, items, subs=None, eyebrow="Collection", img=None, href=None):
    return (f'<section class="max-w-[1160px] mx-auto px-3 md:px-6 py-3 md:py-5">{title_banner(title, eyebrow, img or f"cat-{slug}", href or f"category-{slug}.html")}'
            f'{filter_grid(slug, items, 0, subs, False)}</section>')


def _old_cat_section(slug, title, items, subs=None):
    return f'<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-6 md:py-10">{sec_head(title, "", f"category-{slug}.html")}{filter_grid(slug, items, 0, subs, False)}</section>'


FILTER_SUBS = {k: [x for x in v if x not in ("General", "Slimming Product")] for k, v in SUBCATS.items()}


def filter_grid(slug, items, lazy_from=2, subs=None, capsules_on=True):
    on = "bg-ink text-goldl border-ink"
    off = "bg-white text-txt border-line"
    caps = [("all", "All")] + [(x, x) for x in (subs or FILTER_SUBS[slug])]
    capsules = "".join(f'<button type="button" data-f="{esc(v)}" aria-pressed="{str(i == 0).lower()}" class="shrink-0 snap-start px-4 min-h-[38px] rounded-full border text-[13px] font-medium whitespace-nowrap transition-colors {on if i == 0 else off}">{esc(lab)}</button>' for i, (v, lab) in enumerate(caps))
    cards = "".join(f'<div class="flex" data-sub="{esc(p["sub"])}">{product_card(p, lazy=i >= lazy_from)}</div>' for i, p in enumerate(items))
    caprow = (f'<div class="flex gap-2 overflow-x-auto snap-x scroll-px-4 no-sb -mx-4 px-4 md:mx-0 md:px-0 md:flex-wrap pb-4" role="group" aria-label="Filter by sub-category">{capsules}</div>') if capsules_on else ''
    return (f'<div data-fscope>{caprow}'
            f'<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">{cards}</div>'
            f'<div data-fempty class="hidden text-center py-10 rounded-2xl bg-sand text-mute text-[14px]">New products in this category are coming soon.</div></div>')


def page_index():
    mhero = f'''{hero_slider()}'''
    cats = (f'<section class="max-w-[1160px] mx-auto px-4 md:px-6 pt-6 md:pt-10 pb-2">{sec_head("Shop by Category", "", None)}'
            f'<div class="flex gap-3 overflow-x-auto snap-x scroll-px-4 no-sb -mx-4 px-4 pb-2 md:mx-0 md:px-0 md:grid md:grid-cols-5 md:gap-5 md:overflow-visible">{"".join(cat_tile(c[0], c[1], c[2], "shrink-0 w-[30%] snap-start md:w-auto") for c in CATS)}</div></section>')
    by = lambda c: [p for p in PRODUCTS if p["cat"] == c]
    hotsec = cat_section("health-care", "Hot Products", by("health-care"), eyebrow="Most loved", img="hc-durex")
    featured = [P[i] for i in (18, 1, 19, 7, 11, 8, 26, 22)]
    featsec = cat_section("health-care", "Featured Products", featured, eyebrow="Handpicked for you", img="ig-babydoll", href="search.html")
    ld = {"@context": "https://schema.org", "@type": "OnlineStore", "name": SITE, "url": "https://the-secret-moments.example/", "logo": "assets/img/logo.svg"}
    return (head(f"{SITE} | Sexual wellness, intimates & beauty in Bangladesh", "Condoms, lubricants, intimate care, lingerie, cosmetics, jewelry and pet food with discreet packaging and cash on delivery all over Bangladesh.", "index.html")
            + header() + f'<h1 class="sr-only">{SITE}: condoms, lubricants, intimate care, lingerie, cosmetics, jewelry and pet food in Bangladesh</h1>' + mhero + hotsec
            + featsec
            + cat_section("inner-garments", "Inner Garments", by("inner-garments"))
            + cat_section("cosmetic", "Cosmetics", by("cosmetic"))
            + cat_section("jewelry", "Jewelry", by("jewelry"))
            + cat_section("pets-food", "Pets Food", by("pets-food"))
            + discreet_band()
            + f'<script type="application/ld+json">{json.dumps(ld)}</script>' + footer())


def page_category(slug):
    _, en, bn, key = CAT[slug]
    items = [p for p in PRODUCTS if p["cat"] == slug]
    chips = "".join(f'<a href="#" class="shrink-0 px-4 min-h-[40px] inline-flex items-center rounded-full border border-line text-[13px] text-txt bg-white hover:border-gold">{esc(x)}</a>' for x in SUBCATS[slug])
    groups = "" if len(TREE[slug]) == 1 else '<div class="max-w-[1160px] mx-auto px-4 md:px-6 pb-2 grid grid-cols-2 md:grid-cols-5 gap-x-6 gap-y-4">' + "".join(f'<div><div class="text-[12px] font-semibold tracking-[.12em] uppercase text-goldd mb-1">{esc(g)}</div>' + "".join(f'<a href="#" class="block py-0.5 text-[13px] text-txt">{esc(x)}</a>' for x in subs) + '</div>' for g, subs in TREE[slug]) + '</div>'
    if items:
        grid = filter_grid(slug, items, 4)
    else:
        grid = f'<div class="text-center py-16 bg-sand rounded-2xl"><div class="flex justify-center mb-4">{badge(key, 9, 80)}</div><p class="font-serif text-2xl">{t("New products arriving soon", "শীঘ্রই নতুন পণ্য আসছে")}</p><p class="text-mute text-sm mt-2">{t("Products will be added from the dashboard.", "ড্যাশবোর্ড থেকে পণ্য যোগ করা হবে।")}</p></div>'
    body = f'''<section class="bg-gradient-to-b from-cream to-white">
<div class="max-w-[1160px] mx-auto px-4 md:px-6 pt-8 pb-6 flex items-center gap-5">
<img src="assets/img/cat-{slug}.webp" alt="" width="80" height="80" class="shrink-0 w-16 h-16 md:w-20 md:h-20 rounded-2xl object-cover border border-gold">
<div><nav class="text-[12px] text-mute mb-1" aria-label="Breadcrumb"><a href="index.html" class="text-mute">{t("Home", "হোম")}</a> / {en}</nav>
<h1 class="font-serif font-semibold text-4xl md:text-5xl">{t(en, bn)}</h1></div>
</div>
{groups}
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
    opts = ["S", "M", "L", "XL"] if p["cat"] == "inner-garments" else (["50 ml", "100 ml"] if "parfum" in p["slug"] or "perfume" in p["slug"] else [])
    sizes = '<div><span class="text-[13px] text-mute">' + t("Size", "সাইজ") + '</span><div class="flex gap-2 mt-2" role="radiogroup">' + "".join(f'<button type="button" role="radio" aria-checked="{str(i == 1).lower()}" data-size class="min-w-[56px] min-h-[42px] px-4 rounded-full border text-[14px] ' + ('bg-ink text-goldl border-ink' if i == 1 else 'border-line text-txt bg-white') + f'">{o}</button>' for i, o in enumerate(opts)) + '</div></div>'
    if not opts:
        sizes = ''
    mbar = f'<div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-line p-3 pb-[calc(12px+env(safe-area-inset-bottom))] flex gap-2"><button class="flex-1 min-h-[48px] rounded-full border border-ink text-ink text-[14px] font-medium flex items-center justify-center gap-2" data-add="{p["id"]}" data-with-qty>{svg(I_BAG, 18)}{t("Add to Cart", "কার্টে যোগ")}</button><a href="checkout.html" class="flex-1 min-h-[48px] rounded-full bg-ink text-goldl text-[14px] font-medium grid place-items-center" data-buy="{p["id"]}">{t("Buy Now", "এখনই কিনুন")}</a></div>'
    ld = {"@context": "https://schema.org", "@type": "Product", "name": p["en"], "image": f'assets/img/{p["img"]}.webp', "category": cat[1],
          "brand": {"@type": "Brand", "name": SITE}, "offers": {"@type": "Offer", "priceCurrency": "BDT", "price": p["price"], "availability": "https://schema.org/InStock"}}
    body = f'''<div class="max-w-[1160px] mx-auto px-4 md:px-6 pt-5 text-[12px] text-mute"><a href="index.html" class="text-mute">{t("Home", "হোম")}</a> / <a href="category-{cat[0]}.html" class="text-mute">{cat[1]}</a> / {p["en"]}</div>
<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-6 grid md:grid-cols-2 gap-8 md:gap-12">
<div class="relative -mx-4 md:mx-0"><img src="assets/img/{p["img"]}.webp" alt="{p["en"]}" width="800" height="1000" fetchpriority="high" class="w-full aspect-[4/5] object-cover md:rounded-2xl bg-tile shadow-soft"><button class="absolute top-3 right-3 w-11 h-11 rounded-full bg-white/90 text-goldd grid place-items-center" aria-label="Save" data-wish="{p["id"]}">{svg(I_HEART, 20)}</button></div>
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
<ul class="text-[13px] text-mute grid gap-1 mt-2"><li>✓ {t("Discreet packaging", "গোপন প্যাকেজিং")}</li><li>✓ {t("Delivery in 1–3 days in Dhaka, 3–5 days outside", "ঢাকায় ১–৩ দিন, ঢাকার বাইরে ৩–৫ দিনে ডেলিভারি")}</li><li>✓ {t("Pay by cash on delivery or SSLCommerz", "ক্যাশ অন ডেলিভারি বা SSLCommerz দিয়ে পেমেন্ট")}</li></ul>
</div>
</section>
<section id="together" class="max-w-[1160px] mx-auto px-4 md:px-6 py-8">
<div class="rounded-2xl bg-sand p-5 md:p-8 grid md:grid-cols-[1fr_320px] gap-6 items-start">
<div><span class="text-[11px] md:text-[12px] font-semibold tracking-[.2em] uppercase text-goldd">{t("Complete the moment", "মুহূর্তটি পূর্ণ করুন")}</span>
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


def simple_page(fname, title, desc, body):
    return head(f"{title} | {SITE}", desc, fname) + header() + f'<section class="max-w-[1160px] mx-auto px-4 md:px-6 py-8 md:py-12">{body}</section>' + footer()


def page_search():
    body = f'''<h1 class="text-3xl md:text-4xl font-semibold mb-5">Search</h1>
<form action="search.html" method="get" role="search" class="flex gap-2 max-w-xl"><label for="sq" class="sr-only">Search</label>
<input id="sq" name="q" type="search" data-search-input placeholder="Search condoms, lingerie, perfume…" class="flex-1 min-w-0 min-h-[48px] px-5 rounded-full border border-line bg-white outline-none focus:border-gold">
<button class="btn-ink">Search</button></form>
<p class="text-mute text-[14px] mt-4" data-search-note></p>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6 mt-5" data-search-results></div>'''
    return simple_page("search.html", "Search", f"Search products at {SITE}.", body)


def page_wishlist():
    body = '''<h1 class="text-3xl md:text-4xl font-semibold mb-5">My wishlist</h1>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6" data-wish-list></div>'''
    return simple_page("wishlist.html", "Wishlist", f"Your saved products at {SITE}.", body)


def page_account():
    body = f'''<h1 class="text-3xl md:text-4xl font-semibold mb-2">My account</h1>
<p class="text-mute mb-6">Customer login comes with the dashboard. For now you can track an order with your phone number.</p>
<div class="grid md:grid-cols-2 gap-6">
<form id="track" class="bg-sand rounded-2xl p-6 grid gap-3" onsubmit="event.preventDefault();this.querySelector('[data-r]').classList.remove('hidden')">
<h2 class="text-xl font-semibold">Track order</h2>
<label class="text-[13px] text-mute" for="tp">Phone number</label><input id="tp" required pattern="01[0-9]{{9}}" placeholder="01XXXXXXXXX" class="min-h-[48px] px-4 rounded-xl border border-line bg-white">
<label class="text-[13px] text-mute" for="to">Order ID</label><input id="to" required placeholder="TSM-1001" class="min-h-[48px] px-4 rounded-xl border border-line bg-white">
<button class="btn-ink mt-1">Track</button>
<p data-r class="hidden text-[14px] text-txt">Demo: live tracking from Steadfast, Pathao and RedX will show here after the dashboard is connected.</p>
</form>
<div class="rounded-2xl border border-line p-6 grid gap-3 content-start">
<h2 class="text-xl font-semibold">Quick links</h2>
<a href="wishlist.html" class="text-txt">My wishlist →</a><a href="cart.html" class="text-txt">My bag →</a><a href="help.html#delivery" class="text-txt">Delivery &amp; returns →</a><a href="help.html#contact" class="text-txt">Contact us →</a>
</div></div>'''
    return simple_page("account.html", "My account", f"Track your {SITE} order.", body)


def page_help():
    sec = lambda i, h, b: f'<div id="{i}" class="scroll-mt-28 py-6 border-b border-line"><h2 class="text-2xl font-semibold mb-2">{h}</h2><div class="text-[15px] leading-relaxed text-[#5A4632] grid gap-2">{b}</div></div>'
    body = ('<h1 class="text-3xl md:text-4xl font-semibold mb-2">Help</h1><p class="text-mute">Demo text for the client preview. Final policies will be written with the client.</p>'
            + sec("delivery", "Delivery &amp; returns", "<p>Inside Dhaka: 1 to 3 days, delivery charge ৳60. Outside Dhaka: 3 to 5 days, ৳120. Couriers: Steadfast, Pathao and RedX.</p><p>Every parcel is packed in a plain box with no product name. For hygiene, opened intimate and health products cannot be returned. Wrong or damaged items are replaced.</p>")
            + sec("privacy", "Privacy policy", "<p>We only use your name, phone and address to deliver your order. We never share or sell your data, and the parcel never shows what is inside.</p>")
            + sec("contact", "Contact", '<p>Customer care (call or WhatsApp): <a href="tel:+8801669242140" class="font-semibold">01669242140</a></p><p>Email: <a href="mailto:thesecretmoments.ko@gmail.com" class="font-semibold">thesecretmoments.ko@gmail.com</a></p><p>Hours: 10 AM to 10 PM, every day.</p>'))
    return simple_page("help.html", "Help", f"Delivery, returns, privacy and contact for {SITE}.", body)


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


def write_tree():
    out = [{"slug": c[0], "name": c[1], "name_bn": c[2], "groups": [{"name": g, "children": subs} for g, subs in TREE[c[0]]]} for c in CATS]
    with open(os.path.join(ROOT, "assets/js/categories.json"), "w", encoding="utf-8") as f:
        json.dump(out, f, ensure_ascii=False, indent=1)


def main():
    write_tree()
    write("index.html", page_index())
    for c in CATS:
        write(f"category-{c[0]}.html", page_category(c[0]))
    for p in PRODUCTS:
        write(f"product-{p['slug']}.html", page_product(p))
    write("cart.html", page_cart())
    write("checkout.html", page_checkout())
    write("search.html", page_search())
    write("wishlist.html", page_wishlist())
    write("account.html", page_account())
    write("help.html", page_help())
    data = {p["id"]: {k: p[k] for k in ("en", "bn", "price", "img", "slug", "pairs", "cat", "sub")} for p in PRODUCTS}
    with open(os.path.join(ROOT, "assets/js/products.json"), "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False)
    # sitemap for SEO
    pages = ["index.html", "cart.html", "help.html"] + [f"category-{c[0]}.html" for c in CATS] + [f"product-{p['slug']}.html" for p in PRODUCTS]
    with open(os.path.join(ROOT, "sitemap.xml"), "w") as f:
        f.write('<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n' + "".join(f"<url><loc>{p}</loc></url>\n" for p in pages) + "</urlset>\n")
    print("built", 3 + len(CATS) + len(PRODUCTS), "pages")


if __name__ == "__main__":
    main()
