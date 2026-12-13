-- Starter data for The Secret Moments (import after schema.sql).
-- Categories are seeded by the Laravel CategorySeeder from assets/js/categories.json.
SET NAMES utf8mb4;

INSERT INTO settings (`group`, `key`, value, type, is_encrypted) VALUES
('general','site_name','The Secret Moments','string',0),
('general','site_tagline','Be Confidence, Inspiring Feelings.','string',0),
('general','site_url','https://example.com','string',0),           -- change when the domain is bought
('general','logo','assets/img/logo.svg','image',0),
('general','logo_light','assets/img/logo-light.svg','image',0),
('general','currency_symbol','৳','string',0),
('general','default_language','en','string',0),
('general','age_gate_enabled','1','bool',0),
('general','order_prefix','TSM','string',0),
('contact','phone','01669242140','string',0),
('contact','email','thesecretmoments.ko@gmail.com','string',0),
('contact','whatsapp','01669242140','string',0),
('contact','address','','text',0),
('delivery','free_delivery_above','','int',0),
('checkout','guest_checkout','1','bool',0),
('checkout','otp_required_for_guest','1','bool',0),
('checkout','otp_required_for_cod','1','bool',0),
('checkout','min_order_amount','0','int',0),
('payment','cod_enabled','1','bool',0),
('payment','sslcommerz_enabled','0','bool',0),
('payment','sslcommerz_mode','sandbox','string',0),
('payment','sslcommerz_store_id','','secret',1),
('payment','sslcommerz_store_password','','secret',1),
('sms','provider','','string',0),
('sms','api_key','','secret',1),
('sms','sender_id','','string',0),
('seo','meta_title','The Secret Moments | Lingerie, Wellness & Beauty','string',0),
('seo','meta_description','','text',0),
('social','facebook','','string',0),
('social','instagram','','string',0);

INSERT INTO roles (id, name, label, is_system) VALUES
(1,'super-admin','Super Admin',1),
(2,'manager','Manager',0),
(3,'order-staff','Order Staff',0),
(4,'stock-staff','Stock Staff',0);

INSERT INTO permissions (name, module, label) VALUES
('dashboard.view','dashboard','See dashboard'),
('orders.view','orders','See orders'),
('orders.create','orders','Create phone orders'),
('orders.edit','orders','Edit orders / change status'),
('orders.delete','orders','Delete orders'),
('courier.assign','orders','Send orders to courier'),
('customers.view','customers','See customers'),
('customers.edit','customers','Edit / block customers'),
('products.view','catalog','See products'),
('products.edit','catalog','Add / edit products'),
('products.delete','catalog','Delete products'),
('products.view_cost','catalog','See cost price'),
('categories.edit','catalog','Manage categories, brands, attributes'),
('stock.view','stock','See stock'),
('stock.edit','stock','Stock in / adjust'),
('promotions.edit','marketing','Coupons, flash sales, bundles'),
('content.edit','content','Banners, menus, home sections, pages'),
('reviews.moderate','content','Approve reviews'),
('reports.sales','reports','Sales reports'),
('reports.profit','reports','Profit / loss reports'),
('settings.edit','settings','Site settings, delivery charges'),
('settings.integrations','settings','Payment, courier, SMS keys'),
('staff.manage','settings','Staff and roles'),
('logs.view','settings','Activity log');

-- super-admin gets every permission (the app also bypasses checks for it)
INSERT INTO permission_role (role_id, permission_id) SELECT 1, id FROM permissions;
INSERT INTO permission_role (role_id, permission_id) SELECT 2, id FROM permissions
  WHERE name NOT IN ('settings.integrations','staff.manage','orders.delete','products.delete');
INSERT INTO permission_role (role_id, permission_id) SELECT 3, id FROM permissions
  WHERE name IN ('dashboard.view','orders.view','orders.create','orders.edit','courier.assign','customers.view','products.view','stock.view');
INSERT INTO permission_role (role_id, permission_id) SELECT 4, id FROM permissions
  WHERE name IN ('dashboard.view','products.view','products.edit','products.view_cost','stock.view','stock.edit','categories.edit');

INSERT INTO delivery_zones (name_en, name_bn, charge, estimated_days, sort_order, districts) VALUES
('Inside Dhaka','ঢাকার ভিতরে',60,'1-2 days',1,'["Dhaka"]'),
('Outside Dhaka','ঢাকার বাইরে',120,'2-4 days',2,NULL);

INSERT INTO couriers (code, name, is_active, is_default, mode) VALUES
('steadfast','Steadfast',0,1,'sandbox'),
('pathao','Pathao',0,0,'sandbox'),
('redx','RedX',0,0,'sandbox'),
('manual','Own delivery / other',1,0,'live');

INSERT INTO menus (location, name) VALUES
('header','Main menu'),('footer_1','Footer: Shop'),('footer_2','Footer: Help'),('mobile_bottom','Mobile bottom bar');

INSERT INTO pages (slug, title_en, title_bn, content_en) VALUES
('about-us','About Us','আমাদের সম্পর্কে',''),
('privacy-policy','Privacy Policy','গোপনীয়তা নীতি',''),
('terms-and-conditions','Terms & Conditions','শর্তাবলী',''),
('return-refund-policy','Return & Refund Policy','রিটার্ন ও রিফান্ড নীতি','[Placeholder: policy to be provided by the business]'),
('how-to-order','How to Order','কিভাবে অর্ডার করবেন',''),
('faq','FAQ','সাধারণ জিজ্ঞাসা','');

INSERT INTO expense_categories (name) VALUES ('Facebook / Google ads'),('Packaging'),('Courier fees'),('Salary'),('Rent'),('Other');
