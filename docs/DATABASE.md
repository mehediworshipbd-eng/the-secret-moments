# The Secret Moments: Database design

| | |
|---|---|
| Version | 1.0 (13 Dec 2026) |
| Engine | MySQL 8 / MariaDB 10.6+, InnoDB, `utf8mb4_unicode_ci` |
| Files | [`database/schema.sql`](database/schema.sql) (all tables) · [`database/seed.sql`](database/seed.sql) (starter data) |
| Tested | Both files import cleanly on MariaDB 10.11 (53 tables) |

In the Laravel app each table becomes a migration and the seed becomes seeders; these SQL files are the single reference and can be imported into phpMyAdmin to review.

## 1. Conventions

- Primary keys `id BIGINT UNSIGNED AUTO_INCREMENT`; foreign keys `<table>_id`.
- Money `DECIMAL(12,2)` in BDT (never FLOAT).
- Bilingual content as paired columns: `name_en` / `name_bn`, `description_en` / `description_bn`. Faster than a separate translations table and enough for two languages.
- Times stored in UTC (`created_at`, `updated_at`), shown in Asia/Dhaka.
- Soft deletes (`deleted_at`) on `products`, `product_variants`, `orders`, `admins` so history and reports stay correct.
- Statuses are short `VARCHAR` values (validated in PHP enums), easier to extend than MySQL `ENUM`.
- Some totals are **cached columns** for speed (e.g. `products.min_price`, `products.total_stock`, `customers.orders_count`). They are updated by the services that change the source data.

## 2. Modules and tables

| Module | Tables | Notes |
|---|---|---|
| Settings | `settings` | Key/value store: site name, domain, contact, checkout rules, payment/SMS keys (encrypted). Cached in memory |
| Staff & access | `admins`, `roles`, `permissions`, `permission_role`, `activity_logs` | Super Admin role is `is_system` and bypasses checks |
| Customers | `customers`, `customer_addresses`, `otp_codes`, `sms_logs`, `wishlists`, `newsletter_subscribers` | One customer per phone; `password` NULL means guest/OTP-only |
| Catalog | `categories`, `brands`, `products`, `category_product`, `product_images`, `attributes`, `attribute_values`, `product_variants`, `attribute_value_variant`, `product_relations`, `bundles`, `bundle_items` | Every product has ≥ 1 variant; price, cost and stock live on the variant |
| Stock | `suppliers`, `purchases`, `purchase_items`, `stock_movements` | Ledger: every stock change is one row |
| Promotions | `coupons`, `coupon_targets`, `coupon_usages`, `flash_sales`, `flash_sale_items` | |
| Delivery | `delivery_zones` | Charges editable in dashboard (Inside Dhaka ৳60, Outside ৳120 seeded) |
| Orders | `orders`, `order_items`, `order_status_histories`, `payments`, `incomplete_orders` | Orders keep a snapshot of address, prices and **cost** |
| Couriers | `couriers`, `courier_locations`, `shipments`, `shipment_events` | Steadfast, Pathao, RedX + manual |
| Content | `banners`, `menus`, `menu_items`, `home_sections`, `pages`, `redirects`, `reviews` | Everything on the storefront is editable |
| Finance | `daily_sales_summaries`, `expense_categories`, `expenses` | Expenses are phase 2; v1 profit = sales − product cost |
| Laravel | `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` | From default migrations |

## 3. Relationship diagram (main tables)

```mermaid
erDiagram
    categories ||--o{ categories : "parent"
    categories ||--o{ products : "primary"
    categories }o--o{ products : "category_product"
    brands ||--o{ products : ""
    products ||--|{ product_variants : "has"
    products ||--o{ product_images : ""
    products }o--o{ products : "product_relations (cross-sell)"
    product_variants }o--o{ attribute_values : "attribute_value_variant"
    attributes ||--o{ attribute_values : ""
    bundles ||--|{ bundle_items : ""
    bundle_items }o--|| products : ""
    product_variants ||--o{ stock_movements : "ledger"
    purchases ||--|{ purchase_items : ""
    purchase_items }o--|| product_variants : ""
    suppliers ||--o{ purchases : ""
    flash_sales ||--|{ flash_sale_items : ""
    flash_sale_items }o--|| products : ""
    customers ||--o{ customer_addresses : ""
    customers ||--o{ orders : ""
    delivery_zones ||--o{ orders : ""
    coupons ||--o{ orders : ""
    coupons ||--o{ coupon_usages : ""
    orders ||--|{ order_items : ""
    order_items }o--|| product_variants : ""
    orders ||--o{ order_status_histories : ""
    orders ||--o{ payments : ""
    orders ||--o{ shipments : ""
    couriers ||--o{ shipments : ""
    shipments ||--o{ shipment_events : ""
    products ||--o{ reviews : ""
    roles ||--o{ admins : ""
    roles }o--o{ permissions : "permission_role"
    menus ||--o{ menu_items : ""
```

## 4. Important design decisions

### 4.1 Variants hold price, cost and stock

A simple product (e.g. one lubricant) gets one hidden "default" variant. A bra gets one variant per colour × size. This means stock, cart, order items and profit always work the same way. `products.min_price`, `max_price` and `total_stock` are recalculated when variants change, so listing pages need no join.

### 4.2 Categories: 3 levels with a path

`parent_id` + `depth` (0 main, 1 group, 2 sub) + `path` ("1/4/12"). Showing a main category's products (including all sub-categories) is one query: `WHERE c.path LIKE '1/%' OR c.id = 1`. `link_to_category_id` handles the client doc's alias (Cosmetic › Health & Beauty → Health Care). Seeded from `assets/js/categories.json`.

### 4.3 Orders are snapshots

`orders` copies name, phone and address; `order_items` copies product name, variant label, SKU, unit price, regular price and **unit_cost**. Editing or deleting a product later never changes old orders or old profit numbers.

### 4.4 Stock ledger

`product_variants.stock_qty` is the live number. Every change (purchase, sale on confirm, cancel, return, adjustment, damage) inserts a `stock_movements` row with the quantity (+/−), the balance after, who did it and the linked order/purchase. Stock can be audited and rebuilt from the ledger. Online-paid orders use `reserved_qty` until payment succeeds.

### 4.5 Shipments

One order can have several `shipments` (e.g. first booking failed or was re-booked with another courier); only one has `is_active = 1`. `courier_status` keeps the courier's own word, `status` the normalised one. `courier_charge` is stored now so courier fees can join profit/loss in phase 2.

### 4.6 Settings, not code

Site name, domain, contact info, checkout rules (OTP on/off, guest checkout), payment, SMS and courier keys all live in the database so the owner can change them from the dashboard. Secrets are encrypted with the app key.

## 5. Profit (v1: product cost only)

Counted on **delivered** orders in the period:

```
Net sales     = Σ orders.subtotal − Σ orders.discount_total
Product cost  = Σ order_items.unit_cost × (quantity − returned_qty)
Gross profit  = Net sales − Product cost
Margin %      = Gross profit ÷ Net sales × 100
Delivery charges collected are reported separately (they pay the courier).
```

```sql
SELECT DATE(CONVERT_TZ(o.delivered_at,'+00:00','+06:00')) AS day,
       COUNT(DISTINCT o.id)                               AS orders,
       SUM(o.subtotal - o.discount_total)                 AS net_sales,
       SUM(o.cost_total)                                  AS product_cost,
       SUM(o.subtotal - o.discount_total - o.cost_total)  AS gross_profit
FROM orders o
WHERE o.status = 'delivered'
  AND o.delivered_at >= ? AND o.delivered_at < ?
  AND o.deleted_at IS NULL
GROUP BY day ORDER BY day;
```

`orders.cost_total` is the sum of item costs saved at order time (updated if items are edited or partly returned). The dashboard reads the same numbers from `daily_sales_summaries`, rebuilt every 15 minutes and whenever an order changes state, so it opens instantly even with many orders.

## 6. Index notes

- Listing: `products (status, category_id, published_at)`, flags index for featured/new, `(status, sold_count)` for best sellers.
- Search: `FULLTEXT (name_en, name_bn, short_description_en)`; for Bangla partial matches the app also uses `LIKE 'term%'` on names (small catalog, fast enough). Move to Meilisearch later only if the catalog grows past ~20k products and a VPS is used.
- Orders: `(status, created_at)` for dashboard tabs, `phone` for lookup/track, `delivered_at` for profit reports.
- Shipments: `(courier_id, consignment_id)` for webhooks, `(is_active, status, last_synced_at)` for the sync job.
- OTP: `(phone, purpose, created_at)` for rate limiting.

## 7. Seed data (seed.sql)

- Settings: site name "The Secret Moments", tagline, temporary site URL, contact phone **01669242140**, email **thesecretmoments.ko@gmail.com**, checkout (guest on, OTP on), COD on, SSLCommerz sandbox (off until keys).
- Roles: Super Admin, Manager, Order Staff, Stock Staff, with 24 permissions mapped.
- Delivery zones: Inside Dhaka ৳60, Outside Dhaka ৳120.
- Couriers: Steadfast (default), Pathao, RedX (inactive until keys) and Manual.
- Menus: header, footer ×2, mobile bottom bar.
- Pages: About, Privacy, Terms, Return & Refund (placeholder), How to order, FAQ.
- Expense categories (for phase 2).
- Categories come from the Laravel `CategorySeeder` reading `assets/js/categories.json` (5 main, 18 groups, 92 sub-categories).
- The first Super Admin is created with `php artisan tsm:create-admin` (no default password in seed).
