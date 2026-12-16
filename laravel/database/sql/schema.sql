-- =====================================================================
-- The Secret Moments: MySQL database schema (v1.0, 13 Dec 2026)
-- Target: MySQL 8.0+ / MariaDB 10.6+, InnoDB, utf8mb4 (Bangla + emoji)
-- In the Laravel app these become migrations; this file is the reference
-- and can be imported directly into phpMyAdmin on Hostinger for review.
-- Money: DECIMAL(12,2) in BDT. Times: UTC in DB, shown as Asia/Dhaka.
-- Laravel framework tables (sessions, cache, jobs, failed_jobs,
-- password_reset_tokens) come from `php artisan` and are listed at the end.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. SETTINGS (site name, domain, contact, delivery rules, API keys)
-- ---------------------------------------------------------------------
CREATE TABLE settings (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `group`       VARCHAR(50)  NOT NULL DEFAULT 'general',  -- general, contact, delivery, payment, courier, sms, seo, social
  `key`         VARCHAR(100) NOT NULL,
  value         TEXT NULL,
  type          VARCHAR(20)  NOT NULL DEFAULT 'string',   -- string, text, int, bool, json, image, secret
  is_encrypted  TINYINT(1)   NOT NULL DEFAULT 0,          -- secrets stored with Laravel Crypt
  updated_at    TIMESTAMP NULL,
  UNIQUE KEY uq_settings_key (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. DASHBOARD USERS, ROLES, PERMISSIONS
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(50)  NOT NULL,          -- super-admin, manager, order-staff, stock-staff
  label       VARCHAR(100) NOT NULL,
  is_system   TINYINT(1)   NOT NULL DEFAULT 0, -- super-admin cannot be deleted/edited
  created_at  TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,          -- e.g. orders.view, orders.edit, courier.assign, reports.profit
  module      VARCHAR(50)  NOT NULL,          -- grouping in the role editor
  label       VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_permissions_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permission_role (
  role_id       BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_pr_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_pr_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admins (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id         BIGINT UNSIGNED NOT NULL,
  name            VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL,
  phone           VARCHAR(20)  NULL,
  password        VARCHAR(255) NOT NULL,
  avatar          VARCHAR(255) NULL,
  is_active       TINYINT(1)   NOT NULL DEFAULT 1,
  two_factor_secret TEXT NULL,                -- optional 2FA (phase 2)
  last_login_at   TIMESTAMP NULL,
  last_login_ip   VARCHAR(45) NULL,
  remember_token  VARCHAR(100) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  UNIQUE KEY uq_admins_email (email),
  CONSTRAINT fk_admins_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id     BIGINT UNSIGNED NULL,
  action       VARCHAR(50)  NOT NULL,         -- created, updated, deleted, status_changed, login, exported
  subject_type VARCHAR(100) NULL,             -- App\Models\Order ...
  subject_id   BIGINT UNSIGNED NULL,
  description  VARCHAR(255) NULL,
  changes      JSON NULL,                     -- {"old":{...},"new":{...}}
  ip           VARCHAR(45) NULL,
  created_at   TIMESTAMP NULL,
  KEY idx_al_subject (subject_type, subject_id),
  KEY idx_al_admin (admin_id, created_at),
  CONSTRAINT fk_al_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. CUSTOMERS, ADDRESSES, OTP
-- ---------------------------------------------------------------------
CREATE TABLE customers (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name               VARCHAR(100) NULL,
  phone              VARCHAR(20)  NOT NULL,   -- normalised 01XXXXXXXXX
  email              VARCHAR(150) NULL,
  password           VARCHAR(255) NULL,       -- NULL = guest / OTP-only customer
  phone_verified_at  TIMESTAMP NULL,
  gender             VARCHAR(10) NULL,
  date_of_birth      DATE NULL,
  is_blocked         TINYINT(1) NOT NULL DEFAULT 0,  -- fraud / fake-order block
  admin_note         TEXT NULL,
  orders_count       INT UNSIGNED NOT NULL DEFAULT 0,      -- denormalised for list speed
  delivered_count    INT UNSIGNED NOT NULL DEFAULT 0,
  returned_count     INT UNSIGNED NOT NULL DEFAULT 0,
  total_spent        DECIMAL(12,2) NOT NULL DEFAULT 0,
  last_order_at      TIMESTAMP NULL,
  remember_token     VARCHAR(100) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_customers_phone (phone),
  KEY idx_customers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customer_addresses (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id   BIGINT UNSIGNED NOT NULL,
  label         VARCHAR(30)  NULL,            -- Home, Office
  name          VARCHAR(100) NOT NULL,
  phone         VARCHAR(20)  NOT NULL,
  district      VARCHAR(60)  NULL,
  area          VARCHAR(100) NULL,            -- thana / upazila
  address       VARCHAR(500) NOT NULL,
  delivery_zone_id BIGINT UNSIGNED NULL,
  is_default    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_ca_customer (customer_id),
  CONSTRAINT fk_ca_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE otp_codes (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phone        VARCHAR(20) NOT NULL,
  purpose      VARCHAR(20) NOT NULL,          -- login, register, checkout, track, reset
  code_hash    VARCHAR(255) NOT NULL,         -- never store the plain code
  attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at   TIMESTAMP NOT NULL,
  verified_at  TIMESTAMP NULL,
  ip           VARCHAR(45) NULL,
  created_at   TIMESTAMP NULL,
  KEY idx_otp_phone (phone, purpose, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sms_logs (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phone        VARCHAR(20) NOT NULL,
  purpose      VARCHAR(30) NOT NULL,          -- otp, order_placed, order_shipped, campaign
  message      VARCHAR(640) NOT NULL,         -- OTP messages are stored masked
  provider     VARCHAR(30) NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'queued', -- queued, sent, failed
  response     TEXT NULL,
  order_id     BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_sms_phone (phone, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. CATALOG: categories, brands, products, variants, images
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id     BIGINT UNSIGNED NULL,         -- NULL = main category (Health Care ...)
  depth         TINYINT UNSIGNED NOT NULL DEFAULT 0, -- 0 main, 1 group (Bras), 2 sub (Push Up)
  path          VARCHAR(255) NOT NULL DEFAULT '',    -- materialised path "1/4/12" for fast subtree queries
  name_en       VARCHAR(120) NOT NULL,
  name_bn       VARCHAR(120) NULL,
  slug          VARCHAR(150) NOT NULL,
  description_en TEXT NULL,
  description_bn TEXT NULL,
  image         VARCHAR(255) NULL,            -- square tile image (webp)
  icon          VARCHAR(255) NULL,
  banner        VARCHAR(255) NULL,
  link_to_category_id BIGINT UNSIGNED NULL,   -- alias group (Cosmetic > Health & Beauty -> Health Care)
  sort_order    INT NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  show_in_menu  TINYINT(1) NOT NULL DEFAULT 1,
  show_on_home  TINYINT(1) NOT NULL DEFAULT 0,
  meta_title    VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_categories_slug (slug),
  KEY idx_categories_parent (parent_id, sort_order),
  KEY idx_categories_path (path),
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_categories_link FOREIGN KEY (link_to_category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brands (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  slug       VARCHAR(150) NOT NULL,
  logo       VARCHAR(255) NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_brands_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id       BIGINT UNSIGNED NOT NULL,      -- primary category (breadcrumb, URL)
  brand_id          BIGINT UNSIGNED NULL,
  name_en           VARCHAR(200) NOT NULL,
  name_bn           VARCHAR(200) NULL,
  slug              VARCHAR(220) NOT NULL,
  short_description_en VARCHAR(500) NULL,
  short_description_bn VARCHAR(500) NULL,
  description_en    MEDIUMTEXT NULL,
  description_bn    MEDIUMTEXT NULL,
  how_to_use_en     TEXT NULL,
  how_to_use_bn     TEXT NULL,
  thumbnail         VARCHAR(255) NULL,             -- main image path (webp), sizes generated
  video_url         VARCHAR(255) NULL,
  -- price range cached from variants so listing pages need no join
  min_price         DECIMAL(12,2) NOT NULL DEFAULT 0,
  max_price         DECIMAL(12,2) NOT NULL DEFAULT 0,
  compare_price     DECIMAL(12,2) NULL,            -- "was" price shown struck through
  total_stock       INT NOT NULL DEFAULT 0,        -- sum of variant stock (cached)
  has_variants      TINYINT(1) NOT NULL DEFAULT 0,
  status            VARCHAR(20) NOT NULL DEFAULT 'draft', -- draft, active, hidden
  is_featured       TINYINT(1) NOT NULL DEFAULT 0,
  is_new_arrival    TINYINT(1) NOT NULL DEFAULT 0,
  is_best_seller    TINYINT(1) NOT NULL DEFAULT 0, -- manual flag; auto list uses sold_count
  is_adult          TINYINT(1) NOT NULL DEFAULT 0, -- 18+ item: blurred thumb until age-check, discreet name on courier slip
  discreet_name     VARCHAR(100) NULL,             -- name printed on courier parcel, e.g. "Personal care item"
  weight_grams      INT UNSIGNED NULL,             -- for courier weight
  sold_count        INT UNSIGNED NOT NULL DEFAULT 0,
  view_count        INT UNSIGNED NOT NULL DEFAULT 0,
  rating_avg        DECIMAL(3,2) NOT NULL DEFAULT 0,
  rating_count      INT UNSIGNED NOT NULL DEFAULT 0,
  meta_title        VARCHAR(255) NULL,
  meta_description  VARCHAR(500) NULL,
  published_at      TIMESTAMP NULL,
  created_by        BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_listing (status, category_id, published_at),
  KEY idx_products_flags (status, is_featured, is_new_arrival),
  KEY idx_products_sold (status, sold_count),
  FULLTEXT KEY ft_products_search (name_en, name_bn, short_description_en),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_products_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
  CONSTRAINT fk_products_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- extra categories a product also appears in (e.g. a lube in Health Care and Secret Care)
CREATE TABLE category_product (
  category_id BIGINT UNSIGNED NOT NULL,
  product_id  BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (category_id, product_id),
  KEY idx_cp_product (product_id),
  CONSTRAINT fk_cp_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  CONSTRAINT fk_cp_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  BIGINT UNSIGNED NOT NULL,
  variant_id  BIGINT UNSIGNED NULL,           -- image for a specific colour
  path        VARCHAR(255) NOT NULL,          -- base path; -sm/-md/-lg .webp generated on upload
  alt_en      VARCHAR(200) NULL,
  alt_bn      VARCHAR(200) NULL,
  width       SMALLINT UNSIGNED NULL,
  height      SMALLINT UNSIGNED NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_pi_product (product_id, sort_order),
  CONSTRAINT fk_pi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- reusable options: Size (S, M, L, 32B ...), Color (Black, Red ...), Pack (3 pcs, 12 pcs)
CREATE TABLE attributes (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_en    VARCHAR(60) NOT NULL,
  name_bn    VARCHAR(60) NULL,
  type       VARCHAR(20) NOT NULL DEFAULT 'select', -- select, color, size
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attribute_values (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attribute_id BIGINT UNSIGNED NOT NULL,
  value_en     VARCHAR(60) NOT NULL,
  value_bn     VARCHAR(60) NULL,
  color_hex    VARCHAR(7) NULL,
  sort_order   INT NOT NULL DEFAULT 0,
  KEY idx_av_attr (attribute_id),
  CONSTRAINT fk_av_attr FOREIGN KEY (attribute_id) REFERENCES attributes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- EVERY product has at least one variant (a single "default" one when it has no options).
-- Stock, price and cost always live here, so stock and profit logic has one path.
CREATE TABLE product_variants (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id          BIGINT UNSIGNED NOT NULL,
  sku                 VARCHAR(64) NOT NULL,
  barcode             VARCHAR(64) NULL,
  label_en            VARCHAR(120) NULL,      -- "Black / 34B" (cached from values)
  label_bn            VARCHAR(120) NULL,
  price               DECIMAL(12,2) NOT NULL,          -- selling price
  compare_price       DECIMAL(12,2) NULL,              -- old price (strike-through)
  cost_price          DECIMAL(12,2) NOT NULL DEFAULT 0, -- buying cost, used for profit (admin only)
  stock_qty           INT NOT NULL DEFAULT 0,
  reserved_qty        INT NOT NULL DEFAULT 0,          -- held by pending/unpaid online orders
  low_stock_threshold INT NOT NULL DEFAULT 5,
  allow_backorder     TINYINT(1) NOT NULL DEFAULT 0,
  weight_grams        INT UNSIGNED NULL,
  is_default          TINYINT(1) NOT NULL DEFAULT 0,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  sort_order          INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  UNIQUE KEY uq_variants_sku (sku),
  KEY idx_variants_product (product_id, is_active),
  KEY idx_variants_lowstock (stock_qty, low_stock_threshold),
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attribute_value_variant (
  variant_id         BIGINT UNSIGNED NOT NULL,
  attribute_value_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (variant_id, attribute_value_id),
  CONSTRAINT fk_avv_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
  CONSTRAINT fk_avv_value FOREIGN KEY (attribute_value_id) REFERENCES attribute_values(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cross-sell / "frequently bought together" (condom buyer sees lube, etc.)
CREATE TABLE product_relations (
  product_id         BIGINT UNSIGNED NOT NULL,
  related_product_id BIGINT UNSIGNED NOT NULL,
  type               VARCHAR(20) NOT NULL DEFAULT 'cross_sell', -- cross_sell, upsell, similar
  sort_order         INT NOT NULL DEFAULT 0,
  PRIMARY KEY (product_id, related_product_id, type),
  KEY idx_prel_related (related_product_id),
  CONSTRAINT fk_prel_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_prel_related FOREIGN KEY (related_product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Secret Box": a bundle of products sold together at a bundle discount
CREATE TABLE bundles (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_en        VARCHAR(150) NOT NULL,
  name_bn        VARCHAR(150) NULL,
  slug           VARCHAR(170) NOT NULL,
  image          VARCHAR(255) NULL,
  description_en TEXT NULL,
  description_bn TEXT NULL,
  discount_type  VARCHAR(10) NOT NULL DEFAULT 'percent', -- percent, fixed, price (fixed bundle price)
  discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  starts_at      TIMESTAMP NULL,
  ends_at        TIMESTAMP NULL,
  sort_order     INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_bundles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bundle_items (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bundle_id   BIGINT UNSIGNED NOT NULL,
  product_id  BIGINT UNSIGNED NOT NULL,
  variant_id  BIGINT UNSIGNED NULL,           -- NULL = customer picks size/colour
  quantity    INT UNSIGNED NOT NULL DEFAULT 1,
  sort_order  INT NOT NULL DEFAULT 0,
  KEY idx_bi_bundle (bundle_id),
  CONSTRAINT fk_bi_bundle FOREIGN KEY (bundle_id) REFERENCES bundles(id) ON DELETE CASCADE,
  CONSTRAINT fk_bi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_bi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. STOCK (inventory ledger + purchases from suppliers)
-- ---------------------------------------------------------------------
CREATE TABLE suppliers (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(150) NOT NULL,
  phone      VARCHAR(20) NULL,
  address    VARCHAR(500) NULL,
  note       TEXT NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchases (                      -- "stock in" document
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference_no VARCHAR(40) NOT NULL,          -- PUR-000123
  supplier_id  BIGINT UNSIGNED NULL,
  purchase_date DATE NOT NULL,
  total_cost   DECIMAL(12,2) NOT NULL DEFAULT 0,
  note         TEXT NULL,
  created_by   BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_purchases_ref (reference_no),
  CONSTRAINT fk_pur_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  CONSTRAINT fk_pur_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_items (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_id BIGINT UNSIGNED NOT NULL,
  variant_id  BIGINT UNSIGNED NOT NULL,
  quantity    INT UNSIGNED NOT NULL,
  unit_cost   DECIMAL(12,2) NOT NULL,
  line_total  DECIMAL(12,2) NOT NULL,
  KEY idx_pi2_purchase (purchase_id),
  CONSTRAINT fk_pi2_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  CONSTRAINT fk_pi2_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- every stock change writes one row here; product_variants.stock_qty is the running total
CREATE TABLE stock_movements (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  variant_id    BIGINT UNSIGNED NOT NULL,
  type          VARCHAR(20) NOT NULL,         -- purchase, sale, return, cancel, adjustment, damage, opening
  quantity      INT NOT NULL,                 -- +in / -out
  balance_after INT NOT NULL,
  unit_cost     DECIMAL(12,2) NULL,
  reference_type VARCHAR(50) NULL,            -- order, purchase, manual
  reference_id  BIGINT UNSIGNED NULL,
  note          VARCHAR(255) NULL,
  admin_id      BIGINT UNSIGNED NULL,
  created_at    TIMESTAMP NULL,
  KEY idx_sm_variant (variant_id, created_at),
  KEY idx_sm_ref (reference_type, reference_id),
  CONSTRAINT fk_sm_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id),
  CONSTRAINT fk_sm_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. PROMOTIONS: coupons, flash sales
-- ---------------------------------------------------------------------
CREATE TABLE coupons (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code               VARCHAR(40) NOT NULL,     -- stored UPPERCASE
  description        VARCHAR(255) NULL,
  type               VARCHAR(20) NOT NULL,     -- percent, fixed, free_shipping
  value              DECIMAL(12,2) NOT NULL DEFAULT 0,
  max_discount       DECIMAL(12,2) NULL,       -- cap for percent coupons
  min_order_amount   DECIMAL(12,2) NULL,
  applies_to         VARCHAR(20) NOT NULL DEFAULT 'all', -- all, categories, products
  usage_limit        INT UNSIGNED NULL,        -- total uses
  usage_per_customer INT UNSIGNED NULL,        -- per phone number
  used_count         INT UNSIGNED NOT NULL DEFAULT 0,
  first_order_only   TINYINT(1) NOT NULL DEFAULT 0,
  combine_with_flash_sale TINYINT(1) NOT NULL DEFAULT 0,
  starts_at          TIMESTAMP NULL,
  ends_at            TIMESTAMP NULL,
  is_active          TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_coupons_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE coupon_targets (                 -- used when applies_to = categories/products
  coupon_id   BIGINT UNSIGNED NOT NULL,
  target_type VARCHAR(20) NOT NULL,           -- category, product
  target_id   BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (coupon_id, target_type, target_id),
  CONSTRAINT fk_ct_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE coupon_usages (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  coupon_id   BIGINT UNSIGNED NOT NULL,
  order_id    BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  phone       VARCHAR(20) NOT NULL,
  discount    DECIMAL(12,2) NOT NULL,
  created_at  TIMESTAMP NULL,
  KEY idx_cu_coupon_phone (coupon_id, phone),
  CONSTRAINT fk_cu_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
  CONSTRAINT fk_cu_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE flash_sales (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title_en    VARCHAR(150) NOT NULL,
  title_bn    VARCHAR(150) NULL,
  slug        VARCHAR(170) NOT NULL,
  banner      VARCHAR(255) NULL,
  starts_at   TIMESTAMP NOT NULL,
  ends_at     TIMESTAMP NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  show_on_home TINYINT(1) NOT NULL DEFAULT 1,  -- countdown strip on home page
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_fs_slug (slug),
  KEY idx_fs_time (is_active, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE flash_sale_items (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  flash_sale_id  BIGINT UNSIGNED NOT NULL,
  product_id     BIGINT UNSIGNED NOT NULL,
  variant_id     BIGINT UNSIGNED NULL,         -- NULL = all variants of the product
  discount_type  VARCHAR(10) NOT NULL DEFAULT 'percent', -- percent, fixed, price
  discount_value DECIMAL(12,2) NOT NULL,
  quantity_limit INT UNSIGNED NULL,            -- only N pieces at flash price
  sold_qty       INT UNSIGNED NOT NULL DEFAULT 0,
  per_order_limit INT UNSIGNED NULL,
  UNIQUE KEY uq_fsi (flash_sale_id, product_id, variant_id),
  KEY idx_fsi_product (product_id),
  CONSTRAINT fk_fsi_sale FOREIGN KEY (flash_sale_id) REFERENCES flash_sales(id) ON DELETE CASCADE,
  CONSTRAINT fk_fsi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_fsi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. DELIVERY ZONES (charges editable in dashboard)
-- ---------------------------------------------------------------------
CREATE TABLE delivery_zones (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_en         VARCHAR(100) NOT NULL,       -- Inside Dhaka, Dhaka Sub-area, Outside Dhaka
  name_bn         VARCHAR(100) NULL,
  charge          DECIMAL(12,2) NOT NULL,      -- 60, 120 ... editable
  extra_per_kg    DECIMAL(12,2) NOT NULL DEFAULT 0, -- optional weight surcharge above 1 kg
  free_above      DECIMAL(12,2) NULL,          -- free delivery when subtotal >= this (NULL = never)
  estimated_days  VARCHAR(30) NULL,            -- "1-2 days"
  districts       JSON NULL,                   -- districts auto-mapped to this zone
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  sort_order      INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. ORDERS, ITEMS, PAYMENTS, STATUS HISTORY
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number      VARCHAR(20) NOT NULL,       -- public number, e.g. TSM2612130001
  customer_id       BIGINT UNSIGNED NULL,       -- guest orders also get a customer row by phone
  -- shipping snapshot (never changes when customer edits profile)
  name              VARCHAR(100) NOT NULL,
  phone             VARCHAR(20)  NOT NULL,
  alt_phone         VARCHAR(20)  NULL,
  email             VARCHAR(150) NULL,
  district          VARCHAR(60)  NULL,
  area              VARCHAR(100) NULL,
  address           VARCHAR(500) NOT NULL,
  delivery_zone_id  BIGINT UNSIGNED NULL,
  customer_note     VARCHAR(500) NULL,
  admin_note        TEXT NULL,
  -- money
  subtotal          DECIMAL(12,2) NOT NULL,     -- sum of line totals (after flash/bundle price)
  discount_total    DECIMAL(12,2) NOT NULL DEFAULT 0, -- coupon + manual discount
  manual_discount   DECIMAL(12,2) NOT NULL DEFAULT 0, -- staff discount at confirmation call
  coupon_id         BIGINT UNSIGNED NULL,
  coupon_code       VARCHAR(40) NULL,
  delivery_charge   DECIMAL(12,2) NOT NULL DEFAULT 0,
  total             DECIMAL(12,2) NOT NULL,     -- subtotal - discount_total + delivery_charge
  cost_total        DECIMAL(12,2) NOT NULL DEFAULT 0, -- sum(item cost x qty) snapshot, for profit
  paid_amount       DECIMAL(12,2) NOT NULL DEFAULT 0,
  due_amount        DECIMAL(12,2) NOT NULL DEFAULT 0, -- COD amount to collect
  -- state
  payment_method    VARCHAR(20) NOT NULL,       -- cod, sslcommerz
  payment_status    VARCHAR(20) NOT NULL DEFAULT 'unpaid', -- unpaid, paid, partial, refunded, failed
  status            VARCHAR(20) NOT NULL DEFAULT 'pending',
      -- pending -> confirmed -> processing (packed) -> shipped (with courier) -> delivered
      -- side exits: on_hold, cancelled, returned, partial_delivered
  is_phone_verified TINYINT(1) NOT NULL DEFAULT 0, -- OTP passed at checkout
  discreet_packaging TINYINT(1) NOT NULL DEFAULT 1,
  source            VARCHAR(20) NOT NULL DEFAULT 'web', -- web, admin (phone order), facebook
  assigned_admin_id BIGINT UNSIGNED NULL,       -- staff handling confirmation call
  ip                VARCHAR(45) NULL,
  user_agent        VARCHAR(255) NULL,
  confirmed_at      TIMESTAMP NULL,
  shipped_at        TIMESTAMP NULL,
  delivered_at      TIMESTAMP NULL,
  cancelled_at      TIMESTAMP NULL,
  cancel_reason     VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  UNIQUE KEY uq_orders_number (order_number),
  KEY idx_orders_status (status, created_at),
  KEY idx_orders_phone (phone),
  KEY idx_orders_customer (customer_id, created_at),
  KEY idx_orders_created (created_at),
  KEY idx_orders_delivered (delivered_at),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_zone FOREIGN KEY (delivery_zone_id) REFERENCES delivery_zones(id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_admin FOREIGN KEY (assigned_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id       BIGINT UNSIGNED NOT NULL,
  product_id     BIGINT UNSIGNED NULL,          -- NULL if product later deleted (snapshot keeps data)
  variant_id     BIGINT UNSIGNED NULL,
  bundle_id      BIGINT UNSIGNED NULL,          -- item came from a Secret Box
  flash_sale_id  BIGINT UNSIGNED NULL,
  product_name   VARCHAR(200) NOT NULL,         -- snapshot
  variant_label  VARCHAR(120) NULL,
  sku            VARCHAR(64) NULL,
  image          VARCHAR(255) NULL,
  unit_price     DECIMAL(12,2) NOT NULL,        -- price charged per unit
  regular_price  DECIMAL(12,2) NOT NULL,        -- price before flash/bundle
  unit_cost      DECIMAL(12,2) NOT NULL DEFAULT 0, -- cost snapshot at order time
  quantity       INT UNSIGNED NOT NULL,
  line_total     DECIMAL(12,2) NOT NULL,
  returned_qty   INT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_oi_order (order_id),
  KEY idx_oi_product (product_id),
  KEY idx_oi_variant (variant_id),
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  CONSTRAINT fk_oi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  CONSTRAINT fk_oi_bundle FOREIGN KEY (bundle_id) REFERENCES bundles(id) ON DELETE SET NULL,
  CONSTRAINT fk_oi_flash FOREIGN KEY (flash_sale_id) REFERENCES flash_sales(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_status_histories (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    BIGINT UNSIGNED NOT NULL,
  from_status VARCHAR(20) NULL,
  to_status   VARCHAR(20) NOT NULL,
  note        VARCHAR(500) NULL,
  is_customer_visible TINYINT(1) NOT NULL DEFAULT 1, -- shown on Track Order page
  changed_by_type VARCHAR(20) NOT NULL DEFAULT 'admin', -- admin, system, courier, customer
  admin_id    BIGINT UNSIGNED NULL,
  created_at  TIMESTAMP NULL,
  KEY idx_osh_order (order_id, created_at),
  CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_osh_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id       BIGINT UNSIGNED NOT NULL,
  method         VARCHAR(20) NOT NULL,          -- sslcommerz, cod, bkash_manual
  transaction_id VARCHAR(100) NOT NULL,         -- our tran_id sent to SSLCommerz
  gateway_val_id VARCHAR(100) NULL,             -- SSLCommerz val_id after validation
  bank_tran_id   VARCHAR(100) NULL,
  card_type      VARCHAR(50) NULL,              -- bKash, Nagad, VISA ...
  amount         DECIMAL(12,2) NOT NULL,
  currency       CHAR(3) NOT NULL DEFAULT 'BDT',
  status         VARCHAR(20) NOT NULL DEFAULT 'initiated', -- initiated, success, failed, cancelled, refunded
  gateway_response JSON NULL,
  paid_at        TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_payments_tran (transaction_id),
  KEY idx_payments_order (order_id),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- checkout started but not finished: staff can call these customers (common in BD)
CREATE TABLE incomplete_orders (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phone       VARCHAR(20) NOT NULL,
  name        VARCHAR(100) NULL,
  address     VARCHAR(500) NULL,
  cart        JSON NOT NULL,                    -- [{variant_id, qty, price}]
  subtotal    DECIMAL(12,2) NOT NULL DEFAULT 0,
  status      VARCHAR(20) NOT NULL DEFAULT 'open', -- open, called, converted, ignored
  converted_order_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_io_phone (phone),
  KEY idx_io_status (status, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. COURIERS AND SHIPMENTS (Steadfast, Pathao, RedX)
-- ---------------------------------------------------------------------
CREATE TABLE couriers (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(20) NOT NULL,             -- steadfast, pathao, redx, manual
  name        VARCHAR(50) NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  is_default  TINYINT(1) NOT NULL DEFAULT 0,
  mode        VARCHAR(10) NOT NULL DEFAULT 'sandbox', -- sandbox, live
  credentials TEXT NULL,                        -- encrypted JSON (api key/secret, client id, store id ...)
  options     JSON NULL,                        -- default weight, delivery type, item type
  webhook_secret VARCHAR(100) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_couriers_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cached courier location lists (Pathao city/zone/area, RedX areas)
CREATE TABLE courier_locations (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  courier_id   BIGINT UNSIGNED NOT NULL,
  type         VARCHAR(10) NOT NULL,            -- city, zone, area
  external_id  VARCHAR(30) NOT NULL,
  parent_external_id VARCHAR(30) NULL,
  name         VARCHAR(150) NOT NULL,
  extra        JSON NULL,
  updated_at   TIMESTAMP NULL,
  UNIQUE KEY uq_cl (courier_id, type, external_id),
  KEY idx_cl_parent (courier_id, type, parent_external_id),
  CONSTRAINT fk_cl_courier FOREIGN KEY (courier_id) REFERENCES couriers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shipments (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id        BIGINT UNSIGNED NOT NULL,
  courier_id      BIGINT UNSIGNED NOT NULL,
  consignment_id  VARCHAR(60) NULL,             -- courier's id
  tracking_code   VARCHAR(60) NULL,
  courier_status  VARCHAR(60) NULL,             -- raw status text from courier
  status          VARCHAR(20) NOT NULL DEFAULT 'created', -- created, picked, in_transit, delivered, partial, returned, cancelled, failed
  cod_amount      DECIMAL(12,2) NOT NULL DEFAULT 0,
  collected_amount DECIMAL(12,2) NULL,          -- what courier actually collected
  courier_charge  DECIMAL(12,2) NULL,           -- fee courier deducts (future profit/loss use)
  weight_grams    INT UNSIGNED NULL,
  recipient_city_id VARCHAR(30) NULL,           -- Pathao/RedX location ids chosen at assign
  recipient_zone_id VARCHAR(30) NULL,
  recipient_area_id VARCHAR(30) NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1, -- 0 when re-assigned to another courier
  request_payload JSON NULL,
  response_payload JSON NULL,
  error_message   VARCHAR(500) NULL,
  assigned_by     BIGINT UNSIGNED NULL,
  last_synced_at  TIMESTAMP NULL,
  delivered_at    TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_ship_order (order_id),
  KEY idx_ship_cons (courier_id, consignment_id),
  KEY idx_ship_tracking (tracking_code),
  KEY idx_ship_sync (is_active, status, last_synced_at),
  CONSTRAINT fk_ship_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_ship_courier FOREIGN KEY (courier_id) REFERENCES couriers(id),
  CONSTRAINT fk_ship_admin FOREIGN KEY (assigned_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shipment_events (                 -- webhook + polling log
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipment_id  BIGINT UNSIGNED NOT NULL,
  status       VARCHAR(60) NOT NULL,
  message      VARCHAR(500) NULL,
  source       VARCHAR(10) NOT NULL DEFAULT 'webhook', -- webhook, poll, manual
  payload      JSON NULL,
  created_at   TIMESTAMP NULL,
  KEY idx_se_shipment (shipment_id, created_at),
  CONSTRAINT fk_se_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. STOREFRONT CONTENT (everything dynamic from dashboard)
-- ---------------------------------------------------------------------
CREATE TABLE banners (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  position      VARCHAR(30) NOT NULL DEFAULT 'hero', -- hero, promo_row, category_top, popup
  title         VARCHAR(150) NULL,              -- admin label + alt text
  image_desktop VARCHAR(255) NOT NULL,
  image_mobile  VARCHAR(255) NULL,
  link_url      VARCHAR(255) NULL,
  sort_order    INT NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  starts_at     TIMESTAMP NULL,
  ends_at       TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_banners_pos (position, is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE menus (
  id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  location  VARCHAR(30) NOT NULL,               -- header, footer_1, footer_2, mobile_bottom
  name      VARCHAR(60) NOT NULL,
  UNIQUE KEY uq_menus_location (location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE menu_items (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  menu_id      BIGINT UNSIGNED NOT NULL,
  parent_id    BIGINT UNSIGNED NULL,
  label_en     VARCHAR(80) NOT NULL,
  label_bn     VARCHAR(80) NULL,
  type         VARCHAR(20) NOT NULL DEFAULT 'url', -- url, category (auto mega-menu), page, product
  target_id    BIGINT UNSIGNED NULL,
  url          VARCHAR(255) NULL,
  icon         VARCHAR(100) NULL,
  sort_order   INT NOT NULL DEFAULT 0,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_mi_menu (menu_id, parent_id, sort_order),
  CONSTRAINT fk_mi_menu FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
  CONSTRAINT fk_mi_parent FOREIGN KEY (parent_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- home page builder: ordered sections, each with its own settings
CREATE TABLE home_sections (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type        VARCHAR(30) NOT NULL,   -- hero_slider, category_tiles, product_grid, flash_sale, bundles, promo_banners, trust_badges, reviews, newsletter, custom_html
  title_en    VARCHAR(150) NULL,
  title_bn    VARCHAR(150) NULL,
  settings    JSON NULL,              -- e.g. {"source":"best_sellers","category_id":3,"limit":8}
  sort_order  INT NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_hs_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pages (                            -- About, Privacy, Terms, Return policy, FAQ
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug         VARCHAR(150) NOT NULL,
  title_en     VARCHAR(200) NOT NULL,
  title_bn     VARCHAR(200) NULL,
  content_en   MEDIUMTEXT NULL,
  content_bn   MEDIUMTEXT NULL,
  meta_title   VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_pages_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE redirects (                        -- SEO: keep old URLs working
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  from_path  VARCHAR(255) NOT NULL,
  to_path    VARCHAR(255) NOT NULL,
  code       SMALLINT NOT NULL DEFAULT 301,
  hits       INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_redirects_from (from_path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. CUSTOMER ENGAGEMENT
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  order_id    BIGINT UNSIGNED NULL,           -- verified purchase
  name        VARCHAR(100) NOT NULL,          -- shown as "R***a" for privacy
  rating      TINYINT UNSIGNED NOT NULL,      -- 1..5
  comment     TEXT NULL,
  images      JSON NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'pending', -- pending, approved, rejected
  admin_reply TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_reviews_product (product_id, status, created_at),
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_reviews_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE wishlists (
  customer_id BIGINT UNSIGNED NOT NULL,
  product_id  BIGINT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NULL,
  PRIMARY KEY (customer_id, product_id),
  CONSTRAINT fk_wl_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  CONSTRAINT fk_wl_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE newsletter_subscribers (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NULL,
  phone      VARCHAR(20) NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_ns_email (email),
  UNIQUE KEY uq_ns_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. FINANCE (phase 2: other costs. v1 profit uses product cost only)
-- ---------------------------------------------------------------------
CREATE TABLE expense_categories (
  id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(80) NOT NULL                   -- Facebook ads, Packaging, Courier fee, Salary, Rent
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expenses (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  expense_category_id BIGINT UNSIGNED NOT NULL,
  amount              DECIMAL(12,2) NOT NULL,
  expense_date        DATE NOT NULL,
  note                VARCHAR(255) NULL,
  admin_id            BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_exp_date (expense_date),
  CONSTRAINT fk_exp_cat FOREIGN KEY (expense_category_id) REFERENCES expense_categories(id),
  CONSTRAINT fk_exp_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- pre-aggregated daily numbers so the dashboard opens instantly (rebuilt nightly + on order change)
CREATE TABLE daily_sales_summaries (
  date              DATE PRIMARY KEY,
  orders_count      INT UNSIGNED NOT NULL DEFAULT 0,
  delivered_count   INT UNSIGNED NOT NULL DEFAULT 0,
  cancelled_count   INT UNSIGNED NOT NULL DEFAULT 0,
  returned_count    INT UNSIGNED NOT NULL DEFAULT 0,
  items_sold        INT UNSIGNED NOT NULL DEFAULT 0,
  gross_sales       DECIMAL(14,2) NOT NULL DEFAULT 0,  -- delivered order subtotals
  discounts         DECIMAL(14,2) NOT NULL DEFAULT 0,
  delivery_income   DECIMAL(14,2) NOT NULL DEFAULT 0,
  net_sales         DECIMAL(14,2) NOT NULL DEFAULT 0,  -- gross - discounts
  product_cost      DECIMAL(14,2) NOT NULL DEFAULT 0,
  gross_profit      DECIMAL(14,2) NOT NULL DEFAULT 0,  -- net_sales - product_cost
  updated_at        TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Laravel framework tables (created by Laravel's default migrations):
--   sessions, cache, cache_locks, jobs, job_batches, failed_jobs,
--   password_reset_tokens (customers + admins brokers)
-- ---------------------------------------------------------------------
