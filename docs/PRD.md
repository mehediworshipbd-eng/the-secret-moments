# The Secret Moments: Product Requirements Document (PRD)

| | |
|---|---|
| Version | 1.0 (13 Dec 2026) |
| Owner | Mehedi (The Secret Moments) |
| Status | Draft for review |
| Related | [TRD](TRD.md) · [Database guide](DATABASE.md) · [schema.sql](database/schema.sql) · [Category tree](../assets/js/categories.json) |

## 1. Summary

The Secret Moments is a Bangladeshi online shop for 18+ intimate wellness, lingerie and nightwear, cosmetics, fragrance, artificial jewelry and pet food. It is a fully custom website (no WordPress or Shopify) with its own admin dashboard, built with Laravel, MySQL, Tailwind CSS and plain JavaScript, hosted on Hostinger shared hosting.

Two things matter most:

1. **Speed.** Pages must open fast even on slow 3G mobile internet.
2. **Control.** The owner and staff run everything from the dashboard: products, stock, orders, courier booking, coupons, flash sales, banners, menus, home page sections, delivery charges, and sales and profit reports.

## 2. Goals and success measures

| Goal | Measure (target) |
|---|---|
| Fast on slow mobile | Home page Largest Contentful Paint under 2.5 s on "Slow 4G" (Lighthouse mobile); first visit page weight under 500 KB; repeat visit under 100 KB |
| Easy ordering | Guest can order in under 60 seconds with name, phone and address only |
| Fewer fake COD orders | Phone OTP for guest/COD orders; block list for known fake numbers |
| Fast operations | Staff can confirm an order and book a courier in 2 clicks; bulk booking of 50 orders in one action |
| Clear money view | Dashboard shows today / this month sales, orders and gross profit within 1 second |
| Discreet and trusted | 18+ age check, discreet packaging, plain courier item description, no product names in SMS |

## 3. Users and roles

| Role | Who | What they can do |
|---|---|---|
| Visitor / Guest | Anyone 18+ | Browse, search, add to cart, checkout with phone OTP, track an order by order number + phone |
| Registered customer | Shoppers who create an account | Everything a guest can, plus saved addresses, order history, wishlist, reviews, faster checkout |
| Super Admin | Mehedi | Full access to everything, including staff, roles, API keys and profit reports. Cannot be deleted |
| Staff | People who maintain the shop | Only the modules their role allows. Suggested roles: Manager, Order Staff, Stock Staff. Super Admin can create more roles and tick permissions per module |

Cost price and profit are hidden from staff unless their role has the `products.view_cost` / `reports.profit` permission.

## 4. Scope

### 4.1 In scope for version 1 (launch)

Storefront, customer accounts and OTP, cart and checkout, COD and SSLCommerz payment, order tracking, full dashboard (catalog, stock, orders, courier booking for Steadfast, Pathao and RedX, customers, coupons, flash sales, Secret Box bundles, content management, delivery charges, settings, staff and permissions, reports with product-cost profit), SEO basics, Bangla + English.

### 4.2 Later (phase 2)

Other expenses in profit/loss (ads, packaging, courier fees, salary), courier fraud-check score per phone number, abandoned-cart SMS, loyalty points, blog, bKash/Nagad direct (non-SSLCommerz) APIs, Facebook Pixel Conversions API server events, PWA "install app" and push notifications, multi-warehouse stock.

### 4.3 Out of scope

Marketplace (multiple sellers), native mobile apps, international shipping.

## 5. Storefront requirements

### 5.1 Global

- **Language switch** English / বাংলা on every page. All product, category, banner, menu and page text has an EN and BN field. If BN is empty, show EN.
- **18+ age check** popup on first visit (remembered on the device). Adult product photos can be marked "adult" and are blurred in listings until the age check is accepted.
- **Header:** logo, search, account, wishlist, cart count, mega menu built from categories (Main > Group > Sub). Mobile: app-like header, slide-in menu and a bottom bar (Home, Categories, Cart, Account).
- **Footer:** contact (01669242140, thesecretmoments.ko@gmail.com), menus, payment logos, social links, policy pages. All editable.
- **Site name and domain** come from Settings, so they can change later without code changes.
- **Floating WhatsApp / call button** (number from Settings).

### 5.2 Home page (built from dashboard "Home sections")

Sections can be added, removed, re-ordered and switched on/off: hero banner slider (desktop + mobile images), main category tiles, flash sale strip with countdown, product grids (Best sellers, New arrivals, Featured, any category), Secret Box bundles, promo banners, trust badges, customer reviews, newsletter.

### 5.3 Category and listing pages

- Breadcrumb, category banner, sub-category chips.
- Filters: price range, brand, size, colour, in-stock only. Sort: popular, newest, price low/high.
- Product cards: image, name, price, old price, discount %, "Flash sale" badge, quick add to cart.
- Pagination with "Load more" (no infinite scroll that breaks the back button).

### 5.4 Search

Instant suggestions after 2 letters (products and categories, EN + BN names). Results page with the same filters as category pages.

### 5.5 Product page

- Image gallery (swipe on mobile, zoom on desktop), variant picker (size, colour, pack), stock status ("Only 3 left"), quantity.
- Price, old price, flash-sale price and countdown when active.
- Add to cart, **Buy now** (straight to checkout), WhatsApp order button.
- Description, how to use, delivery info (charges pulled from delivery zones), return policy summary.
- **Frequently bought together / Secret Box:** related cross-sell products set by admin (e.g. condom → lubricant), with bundle discount.
- Reviews with rating summary; only verified buyers can review; names shown masked.
- Size guide for lingerie (per category).

### 5.6 Cart

Works without login (saved on the device). Change quantity, remove, apply coupon, see delivery charge estimate, cross-sell suggestions, free-delivery progress bar when a threshold is set.

### 5.7 Checkout (one page)

1. Name, phone (BD format 01XXXXXXXXX), optional alternative phone and email.
2. District + area + full address. Delivery zone and charge are picked automatically from the district (customer can change Inside/Outside Dhaka).
3. Note to the shop.
4. Coupon code.
5. Payment: **Cash on Delivery** or **Pay online (SSLCommerz: bKash, Nagad, cards, net banking)**.
6. Order summary with subtotal, discount, delivery charge, total.
7. **Phone OTP:** a 6-digit SMS code is sent to guests (and to logged-in customers whose phone is not verified yet) before the order is placed. Settings can switch OTP on/off for COD and online payment separately.
8. Success page with order number, "Track order" link and SMS confirmation.

If a visitor enters a phone number and leaves without ordering, the cart is saved as an **incomplete order** so staff can call them.

### 5.8 Accounts

- Register / login with **phone + password** or **phone + OTP** (no password needed). Email optional.
- Forgot password by OTP.
- My account: profile, saved addresses, orders with status timeline, wishlist, my reviews.
- A guest who later registers with the same phone sees their earlier orders.

### 5.9 Order tracking

Public "Track order" page: enter order number + phone. Shows status timeline (Placed → Confirmed → Packed → With courier → Delivered) and the courier tracking code/link once booked.

### 5.10 Notifications to customers

SMS on: order placed, order confirmed, shipped (with tracking code), delivered. Email copies if an email was given. Messages never name the products (privacy).

### 5.11 Content pages

About, Privacy, Terms, **Return & Refund policy (text to be provided; placeholder for now)**, How to order, FAQ, Contact. All editable.

## 6. Dashboard requirements

### 6.1 Home (overview)

- Cards: today's orders, today's sales, pending orders, low-stock items, this month sales, this month gross profit.
- Chart: sales and profit for last 30 days.
- Lists: latest orders, top-selling products, low-stock alerts, incomplete orders to call.
- Date filter: today, yesterday, 7 days, this month, last month, custom.

### 6.2 Orders

- List with tabs by status and counts: Pending, Confirmed, Processing (packed), Shipped, Delivered, On hold, Cancelled, Returned, Incomplete.
- Search by order number, phone, name, tracking code. Filters by date, payment method/status, courier, zone.
- Order detail: customer info and their past order record (total / delivered / returned), items, payment, status timeline, admin notes, courier shipment info.
- Actions: change status (with note), edit items/address/delivery charge, add manual discount, mark paid, print invoice, print courier label, assign to staff, cancel (stock comes back), mark returned (stock comes back).
- **Create order** manually for phone/Facebook orders.
- **Bulk actions:** change status, book with courier, print invoices/labels, export CSV.

### 6.3 Courier booking (Steadfast, Pathao, RedX)

- From an order or in bulk: pick courier → for Pathao/RedX also pick city/zone/area (pre-filled by best match) → book. The courier's consignment ID and tracking code are saved on the order and the order moves to **Shipped**.
- COD amount = order due amount (0 for prepaid orders), editable before booking.
- Parcel item description uses the product's **discreet name** (e.g. "Personal care item"), never the real product name.
- Status updates come automatically from the courier (webhook where offered, otherwise checked every 30 minutes). Delivered → order Delivered and paid; Returned → order Returned and stock back after staff confirms the parcel was received.
- Re-book with a different courier if a booking fails or is cancelled.
- Courier settings: on/off, sandbox/live, API keys, default courier, default weight.
- Other / own delivery option for manual tracking.

### 6.4 Products and catalog

- Products: EN/BN name and descriptions, primary + extra categories, brand, images (auto-converted to WebP in small/medium/large), variants (size/colour/pack) each with SKU, selling price, old price, **cost price**, stock and low-stock level. Flags: featured, new, best seller, adult, discreet parcel name, weight, SEO fields, status (draft/active/hidden).
- Cross-sell / related products picker.
- Duplicate product, bulk price/stock edit, CSV import/export.
- Categories: 3-level tree (Main > Group > Sub) seeded from the client's category document, drag to re-order, image/icon/banner, show in menu / home.
- Brands, attributes (Size, Colour, Pack) and values.

### 6.5 Stock

- Current stock per variant with value at cost.
- **Stock in** (purchase): supplier, date, items, quantity, unit cost. Updates stock and cost price.
- Adjustments: damage, lost, count correction, with reason.
- Every change is logged in a stock ledger (who, when, why, order/purchase link).
- Stock goes down when an order is **confirmed** (online paid orders reserve stock at payment). Cancel/return puts it back.
- Low-stock list and dashboard alert.

### 6.6 Marketing

- **Coupons:** code, percent / fixed / free delivery, max discount, minimum order, all products or selected categories/products, total and per-customer limits, first-order-only, start/end date, active switch, usage report.
- **Flash sales:** title, banner, start/end time, products or variants with sale price or % off, optional quantity limit per product and per order. Countdown on home and product pages. Ends automatically.
- **Secret Box bundles:** pick products, set bundle discount or fixed bundle price, image, dates.

### 6.7 Customers

List with phone, orders, delivered/returned counts, total spent, last order. Detail view with orders and addresses. Block a phone number (blocked numbers cannot place COD orders). Export CSV.

### 6.8 Content (website management)

Banners (hero, promo, category top, popup) with desktop + mobile images, link, schedule. Menus (header, footer, mobile bar) with drag and drop. Home sections builder. Pages editor. Reviews moderation. Newsletter subscribers. SEO redirects.

### 6.9 Reports

- **Sales:** by day/week/month, by category, by product, by payment method, by courier, by zone.
- **Profit (v1 = product cost only):** for delivered orders in a period: Net sales (subtotal − discounts) − Product cost (cost price saved on each order item at order time) = **Gross profit**, plus margin %. Delivery charges collected are shown separately. Returned and cancelled orders are excluded.
- **Stock report:** quantity and stock value at cost, slow-moving items.
- **Courier report:** booked, delivered, returned, delivery success % per courier.
- Export every report to CSV / Excel.
- Phase 2: add expenses (ads, packaging, courier fees, salary) to show net profit/loss.

### 6.10 Settings

- **General:** site name, domain / site URL, logo (dark and light), favicon, default language, order number prefix, currency symbol, 18+ age check on/off.
- **Contact:** phone 01669242140, WhatsApp, email thesecretmoments.ko@gmail.com, address, social links.
- **Delivery charges:** zones (Inside Dhaka ৳60, Outside Dhaka ৳120 to start), add/edit zones, charge, districts per zone, extra charge per kg, free delivery above amount. Changes apply to new orders immediately.
- **Checkout:** guest checkout on/off, OTP on/off for COD / online, minimum order amount.
- **Payment:** COD on/off, SSLCommerz on/off, sandbox/live, store ID and password (stored encrypted).
- **SMS:** provider, API key, sender ID, message templates (EN/BN).
- **SEO:** default meta title/description, Google Analytics / Tag Manager ID, Facebook Pixel ID.
- **Staff & roles:** add staff, set role, activate/deactivate, reset password. Roles with permission checkboxes per module.
- **Activity log:** who changed what and when.
- **Cache:** "Clear website cache" button.

## 7. Non-functional requirements

| Area | Requirement |
|---|---|
| Speed | See section 2 targets. Server response under 200 ms for cached pages. CSS under 30 KB, JS under 20 KB on storefront pages. Images WebP with correct sizes and lazy loading |
| Mobile | Mobile-first; works on 360 px wide screens; tap targets 44 px+ |
| Availability | Runs on Hostinger shared hosting; daily database backup kept 14 days |
| Security | HTTPS only, hashed passwords, CSRF protection, rate limits on login/OTP/checkout, encrypted API keys, admin at a non-obvious URL, role permissions checked on every admin action |
| Privacy | Discreet packaging, no product names in SMS/courier slips, customer data visible only to permitted staff |
| SEO | Clean URLs, per-page meta, Open Graph, Product schema (JSON-LD), XML sitemap, robots.txt, canonical URLs, 301 redirects manager |
| Browser support | Last 2 versions of Chrome, Safari, Firefox, Edge, Samsung Internet; Android 8+ |
| Language | Full Bangla + English for storefront; dashboard in English (Bangla labels optional later) |
| Accessibility | Alt text on images, visible focus, colour contrast AA for text |

## 8. Key business rules

1. Order number format: `{prefix}{YYMMDD}{4-digit counter}`, e.g. `TSM2612130001`. Prefix from Settings.
2. One customer record per phone number. Guest orders are linked to it automatically.
3. Prices shown and charged are always re-calculated on the server at checkout (cart prices from the browser are never trusted).
4. Price priority: flash sale price > bundle price > variant price. Coupons apply on top only if the coupon allows combining with flash sale.
5. Delivery charge is picked from the zone; free when the zone's or global "free above" amount is met or a free-delivery coupon is used.
6. Order statuses: `pending → confirmed → processing → shipped → delivered`; side states `on_hold`, `cancelled`, `returned`, `partial_delivered`. Every change is recorded with who and when.
7. Profit uses the cost price **saved on the order item when the order was placed**, so later cost changes don't rewrite history.
8. OTP: 6 digits, valid 5 minutes, max 5 tries, max 3 SMS per phone per 15 minutes and 10 per day.

## 9. Open questions (not blocking)

| # | Question | Default until answered |
|---|---|---|
| 1 | Final domain and site name | Editable in Settings; use a temporary URL |
| 2 | Return & refund policy text | Placeholder page |
| 3 | Shop / pickup address for couriers | Entered in courier settings later |
| 4 | SMS provider (e.g. sms.net.bd, BulkSMSBD, SSL Wireless) | Driver-based, pick any; needs sender ID approval |
| 5 | SSLCommerz store (sandbox now, live later) and courier API keys | Sandbox mode, add keys in Settings |
| 6 | Free delivery above an amount? | Off |
| 7 | Should SSLCommerz online payment also require OTP? | No (payment itself verifies the customer) |

## 10. Release plan

| Phase | Content |
|---|---|
| M1 Foundation | Laravel project, database, admin login, roles, settings, categories seed |
| M2 Catalog + storefront | Products, variants, images, home builder, category/product pages, search, language switch |
| M3 Checkout | Cart, checkout, OTP, COD, SSLCommerz, coupons, flash sales, bundles, order tracking, accounts |
| M4 Operations | Order management, stock, courier booking + status sync, invoices/labels, SMS |
| M5 Reports + launch | Dashboard, reports, SEO, speed tuning, backups, go live on Hostinger |
