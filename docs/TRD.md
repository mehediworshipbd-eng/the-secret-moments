# The Secret Moments: Technical Requirements Document (TRD)

| | |
|---|---|
| Version | 1.0 (13 Dec 2026) |
| Related | [PRD](PRD.md) · [Database guide](DATABASE.md) · [schema.sql](database/schema.sql) · [seed.sql](database/seed.sql) |

This document says **how** the PRD gets built: stack, structure, integrations, speed plan, security and deployment on Hostinger shared hosting.

## 1. Stack

| Layer | Choice | Why |
|---|---|---|
| Language | PHP 8.3+ (8.4 if Hostinger offers it) | Required by Laravel 13 |
| Framework | **Laravel 13** (supported to Q3 2027 bug fixes, Mar 2028 security) | Mature, fast with caching, runs on shared hosting |
| Database | MySQL 8 / MariaDB 10.6+ (whatever Hostinger provides), InnoDB, utf8mb4 | Given; Bangla text needs utf8mb4 |
| Storefront UI | Blade templates + **Tailwind CSS** (purged, minified) + **vanilla JS** modules | Smallest possible CSS/JS; the existing preview already uses this |
| Dashboard UI | Blade + Tailwind + **Alpine.js** (~15 KB) for interactivity; Chart.js loaded only on report pages | No SPA build needed; quick to develop; speed matters less in admin |
| Build | Vite (Laravel default), built locally/CI, compiled assets uploaded | Shared hosting has no Node at runtime |
| Cache / queue / session | `file` cache, `database` queue, `file` sessions | Redis is not available on shared plans |
| Images | Intervention Image v3 (GD driver) → WebP | GD with WebP is available on Hostinger |
| Server | Hostinger shared hosting (LiteSpeed web server, OPcache) | Given |
| CDN (recommended) | Cloudflare free plan in front of the domain | Edge caching of images/CSS/JS near Bangladeshi users, free SSL, DDoS protection |

Key packages (keep the list short to stay fast):

- `intervention/image` (image resize/WebP)
- `spatie/laravel-sitemap` (XML sitemap)
- `maatwebsite/excel` or `openspout/openspout` (CSV/Excel export; OpenSpout is lighter)
- `barryvdh/laravel-dompdf` (invoice PDF), or print-friendly HTML invoice (lighter, preferred)
- No admin template frameworks (Filament/Nova) to keep full control of design and weight.

Roles and permissions are custom (tables `roles`, `permissions`, `permission_role`) and checked with Laravel Gates. This is lighter than a package and fits the "Super Admin + staff" need.

## 2. Architecture

```
Browser ──HTTPS──> Cloudflare (static cache) ──> LiteSpeed (Hostinger) ──> Laravel
                                                                │
                           ┌────────────────────────────────────┼─────────────────────────┐
                           │                                    │                         │
                     Full-page cache                       MySQL database          Cron (every minute)
                  (HTML for guests, file)                                        schedule:run → queue:work
                                                                                  (SMS, courier sync, images,
                                                                                   reports, sitemap)
External APIs:  SSLCommerz · Steadfast · Pathao · RedX · SMS gateway
```

Monolith Laravel app with two areas:

- **Storefront** (`/`, public, heavily cached)
- **Dashboard** (`/{ADMIN_PATH}`, e.g. `/tsm-panel`, set in `.env`; separate `admin` auth guard)

### 2.1 Folder structure

```
app/
  Http/Controllers/Store/      Home, Category, Product, Search, Cart, Checkout, Account, Track, Page, Payment
  Http/Controllers/Admin/      Dashboard, Order, Shipment, Product, Category, Stock, Coupon, FlashSale, Bundle,
                               Customer, Banner, Menu, HomeSection, Page, Review, Report, Setting, Staff, Role
  Http/Controllers/Webhook/    SslCommerz, Steadfast, Pathao, Redx
  Http/Middleware/             PageCache, SetLocale, AgeGate(optional server side), AdminPermission
  Models/                      one per table
  Services/
    Pricing/PricingService.php        price of a variant now (flash > bundle > regular)
    Cart/CartService.php              validates a cart payload from the browser
    Checkout/CheckoutService.php      builds and saves the order in one DB transaction
    Order/OrderStatusService.php      status changes + side effects (stock, SMS, history)
    Stock/StockService.php            all stock in/out, writes stock_movements
    Coupon/CouponService.php          validation + discount calculation
    Delivery/DeliveryChargeService.php
    Otp/OtpService.php
    Sms/SmsManager.php + Drivers/     (SmsNetBd, BulkSmsBd, SslWireless, Log)  ← driver chosen in Settings
    Courier/CourierManager.php + Drivers/ (Steadfast, Pathao, Redx, Manual) implementing CourierDriver
    Payment/SslCommerzService.php
    Report/ReportService.php          reads daily_sales_summaries
    Settings/SettingsRepository.php   cached key/value settings
  Jobs/        SendSms, BookShipment, SyncShipmentStatus, ProcessProductImage, RebuildDailySummary, WarmPageCache
  Console/     schedule in routes/console.php
resources/views/store/…  resources/views/admin/…
resources/css/store.css  resources/css/admin.css
resources/js/store/*.js  (cart.js, product.js, checkout.js, slider.js, search.js, lang.js)
database/migrations/  database/seeders/ (Roles, Permissions, Settings, DeliveryZones, Couriers, Categories, Pages)
lang/en/*.php  lang/bn/*.php    (UI strings)
```

### 2.2 Courier driver interface

```php
interface CourierDriver {
    public function createParcel(Order $order, array $options): ShipmentResult; // consignment_id, tracking_code, raw
    public function bulkCreate(Collection $orders, array $options): array;      // Steadfast supports bulk
    public function status(Shipment $shipment): ShipmentStatus;                  // normalised status
    public function cancel(Shipment $shipment): bool;
    public function locations(string $type, ?string $parentId = null): array;    // Pathao city/zone/area, RedX areas
    public function handleWebhook(Request $request): ?ShipmentStatus;
}
```

Each driver maps the courier's own status words to our normalised `shipments.status` (`created, picked, in_transit, delivered, partial, returned, cancelled`). The mapping table lives in the driver and is unit-tested.

| Courier | API facts to implement (verify against the merchant docs when keys arrive) |
|---|---|
| **Steadfast** | Base `https://portal.packzy.com/api/v1`; headers `Api-Key`, `Secret-Key`; `POST /create_order` (invoice, recipient_name, recipient_phone, recipient_address, cod_amount, note), `POST /create_order/bulk-order` (up to 500), `GET /status_by_cid/{id}`, `/status_by_invoice/{invoice}`, `/status_by_trackingcode/{code}`, `GET /get_balance`; webhook for status updates |
| **Pathao** | Base `https://api-hermes.pathao.com` (sandbox `https://courier-api-sandbox.pathao.com`); OAuth token `POST /aladdin/api/v1/issue-token` (client_id, client_secret, username, password) cached until expiry, refresh token; `POST /aladdin/api/v1/orders` (store_id, merchant_order_id, recipient_name/phone/address, recipient_city/zone/area, delivery_type 48, item_type 2, item_quantity, item_weight, amount_to_collect, item_description); location lists `city-list`, `cities/{id}/zone-list`, `zones/{id}/area-list`; webhook available |
| **RedX** | Base `https://openapi.redx.com.bd/v1.0.0-beta` (sandbox `https://sandbox.redx.com.bd/v1.0.0-beta`); header `API-ACCESS-TOKEN: Bearer {token}`; `POST /parcel` (customer_name, customer_phone, delivery_area, delivery_area_id, customer_address, merchant_invoice_id, cash_collection_amount, parcel_weight, value); `GET /areas`; `GET /parcel/track/{tracking_id}`, `GET /parcel/info/{tracking_id}`; webhook available |

Location lists are cached in `courier_locations` and refreshed weekly by a scheduled job.

### 2.3 Payment: SSLCommerz

1. Checkout creates the order (`payment_status = unpaid`, stock **reserved**) and a `payments` row with our unique `tran_id`.
2. Server calls SSLCommerz session API (`/gwprocess/v4/api.php`, sandbox or live from Settings) with amount, tran_id, success/fail/cancel/IPN URLs, customer info; product names sent as a generic "Order {number}".
3. Customer pays on the gateway (bKash, Nagad, cards, banking).
4. **IPN** (server-to-server) and the success redirect both call the **validation API** (`/validator/api/validationserverAPI.php`) with `val_id`; we check status `VALID`/`VALIDATED`, amount and currency match, and tran_id exists. Only then: payment `success`, order `paid`, reservation becomes a sale.
5. Fail/cancel: payment `failed`, order stays `pending` with COD switch offered, reservation released after 30 minutes by a scheduled job.

The IPN handler is idempotent (same tran_id processed once, row lock).

### 2.4 SMS and OTP

- `SmsManager` with drivers; first driver chosen when the client picks a Bangladeshi provider (e.g. sms.net.bd, BulkSMSBD, SSL Wireless). A `log` driver is used in development.
- OTP: 6 random digits, stored as hash in `otp_codes`, 5 min expiry, 5 attempts. Rate limits with Laravel `RateLimiter`: per phone 3/15 min and 10/day, per IP 20/hour. Turnstile (Cloudflare's free CAPTCHA) shown after 2 OTP requests from the same IP to stop SMS-bombing.
- Order SMS are queued jobs, so checkout is never slowed by the SMS API.

## 3. Routes

### 3.1 Storefront (Blade pages)

| Method | URL | Purpose |
|---|---|---|
| GET | `/` | Home (sections from DB) |
| GET | `/c/{slug}` | Category page (any level), filters as query string |
| GET | `/p/{slug}` | Product page |
| GET | `/box/{slug}` | Secret Box bundle page |
| GET | `/flash-sale/{slug?}` | Flash sale page |
| GET | `/search?q=` | Search results |
| GET | `/cart` | Cart |
| GET | `/checkout` | Checkout |
| GET | `/order/success/{number}` | Thank-you page (signed URL) |
| GET | `/track` · POST `/track` | Track order by number + phone |
| GET | `/page/{slug}` | Content pages |
| GET/POST | `/login`, `/register`, `/forgot-password` | Customer auth (password or OTP) |
| GET | `/account`, `/account/orders`, `/account/orders/{number}`, `/account/addresses`, `/account/wishlist` | Customer area |
| GET | `/sitemap.xml`, `/robots.txt` | SEO |
| GET | `/lang/{en\|bn}` | Switch language (cookie) |

English and Bangla share the same URLs; language comes from a cookie, and the page cache key includes it. (Optional later: `/bn/...` prefix for separate Bangla SEO.)

### 3.2 Storefront JSON API (`/api/v1`, same domain, rate-limited)

| Method | URL | Purpose |
|---|---|---|
| GET | `/search/suggest?q=` | Instant search (cached 10 min per query) |
| POST | `/cart/validate` | Send local cart → returns current prices, stock, flash prices, cross-sells |
| POST | `/coupon/apply` | Validate coupon for a cart + phone |
| GET | `/delivery/charge?district=&subtotal=` | Delivery charge |
| POST | `/otp/send` · `/otp/verify` | Phone OTP (purpose: checkout/login/register/track/reset) |
| POST | `/checkout` | Place order (requires verified OTP token when OTP is on) |
| POST | `/checkout/incomplete` | Save phone + cart when the customer stops at checkout (debounced) |
| POST | `/payment/sslcommerz/init/{order}` | Start online payment |
| POST | `/wishlist/toggle` | Logged-in only |
| POST | `/reviews` | Verified buyer review |
| POST | `/newsletter` | Subscribe |
| GET | `/me` | Login state + small user info (so cached pages stay generic) |

### 3.3 Webhooks / callbacks (CSRF-exempt, verified)

| URL | Verification |
|---|---|
| `POST /payment/sslcommerz/ipn`, `/success`, `/fail`, `/cancel` | Validation API call with val_id |
| `POST /webhook/steadfast` | Bearer token / secret set in Steadfast panel |
| `POST /webhook/pathao` | Pathao webhook secret header |
| `POST /webhook/redx` | Shared secret in URL/header |

Each webhook logs to `shipment_events`, is idempotent, and only moves status forward.

### 3.4 Dashboard (`/{ADMIN_PATH}`, auth:admin + permission middleware)

Resource routes for: `orders` (+ `orders/{id}/status`, `orders/{id}/invoice`, `orders/bulk`), `shipments` (`book`, `bulk-book`, `sync`, `cancel`), `incomplete-orders`, `products` (+ `duplicate`, `import`, `export`, `bulk-update`), `categories` (+ `reorder`), `brands`, `attributes`, `stock` (`index`, `adjust`), `purchases`, `suppliers`, `coupons`, `flash-sales`, `bundles`, `customers` (+ `block`), `reviews`, `banners`, `menus`, `home-sections` (+ `reorder`), `pages`, `redirects`, `reports/{sales|profit|stock|courier|products}` (+ `export`), `settings/{group}`, `delivery-zones`, `couriers`, `staff`, `roles`, `activity-log`, `cache/clear`.

## 4. Speed plan (the most important part)

Target: Lighthouse mobile 90+, LCP < 2.5 s on slow 4G, repeat visits nearly instant.

### 4.1 Server side

1. **Full-page HTML cache for guests.** `PageCache` middleware stores the rendered HTML of home, category, product, bundle and content pages in the file cache (key = URL + query + language). Served in ~5–20 ms without touching the database. Anything personal (cart count, login name, wishlist hearts) is filled in by JS from `localStorage` and `/api/v1/me`, so the cached HTML is identical for everyone.
2. **Cache invalidation by version tags:** saving a product clears its page, its category pages and the home page; saving banners/menus/settings/home sections bumps a global version (whole storefront cache refreshes). Flash sale start/end triggers a refresh at the exact time via the scheduler. A "Clear cache" button exists in Settings.
3. **Query cache:** settings, menus, category tree and home sections cached forever until edited.
4. Laravel production optimisation on every deploy: `php artisan optimize` (config, routes, views, events cached), `composer install --no-dev --optimize-autoloader --classmap-authoritative`. OPcache enabled (Hostinger default).
5. **Lean queries:** listing pages read only `products` (cached `min_price`, `total_stock`, `thumbnail`, rating), no N+1 (eager loading enforced with `Model::preventLazyLoading()` in dev). Indexes in schema match the listing/filter queries.
6. Dashboard numbers read from `daily_sales_summaries`, not by summing all orders each time.
7. Gzip/Brotli and HTTP/2 or HTTP/3 come from LiteSpeed/Cloudflare.

### 4.2 Front end

1. **CSS:** one Tailwind file per area, purged, minified (target < 30 KB storefront). Critical above-the-fold CSS inlined in `<head>`, the rest loaded non-blocking.
2. **JS:** vanilla ES modules, `defer`, page-specific (product page loads only `product.js`). Target < 20 KB total on any storefront page. No jQuery, no big sliders (custom 2 KB slider already in the preview).
3. **Images:**
   - Upload pipeline converts to WebP and makes 3 sizes (sm 400 px, md 800 px, lg 1200 px) in a queued job; original kept.
   - `<img srcset sizes width height loading="lazy" decoding="async">` everywhere; first hero image is `fetchpriority="high"` and **not** lazy, with a `<link rel="preload">`.
   - Banners have separate mobile images (smaller files for phones).
   - Optional: AVIF later if GD supports it on the server.
4. **Fonts:** at most 2 families, WOFF2, self-hosted, `font-display: swap`, subset to Latin + Bengali, preload the main one. Bangla uses a system fallback first to avoid blocking.
5. **Long cache headers:** `/build/*` and `/storage/products/*` get `Cache-Control: public, max-age=31536000, immutable` (file names are hashed/versioned). HTML gets short cache with revalidation.
6. **Prefetch on hover/touch** of product links (`<link rel="prefetch">` via a tiny script) so the next page feels instant.
7. **Service worker (phase 2 PWA):** cache CSS/JS/fonts/logo for offline-tolerant repeat visits.

### 4.3 Measuring

Lighthouse CI on key pages before each release; Real-user Web Vitals sent to Google Analytics 4. Any page over budget blocks the release.

## 5. Core flows (technical)

### 5.1 Checkout transaction

```
POST /api/v1/checkout
 ├─ validate input (BD phone regex ^01[3-9]\d{8}$, address length, zone)
 ├─ check OTP token (if required) and blocked-phone list
 ├─ CartService: load variants FOR UPDATE, re-price with PricingService (flash/bundle), check stock
 ├─ CouponService: validate + calculate discount
 ├─ DeliveryChargeService: zone charge / free rules
 ├─ DB::transaction
 │    ├─ upsert customer by phone
 │    ├─ create order (number from an atomic daily counter) + order_items (with unit_cost snapshot)
 │    ├─ COD: stock deducted at "confirmed" (pending orders hold no stock)
 │    │   Online: reserve stock (reserved_qty += qty)
 │    ├─ coupon_usages + coupons.used_count++, flash_sale_items.sold_qty++
 │    └─ order_status_histories (pending)
 ├─ queue SMS "order placed"; mark incomplete_order converted
 └─ return {order_number, payment_redirect_url?}
```

Order number: a row-locked counter per day (`settings` key `order_counter_{YYMMDD}` or a tiny `sequences` table) to avoid duplicates under load.

### 5.2 Status side effects (OrderStatusService)

| Change | Side effects |
|---|---|
| → confirmed | Stock out (`stock_movements` type `sale`), SMS "confirmed" |
| → shipped | Set by courier booking; SMS with tracking code |
| → delivered | `delivered_at`, payment `paid` for COD, customer counters, `sold_count`, daily summary refresh |
| → cancelled | Stock back if it was taken out; release reservation; coupon use reversed |
| → returned | Stock back (type `return`) after staff confirm; customer `returned_count`++ |

All transitions are validated against an allowed-transitions map.

### 5.3 Scheduled jobs (cron `* * * * * php artisan schedule:run`)

| Job | Frequency |
|---|---|
| `queue:work --stop-when-empty --max-time=50` | every minute (shared hosting has no daemon) |
| Sync active shipments with courier APIs (only those not updated by webhook in 2 h) | every 30 min |
| Release expired online-payment reservations | every 10 min |
| Flash sale start/end cache refresh | every minute (cheap check) |
| Rebuild today's `daily_sales_summaries`; full rebuild of last 7 days | every 15 min / nightly |
| Low-stock digest email to admin | daily 9 AM Dhaka |
| Sitemap regenerate | daily |
| Courier location list refresh | weekly |
| Prune old OTP codes, sms_logs > 90 days, activity logs > 1 year | daily |
| Database backup (mysqldump gzip to storage + optional Google Drive) | daily 3 AM |

## 6. Security

- HTTPS only (HSTS), secure + HttpOnly + SameSite=Lax cookies.
- Separate guards: `web` (customers) and `admin` (staff). Admin at a secret path from `.env`, login rate-limited (5/min), optional 2FA (phase 2), staff sessions expire after 8 h idle.
- Every admin route has a permission middleware (`can:orders.edit`, …); Super Admin bypasses via `Gate::before`.
- Cost price and profit columns are hidden in views and exports unless the permission is present.
- API keys (SSLCommerz, couriers, SMS) stored encrypted with `Crypt` (APP_KEY), never shown again in full in the UI.
- CSRF on all forms; webhooks verified as in section 3.3.
- Validation with Form Requests; Eloquent / bindings only (no raw SQL with input).
- File uploads: images only, max 5 MB, re-encoded by Intervention (strips EXIF and any embedded code), stored outside `public` except generated WebP.
- Rate limits: OTP, login, checkout (5 orders/hour per phone and per IP), search suggest, coupon apply.
- Activity log for all admin writes.
- `APP_DEBUG=false` in production; errors logged to daily files; optional email alert on 500 errors.
- Daily backups + before each deploy.

## 7. SEO

Server-rendered HTML; clean slugs; unique `<title>`/meta per page with dashboard override; canonical URLs (filters use `noindex,follow` beyond the first filter); Open Graph + Twitter cards; JSON-LD `Product` (price, availability, rating), `BreadcrumbList`, `Organization`, `WebSite` with search action; `hreflang` once a `/bn/` prefix is added; XML sitemap (products, categories, pages, bundles); `robots.txt` blocks `/cart`, `/checkout`, `/account`, admin path; 301 redirects manager; image alt text from product names. Adult content: mark pages appropriately and avoid explicit text in meta for ad/SEO policy safety.

## 8. Localisation

- UI strings in `lang/en` and `lang/bn`. Content fields `*_en` / `*_bn` in the database, with a model accessor `->t('name')` that falls back to English.
- Numbers and prices can show Bangla digits in BN mode (helper `bn_digits()`), currency `৳`.
- Dates displayed in `Asia/Dhaka`; stored in UTC.

## 9. Hostinger deployment

1. hPanel: create MySQL database + user; PHP version 8.3/8.4; enable extensions `gd`, `intl`, `mbstring`, `pdo_mysql`, `zip`, `bcmath`, `fileinfo`, `exif`, `opcache`.
2. Enable SSH (available on Hostinger shared plans) and Git deploy: repository cloned outside `public_html`; `public_html` points to (or symlinks) Laravel's `public/`. If the document root cannot be changed, use a root `.htaccess` that rewrites to `public/`.
3. `.env` with production values, `APP_KEY` generated once and backed up safely (it decrypts API keys).
4. Deploy script (run over SSH or GitHub Action via SSH):
   `git pull && composer install --no-dev -o && php artisan migrate --force && php artisan optimize && php artisan storage:link && php artisan page-cache:clear`
   Front-end assets are built by GitHub Actions (`npm ci && npm run build`) and committed to a release branch or uploaded, because shared hosting has no Node.
5. hPanel cron: `* * * * * cd ~/tsm && php artisan schedule:run >> /dev/null 2>&1`.
6. Cloudflare (recommended): DNS proxied, SSL Full (strict), cache rule for `/build/*` and `/storage/*`, bypass cache for `/api/*`, `/cart`, `/checkout`, `/account*`, admin path.
7. Environments: `local` (developer), `staging` (sub-domain on the same plan, sandbox keys), `production`.

## 10. Testing and quality

- Pest/PHPUnit feature tests for: pricing rules, coupon rules, delivery charges, checkout transaction (stock, totals, OTP), status transitions and stock effects, SSLCommerz validation (faked HTTP), each courier driver (faked HTTP, status mapping), permissions on admin routes.
- Browser smoke test (Playwright) for: home → product → cart → checkout (COD) → track order, on a 360 px viewport.
- Lighthouse budget check on home, category and product pages.
- Code style with Laravel Pint; GitHub Actions run tests on every pull request.

## 11. Environment variables (main)

```
APP_NAME, APP_URL, APP_ENV, APP_KEY, APP_DEBUG=false, APP_TIMEZONE=UTC
ADMIN_PATH=tsm-panel
DB_CONNECTION=mysql DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD
CACHE_STORE=file  QUEUE_CONNECTION=database  SESSION_DRIVER=file
MAIL_* (Hostinger SMTP)
TURNSTILE_SITE_KEY TURNSTILE_SECRET
# SSLCommerz, courier and SMS keys are stored (encrypted) in the database via Settings, not .env,
# so the owner can change them from the dashboard.
```
