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

