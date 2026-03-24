-- Ürün Bedenlerini Ekleme
-- Bu dosya ürünlere beden seçenekleri eklemek için SQL komutları içerir

USE zero1_eticaret;

-- ÖNEMLİ: Önce mevcut ürünlerin ID'lerini kontrol edin:
-- SELECT id, name, slug FROM products WHERE status = 'active';

-- Yöntem 1: Tüm aktif ürünlere standart bedenler ekle (ÖNERİLEN)
-- Bu yöntem mevcut tüm ürünlere otomatik olarak beden ekler
INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity)
SELECT id, 'beden', 'S-M', 10 
FROM products 
WHERE status = 'active' 
AND id NOT IN (
    SELECT DISTINCT product_id 
    FROM product_attributes 
    WHERE attribute_name = 'beden' AND attribute_value = 'S-M'
);

INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity)
SELECT id, 'beden', 'M-L', 15 
FROM products 
WHERE status = 'active' 
AND id NOT IN (
    SELECT DISTINCT product_id 
    FROM product_attributes 
    WHERE attribute_name = 'beden' AND attribute_value = 'M-L'
);

INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity)
SELECT id, 'beden', 'L-XL', 8 
FROM products 
WHERE status = 'active' 
AND id NOT IN (
    SELECT DISTINCT product_id 
    FROM product_attributes 
    WHERE attribute_name = 'beden' AND attribute_value = 'L-XL'
);

-- Yöntem 2: Belirli ürünlere özel bedenler eklemek için (slug'a göre)
-- Örnek: Erkek Spor Ayakkabı'ya beden ekle
INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity)
SELECT id, 'beden', 'S-M', 10 FROM products WHERE slug = 'erkek-spor-ayakkabi-001' AND status = 'active'
ON DUPLICATE KEY UPDATE stock_quantity = 10;

INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity)
SELECT id, 'beden', 'M-L', 15 FROM products WHERE slug = 'erkek-spor-ayakkabi-001' AND status = 'active'
ON DUPLICATE KEY UPDATE stock_quantity = 15;

INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity)
SELECT id, 'beden', 'L-XL', 8 FROM products WHERE slug = 'erkek-spor-ayakkabi-001' AND status = 'active'
ON DUPLICATE KEY UPDATE stock_quantity = 8;

-- Yöntem 3: Belirli bir ürün ID'sine beden eklemek için
-- Önce ürün ID'sini bulun: SELECT id, name FROM products WHERE slug = 'urun-slug-adi';
-- Sonra aşağıdaki gibi kullanın (ID'yi değiştirin):
-- INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity) VALUES
-- ((SELECT id FROM products WHERE slug = 'erkek-spor-ayakkabi-001' LIMIT 1), 'beden', 'S-M', 10),
-- ((SELECT id FROM products WHERE slug = 'erkek-spor-ayakkabi-001' LIMIT 1), 'beden', 'M-L', 15),
-- ((SELECT id FROM products WHERE slug = 'erkek-spor-ayakkabi-001' LIMIT 1), 'beden', 'L-XL', 8);

