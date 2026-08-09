-- SQLite version of the schema — ONLY used for local testing.
-- Your live cPanel site uses sql/fursketch.sql (MySQL) instead.

DROP TABLE IF EXISTS admins;
CREATE TABLE admins (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  last_login_at TEXT,
  created_at TEXT NOT NULL
);
INSERT INTO admins (name, email, password_hash, created_at) VALUES
('Fursketch Admin','admin@fursketch.com','$2y$12$pr5c9gbK3h/a/aBEmsx6euFaZn4Fganli8zVhSberMI7tNUGVSSYG','2026-01-01 00:00:00');

DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  setting_key TEXT NOT NULL UNIQUE,
  setting_value TEXT
);
INSERT INTO settings (setting_key, setting_value) VALUES
('site_tagline','Hand-drawn dog illustrations'),
('hero_heading','Dog illustrations, drawn by hand.'),
('hero_text','A small studio of considered line work and quiet colour. Instant digital downloads, plus custom portraits of your own dog.'),
('contact_email','hello@fursketch.com'),
('instagram_url',''),
('about_text','Fursketch began with one scruffy terrier and a sketchbook. Every illustration is drawn by hand, then finished digitally so it prints beautifully at any size.'),
('commission_intro','Send a photo of your dog and I will draw them. Portraits take 5–10 days and arrive as high-resolution files ready to print.'),
('commission_note','You will receive a quote by email within 24 hours. Nothing is charged until you approve it.'),
('licence_text','Personal use licence. Print as many copies as you like for yourself or as gifts. Resale or commercial redistribution of the file is not permitted.');

DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  slug TEXT NOT NULL UNIQUE,
  sort_order INTEGER NOT NULL DEFAULT 0
);
INSERT INTO categories (name, slug, sort_order) VALUES
('Line Portraits','line-portraits',1),
('Watercolour','watercolour',2),
('Breed Studies','breed-studies',3),
('Printable Sets','printable-sets',4);

DROP TABLE IF EXISTS products;
CREATE TABLE products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  category_id INTEGER,
  title TEXT NOT NULL,
  slug TEXT NOT NULL UNIQUE,
  description TEXT,
  price REAL NOT NULL DEFAULT 0,
  sale_price REAL,
  preview_image TEXT,
  thumb_image TEXT,
  file_path TEXT,
  file_name TEXT,
  file_size INTEGER,
  dimensions TEXT,
  formats TEXT,
  is_featured INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  sales_count INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL
);
INSERT INTO products
(category_id,title,slug,description,price,sale_price,preview_image,dimensions,formats,is_featured,is_active,created_at) VALUES
(1,'Sitting Whippet','sitting-whippet','A single continuous line, drawn from a photograph of a whippet waiting by the door. Prints beautifully at A4 and A3.',14.00,NULL,'assets/img/samples/sample-1.svg','4000 x 5000 px, 300 dpi','PNG, JPG, PDF',1,1,'2026-02-04 10:00:00'),
(2,'Golden in the Long Grass','golden-in-the-long-grass','Loose watercolour washes over a soft pencil under-drawing. Warm ochres and a very quiet green.',18.00,15.00,'assets/img/samples/sample-2.svg','4500 x 5600 px, 300 dpi','PNG, JPG',1,1,'2026-02-11 10:00:00'),
(3,'Border Collie Study','border-collie-study','A working study of ears, eyes and that famous stare. Ink and graphite, scanned at high resolution.',16.00,NULL,'assets/img/samples/sample-3.svg','4000 x 4000 px, 300 dpi','PNG, JPG, PDF',1,1,'2026-03-02 10:00:00'),
(1,'Dachshund, Twice','dachshund-twice','Two small line portraits on one sheet — one standing, one very much asleep.',14.00,NULL,'assets/img/samples/sample-4.svg','5000 x 3500 px, 300 dpi','PNG, JPG',0,1,'2026-03-19 10:00:00'),
(4,'Six Small Dogs — Printable Set','six-small-dogs-printable-set','Six coordinated 5x7 illustrations designed to hang together. Supplied as individual files plus a print-ready PDF.',32.00,26.00,'assets/img/samples/sample-5.svg','6 files, 300 dpi','PNG, PDF',1,1,'2026-04-08 10:00:00'),
(2,'Spaniel in Winter Light','spaniel-in-winter-light','Cool greys with one warm accent. Drawn on a very cold morning walk.',18.00,NULL,'assets/img/samples/sample-6.svg','4200 x 5200 px, 300 dpi','PNG, JPG',0,1,'2026-05-16 10:00:00'),
(3,'Greyhound Profile','greyhound-profile','Minimal profile study. Almost nothing on the page, and somehow still entirely a greyhound.',12.00,NULL,'assets/img/samples/sample-7.svg','3800 x 4800 px, 300 dpi','PNG, JPG',0,1,'2026-06-01 10:00:00'),
(1,'Terrier, Unimpressed','terrier-unimpressed','The original Fursketch drawing. A wire-haired terrier who did not want to be drawn.',14.00,NULL,'assets/img/samples/sample-8.svg','4000 x 5000 px, 300 dpi','PNG, JPG, PDF',0,1,'2026-06-22 10:00:00');

DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_number TEXT NOT NULL UNIQUE,
  customer_name TEXT,
  customer_email TEXT NOT NULL,
  total REAL NOT NULL DEFAULT 0,
  currency TEXT NOT NULL DEFAULT 'USD',
  status TEXT NOT NULL DEFAULT 'pending',
  paypal_order_id TEXT,
  paypal_capture_id TEXT,
  commission_id INTEGER,
  access_token TEXT,
  notes TEXT,
  created_at TEXT NOT NULL,
  paid_at TEXT
);

DROP TABLE IF EXISTS order_items;
CREATE TABLE order_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL,
  product_id INTEGER,
  title TEXT NOT NULL,
  price REAL NOT NULL DEFAULT 0,
  qty INTEGER NOT NULL DEFAULT 1
);

DROP TABLE IF EXISTS downloads;
CREATE TABLE downloads (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL,
  order_item_id INTEGER,
  product_id INTEGER,
  commission_id INTEGER,
  token TEXT NOT NULL UNIQUE,
  file_path TEXT NOT NULL,
  file_name TEXT NOT NULL,
  download_count INTEGER NOT NULL DEFAULT 0,
  max_downloads INTEGER NOT NULL DEFAULT 5,
  expires_at TEXT,
  created_at TEXT NOT NULL
);

DROP TABLE IF EXISTS commissions;
CREATE TABLE commissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reference TEXT NOT NULL UNIQUE,
  customer_name TEXT NOT NULL,
  customer_email TEXT NOT NULL,
  pet_name TEXT,
  pet_breed TEXT,
  style TEXT,
  size TEXT,
  background TEXT,
  pets_count INTEGER NOT NULL DEFAULT 1,
  notes TEXT,
  photo_1 TEXT,
  photo_2 TEXT,
  photo_3 TEXT,
  status TEXT NOT NULL DEFAULT 'new',
  quote_amount REAL,
  quote_message TEXT,
  pay_token TEXT,
  final_file TEXT,
  final_file_name TEXT,
  admin_notes TEXT,
  created_at TEXT NOT NULL,
  quoted_at TEXT,
  paid_at TEXT,
  delivered_at TEXT
);

DROP TABLE IF EXISTS messages;
CREATE TABLE messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  subject TEXT,
  body TEXT NOT NULL,
  is_read INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL
);

DROP TABLE IF EXISTS subscribers;
CREATE TABLE subscribers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  created_at TEXT NOT NULL
);
