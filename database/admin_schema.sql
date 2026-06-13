-- Admin Panel için Ek Tablolar

USE zero1_eticaret;

-- Site ayarları tablosu
CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type VARCHAR(50) DEFAULT 'text', -- text, number, boolean, json
    setting_group VARCHAR(50) DEFAULT 'general', -- general, seo, social, payment, shipping
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key),
    INDEX idx_group (setting_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sayfa içerikleri tablosu
CREATE TABLE IF NOT EXISTS page_contents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_key VARCHAR(100) NOT NULL UNIQUE, -- about, contact, faq, etc.
    title VARCHAR(255),
    content TEXT,
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_page_key (page_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- İletişim mesajları tablosu
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied', 'archived') DEFAULT 'new',
    replied_at TIMESTAMP NULL,
    replied_by INT NULL,
    reply_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (replied_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stok hareketleri tablosu (stok giriş/çıkış kayıtları)
CREATE TABLE IF NOT EXISTS stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    movement_type ENUM('in', 'out', 'adjustment') NOT NULL, -- in: giriş, out: çıkış, adjustment: düzeltme
    quantity INT NOT NULL,
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    reason VARCHAR(255), -- 'satış', 'iade', 'stok girişi', 'düzeltme', vb.
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_product (product_id),
    INDEX idx_type (movement_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Varsayılan site ayarları
INSERT INTO site_settings (setting_key, setting_value, setting_type, setting_group, description) VALUES
('site_name', 'ZERO1 WEAR', 'text', 'general', 'Site adı'),
('site_description', 'Moda ve kaliteyi bir araya getiren e-ticaret platformu', 'text', 'general', 'Site açıklaması'),
('site_email', 'info@zero1.com', 'text', 'general', 'Site e-posta adresi'),
('site_phone', '+90 546 975 84 55', 'text', 'general', 'Site telefon numarası'),
('site_address', 'İstanbul, Türkiye', 'text', 'general', 'Site adresi'),
('whatsapp_number', '905059773508', 'text', 'social', 'WhatsApp numarası'),
('facebook_url', '', 'text', 'social', 'Facebook sayfası URL'),
('instagram_url', '', 'text', 'social', 'Instagram sayfası URL'),
('twitter_url', '', 'text', 'social', 'Twitter sayfası URL'),
('working_hours', 'Pazartesi - Cuma: 09:00 - 18:00\nCumartesi: 10:00 - 16:00', 'text', 'general', 'Çalışma saatleri'),
('shipping_cost', '0', 'number', 'shipping', 'Kargo ücreti'),
('free_shipping_threshold', '500', 'number', 'shipping', 'Ücretsiz kargo eşiği (TL)'),
('currency', 'TRY', 'text', 'general', 'Para birimi'),
('currency_symbol', '₺', 'text', 'general', 'Para birimi sembolü'),
('items_per_page', '12', 'number', 'general', 'Sayfa başına ürün sayısı'),
('maintenance_mode', '0', 'boolean', 'general', 'Bakım modu (1: açık, 0: kapalı)');

-- Varsayılan sayfa içerikleri
INSERT INTO page_contents (page_key, title, content, meta_title, meta_description) VALUES
('about', 'Hakkımızda', '<h2>Misyonumuz</h2><p>ZERO1 WEAR olarak, müşterilerimize en kaliteli ürünleri en uygun fiyatlarla sunarak, modern ve güvenilir bir alışveriş deneyimi yaşatmayı hedefliyoruz.</p><h2>Vizyonumuz</h2><p>Türkiye''nin önde gelen e-ticaret platformlarından biri olmak ve müşterilerimize sürekli gelişen bir hizmet sunmak.</p>', 'Hakkımızda - ZERO1 WEAR', 'ZERO1 WEAR hakkında bilgiler'),
('contact', 'İletişim', '<p>Bizimle iletişime geçmek için aşağıdaki bilgileri kullanabilirsiniz.</p>', 'İletişim - ZERO1 WEAR', 'ZERO1 WEAR iletişim bilgileri');

-- Slider tablosu
CREATE TABLE IF NOT EXISTS sliders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NULL,
    description TEXT NULL,
    image_path VARCHAR(255) NULL,
    video_path VARCHAR(255) NULL,
    link_url VARCHAR(500) NULL,
    link_text VARCHAR(100) NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- İstatistikler tablosu
CREATE TABLE IF NOT EXISTS statistics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    value INT DEFAULT 0,
    suffix VARCHAR(10) DEFAULT '+',
    icon VARCHAR(50) NULL,
    color VARCHAR(20) DEFAULT 'orange',
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Varsayılan istatistikler
INSERT INTO statistics (title, value, suffix, icon, color, sort_order, status) VALUES
('Toplam Sipariş', 0, '+', 'shopping-cart', 'orange', 1, 'active'),
('Toplam Kullanıcı', 0, '+', 'users', 'blue', 2, 'active'),
('Mutlu Müşteri', 0, '+', 'smile', 'green', 3, 'active'),
('Yıllık Deneyim', 0, '+', 'calendar', 'pink', 4, 'active');

