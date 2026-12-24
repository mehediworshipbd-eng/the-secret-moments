# The Secret Moments: Laravel shop + dashboard

Storefront (black, flat gold and white design, fonts served from the site itself) and admin dashboard for
**thesecretmoments.com**. Laravel 13, PHP 8.3+, MySQL/MariaDB, Blade + Tailwind + small vanilla JS.
Built for Hostinger shared hosting: no Node, Redis or queue daemon needed on the server.

## What is inside

**Storefront**: home (hero banners, Hot / Featured / category sections), category + search pages with a filter sidebar (categories, price,
size, colour, brand, stock, sale) and sorting, product pages with sizes/options, stock note, "Frequently bought together" Secret Box
(10% off, set in Settings), WhatsApp order button, search, wishlist, bag, checkout (COD, SSLCommerz when
keys are added), phone OTP, promo codes, flash sales, delivery zones, thank-you page, track order, phone-OTP
customer login with order history, 18+ age check, Return/Refund, Privacy, Terms, FAQ pages, sitemap.xml,
robots.txt, JSON-LD.

**Dashboard** (`/{ADMIN_PATH}`): today's numbers, 14-day sales/profit chart, orders by status (filter,
search, bulk confirm / bulk send to courier), order page (status change with automatic stock in/out, staff
note, call discount, courier assign, invoice + discreet parcel label), phone orders, incomplete checkouts,
products (variants, price, cost, stock, images auto-converted to WebP), categories (3 levels), stock
(low/out, stock value, stock-in with weighted average cost, damage, full ledger), customers (block fake
orders), coupons, flash sales, banners, pages/policies, profit & loss (CSV export), sales report (status,
payment, courier success rate, districts), settings (store, contact, checkout + delivery charges, SSLCommerz,
SMS, couriers with encrypted keys), staff with roles (Super Admin, Manager, Order Staff, Stock Staff).

**Couriers**: Steadfast, Pathao, RedX drivers + Manual. Until API keys are added, choosing them shows a clear
message; Manual works now. Webhook URL for each courier is shown in Settings > Couriers.
**SMS/OTP**: BulkSMSBD, sms.net.bd or SSL Wireless. With no provider, messages go to the log and the OTP is
shown on screen only when `OTP_DEV_BYPASS=true` (local) or no provider is set.

## Run on your computer

```bash
cp .env.example .env            # set DB_*, APP_ENV=local, APP_DEBUG=true, OTP_DEV_BYPASS=true, PAGE_CACHE=false
composer install
php artisan key:generate
php artisan migrate --seed      # in local env also creates demo admin + demo orders
npm install && npm run build    # only when you change Blade classes or JS (built files are committed)
php artisan serve               # http://localhost:8000  ·  dashboard: http://localhost:8000/admin
```

Local demo login: `admin@thesecretmoment.com` / `Secret@2026` (only created when APP_ENV=local).

Tests: create an empty `tsm_test` database, then `php artisan test`.

## Live site (Hostinger)

- Code: `~/domains/thesecretmoments.com/app` is a clone of GitHub `main`; `public_html` is a link to `app/laravel/public`.
- Update: merge to `main`, push, then on the server
  `bash ~/domains/thesecretmoments.com/app/laravel/deploy/update.sh` (backs up the database first).
- Only on the server, never in Git: `.env`, `public/uploads`, the live database, `~/.tsm-db.cnf`, `~/backups`.
- Never import a computer database over the live one: it would erase customer orders.
- New admin login: `php artisan tsm:create-admin you@email.com "Your Name"`.
- Phone login and order codes stay off until an SMS provider is set in Dashboard > Settings.

## Notes

- Database tables come from `database/sql/schema.sql` (same file as docs/DATABASE.md), so phpMyAdmin and
  Laravel always match. Starter data: `database/sql/seed.sql` + seeders.
- Speed: guests get full-page cached HTML (`PAGE_CACHE=true`), bag/wishlist live in the browser,
  prices are always re-checked on the server at checkout. Cache clears automatically when products,
  categories, banners, pages or settings change (or Settings > Clear website cache).
- Profit v1 = delivered net sales − saved product cost per order item.
