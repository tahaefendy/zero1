-- Kategorileri güncelleme scripti
-- Tüm mevcut kategorileri sil ve yeni kategorileri ekle

USE zero1_eticaret;

-- Önce foreign key constraint'i geçici olarak devre dışı bırak
SET FOREIGN_KEY_CHECKS = 0;

-- Kategorilere bağlı tüm ürünleri ve ilişkili verileri sil
-- (Ürün görselleri, özellikleri, sepet kayıtları, incelemeler CASCADE ile otomatik silinecek)
DELETE FROM products;

-- Tüm kategorileri sil
DELETE FROM categories;

-- AUTO_INCREMENT'i sıfırla
ALTER TABLE categories AUTO_INCREMENT = 1;

-- Foreign key constraint'i tekrar aktif et
SET FOREIGN_KEY_CHECKS = 1;

-- Yeni kategorileri ekle
INSERT INTO categories (name, slug, description, sort_order, status) VALUES
('Ayakkabı', 'ayakkabi', 'Tüm ayakkabı modelleri', 1, 'active'),
('Sweatshirt', 'sweatshirt', 'Sweatshirt modelleri', 2, 'active'),
('T Shirt', 't-shirt', 'T Shirt modelleri', 3, 'active'),
('Eşofman', 'esofman', 'Eşofman modelleri', 4, 'active'),
('Pantolon', 'pantolon', 'Pantolon modelleri', 5, 'active');

