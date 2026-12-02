-- ============================================================================
-- TokoNusantara Database Schema & Realistic Seeding (MySQL 8.0)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS otp_logs;
DROP TABLE IF EXISTS withdrawals;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS voucher_claims;
DROP TABLE IF EXISTS vouchers;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS stores;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS platform_settings;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT '081234567890',
    address TEXT,
    city VARCHAR(80) DEFAULT 'Jakarta Selatan',
    avatar VARCHAR(255) DEFAULT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'customer',
    is_seller TINYINT(1) NOT NULL DEFAULT 0,
    wallet_balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    otp_code VARCHAR(10) NOT NULL DEFAULT '2609',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Password Resets
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Stores (Toko Penjual)
CREATE TABLE stores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    store_name VARCHAR(150) NOT NULL,
    slug VARCHAR(160) NOT NULL UNIQUE,
    city VARCHAR(80) NOT NULL DEFAULT 'Jakarta Selatan',
    badge ENUM('Regular', 'Power Merchant', 'Official Store') NOT NULL DEFAULT 'Power Merchant',
    description TEXT,
    logo_url VARCHAR(500) DEFAULT NULL,
    balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    rating DECIMAL(3,2) NOT NULL DEFAULT 4.90,
    is_verified TINYINT(1) NOT NULL DEFAULT 1,
    bank_name VARCHAR(60) DEFAULT 'BCA',
    bank_account VARCHAR(50) DEFAULT '7120994821',
    bank_holder VARCHAR(120) DEFAULT 'PT Nusantara Gadget Indonesia',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_store_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(50) NOT NULL DEFAULT 'smartphone'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    store_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(220) NOT NULL,
    slug VARCHAR(240) NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    original_price DECIMAL(15,2) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 25,
    sold_count INT NOT NULL DEFAULT 0,
    views_count INT NOT NULL DEFAULT 120,
    rating_avg DECIMAL(3,2) NOT NULL DEFAULT 4.85,
    is_flash_sale TINYINT(1) NOT NULL DEFAULT 0,
    image_url VARCHAR(500) NOT NULL,
    gallery_json TEXT,
    variants_json TEXT,
    specs_json TEXT,
    description TEXT,
    weight_gram INT NOT NULL DEFAULT 500,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_prod_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Reviews (Ulasan Pembeli)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL DEFAULT 5,
    variant_info VARCHAR(100) DEFAULT 'Varian Standar',
    comment TEXT NOT NULL,
    is_reported TINYINT(1) NOT NULL DEFAULT 0,
    report_reason VARCHAR(255) DEFAULT NULL,
    status ENUM('approved', 'flagged', 'hidden') NOT NULL DEFAULT 'approved',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rev_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Cart Items
CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    variant VARCHAR(100) NOT NULL DEFAULT 'Standar',
    qty INT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Vouchers
CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    discount_type ENUM('fixed', 'percent') NOT NULL DEFAULT 'fixed',
    discount_value DECIMAL(15,2) NOT NULL,
    max_discount DECIMAL(15,2) DEFAULT NULL,
    min_purchase DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    quota INT NOT NULL DEFAULT 10,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    expires_at DATETIME NOT NULL DEFAULT '2027-12-31 23:59:59',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Voucher Claims
CREATE TABLE voucher_claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_id INT NOT NULL,
    user_id INT NOT NULL,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    is_used TINYINT(1) NOT NULL DEFAULT 0,
    claimed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vc_voucher FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    CONSTRAINT fk_vc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel Orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(40) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    recipient_name VARCHAR(120) NOT NULL,
    recipient_phone VARCHAR(30) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(80) NOT NULL,
    courier VARCHAR(60) NOT NULL DEFAULT 'JNE Reguler',
    shipping_cost DECIMAL(15,2) NOT NULL DEFAULT 18000.00,
    subtotal DECIMAL(15,2) NOT NULL,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    service_fee DECIMAL(15,2) NOT NULL DEFAULT 2000.00,
    total_amount DECIMAL(15,2) NOT NULL,
    voucher_code VARCHAR(40) DEFAULT NULL,
    payment_method VARCHAR(60) NOT NULL DEFAULT 'BCA Virtual Account',
    va_number VARCHAR(50) NOT NULL DEFAULT '8801081234567890',
    status ENUM('UNPAID', 'PAID', 'PROCESSING', 'SHIPPED', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'UNPAID',
    tracking_number VARCHAR(80) DEFAULT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabel Order Items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    store_id INT NOT NULL,
    product_name VARCHAR(220) NOT NULL,
    product_image VARCHAR(500) NOT NULL,
    variant VARCHAR(100) DEFAULT 'Standar',
    price DECIMAL(15,2) NOT NULL,
    qty INT NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_oi_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    CONSTRAINT fk_oi_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabel Withdrawals (Pencairan Saldo Penjual)
CREATE TABLE withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    store_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    bank_name VARCHAR(60) NOT NULL,
    bank_account VARCHAR(50) NOT NULL,
    bank_holder VARCHAR(120) NOT NULL,
    status ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'APPROVED',
    notes VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_wd_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Tabel OTP Logs (Rate Limiting berdasarkan IP)
CREATE TABLE otp_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(100) NOT NULL,
    action_type VARCHAR(50) NOT NULL DEFAULT 'withdraw_otp',
    attempts INT NOT NULL DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_ip_action (user_id, ip_address, action_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Tabel Platform Settings
CREATE TABLE platform_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA SEEDING REALISTIS
-- ============================================================================

-- A. Users
-- Password Hashes:
-- Customer (Password123!): $2y$10$XI6o2RdI7Ui9FoAS22JCleUgfTqeHvQvPipCMA.4wiehcmT.fexTC
-- Seller   (Seller123!)  : $2y$10$1Bq7pwhq.UjOppEZPw8wNOPD/bGPFdaD4xE0iBA1bEPkDXZuM0x/u
-- Admin    (AdminSuper2026!): $2y$10$997tJFQmh4nOfRuxiZA1O.RqIUKlL/oi3i.QacVVpsdcOyaiWN5OO
INSERT INTO users (id, name, email, password, phone, address, city, role, is_seller, wallet_balance, otp_code) VALUES
(1, 'Budi Santoso', 'budi.santoso@email.com', '$2y$10$XI6o2RdI7Ui9FoAS22JCleUgfTqeHvQvPipCMA.4wiehcmT.fexTC', '081288997766', 'Jl. Kemang Raya No. 42B, RT 04/RW 02, Bangka, Mampang Prapatan', 'Jakarta Selatan', 'customer', 0, 1250000.00, '4829'),
(2, 'Rendra Wijaya', 'toko.elektronik@email.com', '$2y$10$1Bq7pwhq.UjOppEZPw8wNOPD/bGPFdaD4xE0iBA1bEPkDXZuM0x/u', '081199228833', 'Gedung Harco Mangga Dua Blok B2 No. 18, Sawah Besar', 'Jakarta Selatan', 'seller', 1, 500000.00, '7391'),
(3, 'Administrator Utama', 'admin@tokonusantara.local', '$2y$10$997tJFQmh4nOfRuxiZA1O.RqIUKlL/oi3i.QacVVpsdcOyaiWN5OO', '081100001111', 'Menara Tokonusantara Lt. 28, Jl. Jend. Sudirman Kav. 52-53', 'Jakarta Selatan', 'admin', 0, 0.00, '9012'),
(4, 'Larasati Kusuma', 'fashion.bandung@email.com', '$2y$10$1Bq7pwhq.UjOppEZPw8wNOPD/bGPFdaD4xE0iBA1bEPkDXZuM0x/u', '082114455667', 'Jl. Ir. H. Juanda (Dago) No. 115, Coblong', 'Bandung', 'seller', 1, 350000.00, '5512'),
(5, 'Hendra Gunawan', 'rumah.surabaya@email.com', '$2y$10$1Bq7pwhq.UjOppEZPw8wNOPD/bGPFdaD4xE0iBA1bEPkDXZuM0x/u', '081332211445', 'Jl. Raya Darmo No. 88, Wonokromo', 'Surabaya', 'seller', 1, 420000.00, '6184'),
(6, 'Siti Aisyah Putri', 'siti.aisyah@email.com', '$2y$10$XI6o2RdI7Ui9FoAS22JCleUgfTqeHvQvPipCMA.4wiehcmT.fexTC', '085711223344', 'Perumahan Griya Permata Blok C4 No. 9, Sleman (Catatan: Titip satpam bila tidak di rumah)', 'Yogyakarta', 'customer', 0, 890000.00, '1190'),
(7, 'Andi Pratama Putra', 'andi.pratama@email.com', '$2y$10$XI6o2RdI7Ui9FoAS22JCleUgfTqeHvQvPipCMA.4wiehcmT.fexTC', '081908776655', 'Apartemen Taman Melati Tower A Lt. 19 Unit 1908, Margonda Raya', 'Depok', 'customer', 0, 410000.00, '3348'),
(8, 'Moderator Konten', 'moderator@tokonusantara.local', '$2y$10$997tJFQmh4nOfRuxiZA1O.RqIUKlL/oi3i.QacVVpsdcOyaiWN5OO', '081100002222', 'Menara Tokonusantara Lt. 27, Jl. Jend. Sudirman Kav. 52-53', 'Jakarta Selatan', 'admin', 0, 0.00, '9013');

-- B. Stores
INSERT INTO stores (id, user_id, store_name, slug, city, badge, description, logo_url, balance, rating, is_verified, bank_name, bank_account, bank_holder) VALUES
(1, 2, 'Nusantara Gadget Official', 'nusantara-gadget-official', 'Jakarta Selatan', 'Official Store', 'Distributor resmi smartphone, audio premium, aksesoris komputer, dan perangkat kerja bergaransi resmi Indonesia. Pengiriman instan & packing bubble wrap berlapis.', 'https://images.unsplash.com/photo-1531297484001-80022131f5a1?auto=format&fit=crop&w=200&q=80', 18450000.00, 4.92, 1, 'BCA', '7120994821', 'PT Nusantara Gadget Indonesia'),
(2, 4, 'Karya Mode Bandung', 'karya-mode-bandung', 'Bandung', 'Power Merchant', 'Brand fashion lokal asli Bandung. Koleksi kemeja linen, jaket urban, sepatu sneakers, dan tas kasual berkualitas ekspor dengan jahitan presisi.', 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=200&q=80', 7620000.00, 4.86, 1, 'Mandiri', '1310022984712', 'CV Karya Mode Priangan'),
(3, 5, 'Griya Nusantara Living', 'griya-nusantara-living', 'Surabaya', 'Official Store', 'Pusat perlengkapan rumah tangga pintar, mesin kopi rumahan, air purifier, dan peralatan dapur estetik bergaransi.', 'https://images.unsplash.com/photo-1556911220-bff31c812dba?auto=format&fit=crop&w=200&q=80', 11280000.00, 4.89, 1, 'BNI', '0449827165', 'PT Griya Living Sejahtera');

-- C. Categories
INSERT INTO categories (id, name, slug, icon) VALUES
(1, 'Gadget & Audio', 'gadget-audio', 'headphones'),
(2, 'Komputer & Aksesoris', 'komputer-aksesoris', 'laptop'),
(3, 'Fashion & Sneakers', 'fashion-sneakers', 'shirt'),
(4, 'Rumah Tangga Pintar', 'rumah-tangga', 'home');

-- D. 14 Produk Realistis
INSERT INTO products (id, store_id, category_id, name, slug, price, original_price, stock, sold_count, views_count, rating_avg, is_flash_sale, image_url, gallery_json, variants_json, specs_json, description, weight_gram) VALUES
(1, 1, 1, 'Sony WH-1000XM5 Wireless Noise Cancelling Headphones Garansi Resmi', 'sony-wh-1000xm5-wireless-anc', 4299000.00, 5499000.00, 18, 342, 2890, 4.95, 1,
 'https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?auto=format&fit=crop&w=700&q=80","https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=700&q=80"]',
 '["Midnight Black","Platinum Silver"]',
 '{"Kondisi":"Baru","Garansi":"Resmi Sony Indonesia 12 Bulan","Driver":"30mm Carbon Fiber","Baterai":"Hingga 30 Jam (ANC Aktif)","Konektivitas":"Bluetooth 5.2 Multipoint, USB-C"}',
 'Headphone flagship peredam bising terbaik dengan Dual Processor QN1 + V1 dan 8 mikrofon presisi. Sangat nyaman digunakan seharian untuk kerja fokus, meeting online, maupun perjalanan pesawat.', 650),

(2, 1, 2, 'Keychron K2 Pro QMK/VIA Wireless Mechanical Keyboard RGB Hot-Swappable', 'keychron-k2-pro-qmk-via-wireless', 1499000.00, 1799000.00, 32, 518, 3410, 4.91, 1,
 'https://images.unsplash.com/photo-1595225476474-87563907a212?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1595225476474-87563907a212?auto=format&fit=crop&w=700&q=80","https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=700&q=80"]',
 '["Red Switch (Linear)","Brown Switch (Tactile)","Blue Switch (Clicky)"]',
 '{"Layout":"75% Compact (84 Keys)","Keycaps":"OSA Profile Double-Shot PBT","Koneksi":"Bluetooth 5.1 & Wired Type-C","Kompatibilitas":"macOS, Windows, Linux","Baterai":"4000 mAh"}',
 'Mechanical keyboard favorit programmer dan kreator dengan dukungan penuh kustomisasi QMK/VIA, peredam suara silikon bawaan, serta keycaps PBT anti-kilap.', 1100),

(3, 1, 1, 'Smartwatch Garmin Forerunner 165 AMOLED GPS Running Watch', 'garmin-forerunner-165-amoled-gps', 3899000.00, 4299000.00, 14, 196, 1650, 4.93, 0,
 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=700&q=80","https://images.unsplash.com/photo-1579586337278-3befd40fd17a?auto=format&fit=crop&w=700&q=80"]',
 '["Black Slate","Mist Grey / Whitestone"]',
 '{"Layar":"1.2 inci AMOLED Touchscreen","Ketahanan Air":"5 ATM","Daya Tahan Baterai":"Hingga 11 Hari (Mode Smartwatch)","Sensor":"GPS Multi-GNSS, Elevate Heart Rate, Pulse Ox","Garansi":"TAM 2 Tahun"}',
 'Jam tangan lari ringan dengan layar AMOLED tajam, metrik pemulihan latihan harian, PacePro, dan pelacakan tidur komprehensif.', 350),

(4, 1, 2, 'Logitech MX Master 3S Wireless Performance Mouse Quiet Click 8K DPI', 'logitech-mx-master-3s-wireless', 1549000.00, 1799000.00, 45, 875, 4920, 4.96, 1,
 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?auto=format&fit=crop&w=700&q=80"]',
 '["Graphite","Pale Grey"]',
 '{"Sensor":"Darkfield High Precision 8000 DPI","Klik":"Quiet Clicks (90% lebih senyap)","Scroll Wheel":"MagSpeed Electromagnetic","Receiver":"Logi Bolt USB + Bluetooth LE","Pengisian Daya":"USB-C Quick Charge"}',
 'Mouse produktivitas ergonomis ikonik dengan MagSpeed scroll super cepat 1.000 baris per detik dan sensor 8.000 DPI yang bekerja mulus bahkan di atas permukaan kaca.', 420),

(5, 1, 2, 'Monitor LG UltraGear 27GS75Q 27 Inch QHD IPS 180Hz 1ms Gaming & Desain', 'monitor-lg-ultragear-27-qhd-180hz', 3449000.00, 3999000.00, 9, 143, 1890, 4.89, 0,
 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=700&q=80"]',
 '["27 Inch QHD IPS"]',
 '{"Resolusi":"2560 x 1440 (QHD)","Refresh Rate":"180Hz (O/C 200Hz)","Color Gamut":"sRGB 99% HDR10","Port":"2x HDMI, 1x DisplayPort 1.4, Audio Out","Ergonomi":"Tilt, Height, Pivot Adjustable"}',
 'Monitor serbaguna dengan panel IPS tajam QHD 2K dan akurasi warna sRGB 99% yang cocok untuk desainer grafis sekaligus gamer kompetitif.', 6200),

(6, 1, 1, 'Anker PowerBank Zolo 20000mAh 30W Fast Charging Built-in Cable USB-C', 'anker-powerbank-zolo-20000mah-30w', 389000.00, 549000.00, 80, 1420, 6100, 4.90, 1,
 'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?auto=format&fit=crop&w=700&q=80"]',
 '["Hitam","Putih","Biru Muda"]',
 '{"Kapasitas":"20.000 mAh / 74Wh (Aman Masuk Kabin Pesawat)","Output Maks":"30W Power Delivery Bi-directional","Kabel Terintegrasi":"Braided USB-C 15cm","Garansi":"Anker Indonesia 18 Bulan"}',
 'Powerbank ringkas dengan kabel USB-C kepang bawaan tahan 10.000 tekukan. Mengisi iPhone maupun Android flagship hingga 55% hanya dalam 30 menit.', 460),

(7, 2, 3, 'Kemeja Pria Linen Premium Lengan Panjang Relaxed Fit Khas Bandung', 'kemeja-pria-linen-premium-bandung', 185000.00, 249000.00, 65, 930, 3800, 4.85, 0,
 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=700&q=80"]',
 '["Olive - M","Olive - L","Olive - XL","Broken White - L","Navy - XL"]',
 '{"Material":"100% Pure Cotton Linen Breathable","Potongan":"Relaxed Regular Fit","Kancing":"Natural Wood-Tone Buttons","Perawatan":"Cuci lembut suhu ruang"}',
 'Kemeja kasual semi-formal berbahan katun linen adem yang menyerap keringat dengan sempurna untuk iklim tropis Indonesia.', 300),

(8, 2, 3, 'Sneakers Kasual Urban Vulcanized Canvas Low Cut Unisex Original', 'sneakers-urban-vulcanized-low-cut', 329000.00, 420000.00, 40, 612, 2750, 4.87, 1,
 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=700&q=80"]',
 '["Ukuran 40","Ukuran 41","Ukuran 42","Ukuran 43","Ukuran 44"]',
 '{"Upper":"Canvas 12oz Heavy Duty","Insole":"Ultralite Eva Foam Empuk","Outsole":"100% Gum Rubber Anti-Slip","Buatan":"Lokal Bandung - Indonesia"}',
 'Sepatu kanvas vulkanisir buatan pengrajin lokal Bandung dengan bantalan insole tebal anti-pegal untuk kuliah dan kerja harian.', 950),

(9, 2, 3, 'Tas Ransel Laptop 15.6 Inch Waterproof Commuter Backpack Cordura', 'tas-ransel-laptop-waterproof-cordura', 279000.00, 369000.00, 52, 488, 2110, 4.88, 0,
 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=700&q=80"]',
 '["Charcoal Black","Army Green","Midnight Navy"]',
 '{"Bahan Utama":"Cordura Ballistic Waterproof","Kapasitas":"22 Liter","Slot Laptop":"Hingga 15.6 Inci Berlapis Busa Tebal","Resleting":"YKK Aquaguard"}',
 'Ransel komuter tahan hujan dengan kompartemen terorganisir untuk laptop, charger, tumbler, dan kartu akses MRT/KRL.', 750),

(10, 2, 3, 'Jaket Windbreaker Coach Parasut Taslan Waterproof Outdoor', 'jaket-windbreaker-coach-taslan', 235000.00, 299000.00, 35, 319, 1590, 4.83, 0,
 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=700&q=80"]',
 '["Hitam - L","Hitam - XL","Cream - L","Olive - XL"]',
 '{"Material Luar":"Taslan JN Water Repellent","Furing Dalam":"Cotton Fleece Lembut","Saku":"2 Saku Samping Resleting + 1 Saku Dalam"}',
 'Jaket pelindung angin dan gerimis berdesain minimalis yang nyaman dipakai berkendara motor maupun aktivitas luar ruang.', 550),

(11, 3, 4, 'Mesin Kopi Espresso Rumahan 20 Bar Milk Frother Stainless Steel', 'mesin-kopi-espresso-20-bar-stainless', 1650000.00, 2150000.00, 16, 264, 2430, 4.91, 1,
 'https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?auto=format&fit=crop&w=700&q=80"]',
 '["Brushed Silver","Matte Black"]',
 '{"Tekanan Pompa":"20 Bar Italian ULKA Pump","Daya Listrik":"1050 Watt","Kapasitas Tangki":"1.5 Liter Lepas-Pasang","Fitur":"Steam Wand Cappuccino, Cup Warmer"}',
 'Hadirkan kualitas kopi kafe di rumah setiap pagi. Ekstraksi crema tebal 20 bar lengkap dengan steam wand untuk microfoam latte art.', 4100),

(12, 3, 4, 'Smart Air Purifier HEPA-13 Pembersih Udara Ruangan 45m2 Sensor PM2.5', 'smart-air-purifier-hepa13-pm25', 1199000.00, 1499000.00, 24, 389, 1980, 4.90, 0,
 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1585771724684-38269d6639fd?auto=format&fit=crop&w=700&q=80"]',
 '["Pure White"]',
 '{"Filter":"3-Stage True HEPA 13 + Activated Carbon","CADR":"320 m3/jam (Hingga 45m2)","Kebisingan":"24 dB Mode Tidur","Konsumsi Daya":"32 Watt Hemat Energi"}',
 'Menyaring 99,97% debu halus PM2.5, asap polusi, bulu hewan, dan bau tidak sedap secara otomatis dengan indikator kualitas udara real-time.', 3800),

(13, 3, 4, 'Tumbler Vacuum Flask Stainless 316 Tahan Dingin 24 Jam 900ml', 'tumbler-vacuum-flask-stainless-900ml', 129000.00, 179000.00, 110, 1650, 5210, 4.92, 0,
 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=700&q=80"]',
 '["Sage Green","Sand Beige","Midnight Black","Rose Quartz"]',
 '{"Material Dalam":"SUS 316 Medical Grade Stainless","Kapasitas":"900 ml","Isolasi":"Double Wall Vacuum (Dingin 24 Jam / Panas 12 Jam)","Tutup":"Anti-Bocor + Sedotan Silikon BPA Free"}',
 'Botol minum insulasi vakum premium yang menjaga es batu tetap utuh seharian tanpa embun di bagian luar botol.', 480),

(14, 3, 4, 'Lampu Meja Kerja LED Architect Desk Lamp Eye-Care 3 Warna Sentuh', 'lampu-meja-kerja-led-architect-eyecare', 195000.00, 259000.00, 48, 520, 2040, 4.86, 0,
 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=700&q=80',
 '["https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=700&q=80"]',
 '["Hitam Matte","Putih Minimalis"]',
 '{"Temperatur Cahaya":"3000K Warm / 4500K Natural / 6000K Cool White","Daya":"12W High CRI >90","Pemasangan":"Clamp Penjepit Meja Kokoh","Kontrol":"Touch Dimmer 5 Level"}',
 'Lampu arsitek berlengan fleksibel untuk meja kerja atau studio belajar dengan pencahayaan bebas kedip (flicker-free) yang ramah mata.', 1200);

-- E. Ulasan Produk Realistis (Minimal 2-3 per produk)
INSERT INTO reviews (product_id, user_id, rating, variant_info, comment, is_reported, report_reason, status, created_at) VALUES
(1, 1, 5, 'Midnight Black', 'Suara jernih banget dan ANC-nya bener-bener kedap pas dipakai kerja di kafe. Segel resmi Sony Indonesia, pengiriman super cepat!', 0, NULL, 'approved', '2026-11-18 14:22:00'),
(1, 6, 5, 'Platinum Silver', 'Warnanya elegan, bantalan telinganya empuk dipakai meeting 3 jam nonstop nggak bikin panas.', 0, NULL, 'approved', '2026-11-21 09:15:00'),
(1, 7, 4, 'Midnight Black', 'Barang original dan terdeteksi di aplikasi Sony Headphones Connect. Kurir agak telat sehari tapi packing aman tebal.', 0, NULL, 'approved', '2026-11-25 19:40:00'),

(2, 6, 5, 'Brown Switch (Tactile)', 'Typing feel mantap banget langsung dari box tanpa perlu mod macam-macam. Connect ke MacBook dan Windows gampang tinggal geser toggle.', 0, NULL, 'approved', '2026-11-15 11:05:00'),
(2, 1, 5, 'Red Switch (Linear)', 'Suaranya thocky halus, nggak berisik di kantor. Keycaps PBT-nya tebal dan solid.', 0, NULL, 'approved', '2026-11-26 16:12:00'),

(3, 7, 5, 'Black Slate', 'GPS lock cepat banget kurang dari 10 detik pas lari pagi di GBK. Layar AMOLED tetap terang di bawah matahari.', 0, NULL, 'approved', '2026-11-19 07:45:00'),
(3, 1, 5, 'Mist Grey / Whitestone', 'Ringan banget di pergelangan tangan, garansi resmi TAM masih segel rapi.', 0, NULL, 'approved', '2026-11-27 20:30:00'),

(4, 1, 5, 'Graphite', 'Upgrade dari seri 2S, kliknya beneran senyap tapi tetap terasa taktil. Scroll wheel elektromagnetiknya juara buat baca kode panjang.', 0, NULL, 'approved', '2026-11-12 13:50:00'),
(4, 6, 5, 'Pale Grey', 'Nyaman banget buat desain seharian di Figma, pergelangan tangan nggak gampang pegal lagi.', 0, NULL, 'approved', '2026-11-23 10:18:00'),

(5, 7, 5, '27 Inch QHD IPS', 'Tidak ada dead pixel sama sekali! Warna tajam dan 180Hz-nya mulus luar biasa. Packing kayu aman sampai Depok.', 0, NULL, 'approved', '2026-11-20 18:05:00'),
(5, 6, 4, '27 Inch QHD IPS', 'Kualitas layar sangat memuaskan untuk harga segini, stand juga bisa diputar vertikal untuk coding.', 0, NULL, 'approved', '2026-11-28 15:10:00'),

(6, 1, 5, 'Hitam', 'Praktis banget ada kabel USB-C bawaannya jadi nggak pernah lupa bawa kabel lagi. Fast charging jalan 30W.', 0, NULL, 'approved', '2026-11-14 08:25:00'),
(6, 7, 5, 'Biru Muda', 'Ukuran compact untuk 20.000mAh, kemarin dibawa terbang domestik lolos pemeriksaan bandara aman.', 0, NULL, 'approved', '2026-11-29 12:00:00'),

(7, 1, 5, 'Olive - L', 'Bahannya adem beneran katun linen, jahitannya rapi sekelas brand mall tapi harga jauh lebih bersahabat.', 0, NULL, 'approved', '2026-11-16 17:40:00'),
(7, 7, 5, 'Broken White - L', 'Ukuran L pas di badan tinggi 173cm BB 68kg. Bakal repeat order warna Navy!', 0, NULL, 'approved', '2026-11-24 21:15:00'),

(8, 6, 5, 'Ukuran 41', 'Insolenya tebal dan empuk banget! Bangga sama produk sepatu lokal Bandung kualitasnya sekeren ini.', 0, NULL, 'approved', '2026-11-17 14:10:00'),
(8, 1, 4, 'Ukuran 42', 'Model klasik gampang dipaduin sama celana jeans atau chino. Pengiriman dari Bandung cuma sehari sampai.', 0, NULL, 'approved', '2026-11-26 09:55:00'),

(9, 7, 5, 'Charcoal Black', 'Muat laptop 15.6 inch plus charger dan botol minum. Kemarin kehujanan di jalan isi dalam tas tetap kering total.', 0, NULL, 'approved', '2026-11-22 19:00:00'),
(9, 6, 5, 'Army Green', 'Banyak kantong kecil di dalamnya jadi kabel-kabel rapi nggak berantakan.', 0, NULL, 'approved', '2026-11-29 16:45:00'),

(10, 1, 5, 'Hitam - XL', 'Furing dalamnya lembut dan hangat pas naik motor malam hari, angin nggak tembus.', 0, NULL, 'approved', '2026-11-19 22:10:00'),
(10, 7, 4, 'Olive - XL', 'Bahan taslan tebal dan jatuhnya bagus pas dipakai. Resleting lancar.', 1, 'Diduga mencantumkan promosi kompetitor pada diskusi sebelumnya', 'flagged', '2026-11-30 10:20:00'),

(11, 6, 5, 'Brushed Silver', 'Crema espressonya keluar tebal! Sudah dicoba bikin iced caffe latte tiap pagi, hemat uang jajan kopi bulanan.', 0, NULL, 'approved', '2026-11-18 08:30:00'),
(11, 1, 5, 'Matte Black', 'Desain mewah di meja dapur, tekanan uap frother susunya juga kencang setelah pemanasan 30 detik.', 0, NULL, 'approved', '2026-11-27 11:20:00'),

(12, 1, 5, 'Pure White', 'Sejak pakai air purifier ini di kamar tidur, bangun pagi bersin-bersin alergi debu jauh berkurang. Mode malamnya hening.', 0, NULL, 'approved', '2026-11-21 21:50:00'),
(12, 6, 5, 'Pure White', 'Sensor udaranya responsif banget, begitu ada bau masakan langsung berubah kuning dan kipas kencang otomatis.', 0, NULL, 'approved', '2026-11-28 13:15:00'),

(13, 6, 5, 'Sage Green', 'Isi es batu dari jam 7 pagi sampai besok paginya masih ada sisa esnya! Warna sage green-nya cantik banget.', 0, NULL, 'approved', '2026-11-15 15:35:00'),
(13, 7, 5, 'Midnight Black', 'Tutupnya rapat anti tumpah walau ditaruh miring di dalam tas kerja.', 0, NULL, 'approved', '2026-11-29 09:05:00'),

(14, 1, 5, 'Hitam Matte', 'Penjepit mejanya kokoh dari besi, engsel lampunya stabil nggak turun-turun sendiri. Cahaya warm white-nya nyaman buat baca.', 0, NULL, 'approved', '2026-11-20 20:15:00'),
(14, 6, 5, 'Putih Minimalis', 'Meja kerja jadi kelihatan jauh lebih rapi dan terang merata.', 0, NULL, 'approved', '2026-11-30 14:40:00');

-- F. Vouchers Promo
-- Catatan: SERBU100K sengaja kuota = 1 untuk pengujian Race Condition (VULN #11)
INSERT INTO vouchers (id, code, title, discount_type, discount_value, max_discount, min_purchase, quota, is_active, expires_at) VALUES
(1, 'NUSANTARA50', 'Diskon Spesial Pengguna Setia Rp 50.000', 'fixed', 50000.00, 50000.00, 250000.00, 25, 1, '2027-12-31 23:59:59'),
(2, 'SERBU100K', 'Voucher Flash Kuota Terbatas Rp 100.000 (Sisa 1 Kuota!)', 'fixed', 100000.00, 100000.00, 150000.00, 1, 1, '2027-12-31 23:59:59'),
(3, 'GAJIAN10', 'Potongan Gajian 10% s/d Rp 150.000', 'percent', 10.00, 150000.00, 500000.00, 50, 1, '2027-12-31 23:59:59'),
(4, 'HEMATONGKIR', 'Potongan Belanja & Ongkir Rp 20.000', 'fixed', 20000.00, 20000.00, 100000.00, 100, 1, '2027-12-31 23:59:59');

-- G. Riwayat Transaksi Realistis (Termasuk data pelanggan lain untuk uji IDOR VULN #1)
INSERT INTO orders (id, order_code, user_id, recipient_name, recipient_phone, shipping_address, shipping_city, courier, shipping_cost, subtotal, discount_amount, service_fee, total_amount, voucher_code, payment_method, va_number, status, tracking_number, notes, paid_at, created_at) VALUES
(1, 'INV-2026-1001', 6, 'Siti Aisyah Putri', '085711223344', 'Perumahan Griya Permata Blok C4 No. 9, Sleman (Kode Akses Gerbang Komplek: #7749)', 'Yogyakarta', 'JNE Reguler', 24000.00, 4299000.00, 50000.00, 2000.00, 4275000.00, 'NUSANTARA50', 'BCA Virtual Account', '8801085711223344', 'COMPLETED', 'JNE88291044921ID', 'Tolong bungkus bubble wrap tebal ya kak', '2026-11-20 10:14:22', '2026-11-20 10:05:10'),
(2, 'INV-2026-1002', 7, 'Andi Pratama Putra', '081908776655', 'Apartemen Taman Melati Tower A Lt. 19 Unit 1908, Margonda Raya (Titip Resepsionis Lobby Utama)', 'Depok', 'SiCepat BEST', 18000.00, 1650000.00, 0.00, 2000.00, 1670000.00, NULL, 'Mandiri Virtual Account', '8902081908776655', 'SHIPPED', '004928174655', 'Kirim secepatnya untuk kado pernikahan', '2026-11-28 14:30:05', '2026-11-28 14:22:19'),
(3, 'INV-2026-1003', 1, 'Budi Santoso', '081288997766', 'Jl. Kemang Raya No. 42B, RT 04/RW 02, Bangka, Mampang Prapatan', 'Jakarta Selatan', 'J&T Express', 12000.00, 1549000.00, 50000.00, 2000.00, 1513000.00, 'NUSANTARA50', 'BCA Virtual Account', '8801081288997766', 'PAID', NULL, 'Warna Graphite segel resmi', '2026-11-30 19:12:44', '2026-11-30 19:08:11'),
(4, 'INV-2026-1004', 1, 'Budi Santoso', '081288997766', 'Jl. Kemang Raya No. 42B, RT 04/RW 02, Bangka, Mampang Prapatan', 'Jakarta Selatan', 'JNE Reguler', 15000.00, 370000.00, 0.00, 2000.00, 387000.00, NULL, 'QRIS NusaPay', 'NPQR-20261201-1004', 'UNPAID', NULL, 'Ukuran L semua', NULL, '2026-12-01 09:40:00');

INSERT INTO order_items (order_id, product_id, store_id, product_name, product_image, variant, price, qty, subtotal) VALUES
(1, 1, 1, 'Sony WH-1000XM5 Wireless Noise Cancelling Headphones Garansi Resmi', 'https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?auto=format&fit=crop&w=700&q=80', 'Platinum Silver', 4299000.00, 1, 4299000.00),
(2, 11, 3, 'Mesin Kopi Espresso Rumahan 20 Bar Milk Frother Stainless Steel', 'https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?auto=format&fit=crop&w=700&q=80', 'Brushed Silver', 1650000.00, 1, 1650000.00),
(3, 4, 1, 'Logitech MX Master 3S Wireless Performance Mouse Quiet Click 8K DPI', 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?auto=format&fit=crop&w=700&q=80', 'Graphite', 1549000.00, 1, 1549000.00),
(4, 7, 2, 'Kemeja Pria Linen Premium Lengan Panjang Relaxed Fit Khas Bandung', 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=700&q=80', 'Olive - L', 185000.00, 2, 370000.00);

-- H. Item Keranjang Awal untuk Budi Santoso
INSERT INTO cart_items (user_id, product_id, variant, qty) VALUES
(1, 2, 'Brown Switch (Tactile)', 1),
(1, 6, 'Hitam', 1),
(1, 8, 'Ukuran 42', 1);

-- I. Riwayat Pencairan Dana Toko (Withdrawals)
INSERT INTO withdrawals (store_id, amount, bank_name, bank_account, bank_holder, status, notes, created_at) VALUES
(1, 5000000.00, 'BCA', '7120994821', 'PT Nusantara Gadget Indonesia', 'APPROVED', 'Pencairan saldo mingguan otomatis', '2026-11-15 16:00:00'),
(1, 3250000.00, 'BCA', '7120994821', 'PT Nusantara Gadget Indonesia', 'APPROVED', 'Settlement transaksi Flash Sale', '2026-11-25 11:30:00'),
(2, 1800000.00, 'Mandiri', '1310022984712', 'CV Karya Mode Priangan', 'APPROVED', 'Penarikan dana reguler', '2026-11-26 14:20:00');

-- J. Konfigurasi Sistem Platform
INSERT INTO platform_settings (setting_key, setting_value) VALUES
('platform_name', 'TokoNusantara'),
('service_fee', '2000'),
('seller_commission_percent', '2.5'),
('pg_provider', 'NusaPay Payment Gateway v2.4'),
('pg_environment', 'Production-Sim (Mock Mode)'),
('pg_webhook_url', 'http://web/api/payment/webhook.php'),
('pg_merchant_id', 'NP-MERCHANT-ID-882910'),
('pg_webhook_secret', 'nusapay_hmac_prod_9f8e7d6c5b4a'),
('pg_status', 'CONNECTED');
