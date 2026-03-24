-- Örnek ürün verileri ekleme scripti
-- Her kategori için örnek ürünler

USE zero1_eticaret;

-- Önce kategorilerin ID'lerini al (kategoriler zaten eklenmiş olmalı)
-- Ayakkabı, Sweatshirt, T Shirt, Eşofman, Pantolon

-- Ayakkabı kategorisi için örnek ürünler
INSERT INTO products (name, slug, description, short_description, sku, category_id, price, compare_price, stock_quantity, status, featured) VALUES
('Erkek Spor Ayakkabı', 'erkek-spor-ayakkabi-001', 'Rahat ve şık erkek spor ayakkabısı. Günlük kullanım için idealdir.', 'Rahat erkek spor ayakkabısı', 'AYK-001', (SELECT id FROM categories WHERE slug = 'ayakkabi' LIMIT 1), 599.00, 799.00, 50, 'active', 1),
('Kadın Günlük Ayakkabı', 'kadin-gunluk-ayakkabi-001', 'Şık ve konforlu kadın günlük ayakkabısı. Her kıyafetle kombinlenebilir.', 'Şık kadın ayakkabısı', 'AYK-002', (SELECT id FROM categories WHERE slug = 'ayakkabi' LIMIT 1), 449.00, NULL, 30, 'active', 0),
('Spor Ayakkabı Premium', 'spor-ayakkabi-premium-001', 'Yüksek kaliteli spor ayakkabı. Koşu ve yürüyüş için ideal.', 'Premium spor ayakkabı', 'AYK-003', (SELECT id FROM categories WHERE slug = 'ayakkabi' LIMIT 1), 899.00, 1199.00, 25, 'active', 1);

-- Sweatshirt kategorisi için örnek ürünler
INSERT INTO products (name, slug, description, short_description, sku, category_id, price, compare_price, stock_quantity, status, featured) VALUES
('Erkek Sweatshirt Basic', 'erkek-sweatshirt-basic-001', 'Klasik erkek sweatshirt. Pamuklu kumaş, rahat kesim.', 'Rahat erkek sweatshirt', 'SWE-001', (SELECT id FROM categories WHERE slug = 'sweatshirt' LIMIT 1), 299.00, 399.00, 40, 'active', 1),
('Kadın Sweatshirt Oversize', 'kadin-sweatshirt-oversize-001', 'Şık oversize kadın sweatshirt. Rahat ve modern tasarım.', 'Oversize kadın sweatshirt', 'SWE-002', (SELECT id FROM categories WHERE slug = 'sweatshirt' LIMIT 1), 349.00, NULL, 35, 'active', 0),
('Sweatshirt Kapüşonlu', 'sweatshirt-kapusonlu-001', 'Kapüşonlu sweatshirt. Soğuk havalarda ideal.', 'Kapüşonlu sweatshirt', 'SWE-003', (SELECT id FROM categories WHERE slug = 'sweatshirt' LIMIT 1), 399.00, 499.00, 45, 'active', 0);

-- T Shirt kategorisi için örnek ürünler
INSERT INTO products (name, slug, description, short_description, sku, category_id, price, compare_price, stock_quantity, status, featured) VALUES
('Erkek T Shirt Basic Beyaz', 'erkek-t-shirt-basic-beyaz', 'Klasik beyaz erkek t-shirt. %100 pamuk, rahat kesim.', 'Beyaz erkek t-shirt', 'TSH-001', (SELECT id FROM categories WHERE slug = 't-shirt' LIMIT 1), 149.00, 199.00, 60, 'active', 1),
('Kadın T Shirt V Yaka', 'kadin-t-shirt-v-yaka', 'Şık V yakalı kadın t-shirt. Günlük kullanım için ideal.', 'V yakalı kadın t-shirt', 'TSH-002', (SELECT id FROM categories WHERE slug = 't-shirt' LIMIT 1), 179.00, NULL, 50, 'active', 0),
('T Shirt Polo', 't-shirt-polo-001', 'Klasik polo t-shirt. İş ve günlük kullanım için uygundur.', 'Polo t-shirt', 'TSH-003', (SELECT id FROM categories WHERE slug = 't-shirt' LIMIT 1), 249.00, 299.00, 40, 'active', 0);

-- Eşofman kategorisi için örnek ürünler
INSERT INTO products (name, slug, description, short_description, sku, category_id, price, compare_price, stock_quantity, status, featured) VALUES
('Erkek Eşofman Takımı', 'erkek-esofman-takimi-001', 'Tam eşofman takımı. Spor ve günlük kullanım için ideal.', 'Erkek eşofman takımı', 'ESF-001', (SELECT id FROM categories WHERE slug = 'esofman' LIMIT 1), 599.00, 799.00, 30, 'active', 1),
('Kadın Eşofman Takımı', 'kadin-esofman-takimi-001', 'Şık kadın eşofman takımı. Rahat ve moda uyumlu.', 'Kadın eşofman takımı', 'ESF-002', (SELECT id FROM categories WHERE slug = 'esofman' LIMIT 1), 649.00, NULL, 25, 'active', 0),
('Eşofman Alt', 'esofman-alt-001', 'Rahat eşofman alt. Spor aktiviteleri için uygundur.', 'Eşofman alt pantolon', 'ESF-003', (SELECT id FROM categories WHERE slug = 'esofman' LIMIT 1), 299.00, 349.00, 40, 'active', 0);

-- Pantolon kategorisi için örnek ürünler
INSERT INTO products (name, slug, description, short_description, sku, category_id, price, compare_price, stock_quantity, status, featured) VALUES
('Erkek Klasik Pantolon', 'erkek-klasik-pantolon-001', 'Klasik kesim erkek pantolon. İş ve resmi ortamlar için uygundur.', 'Klasik erkek pantolon', 'PNT-001', (SELECT id FROM categories WHERE slug = 'pantolon' LIMIT 1), 449.00, 599.00, 35, 'active', 1),
('Kadın Skinny Pantolon', 'kadin-skinny-pantolon-001', 'Dar kesim kadın pantolon. Modern ve şık tasarım.', 'Skinny kadın pantolon', 'PNT-002', (SELECT id FROM categories WHERE slug = 'pantolon' LIMIT 1), 399.00, NULL, 30, 'active', 0),
('Spor Pantolon', 'spor-pantolon-001', 'Rahat spor pantolon. Günlük ve spor aktiviteleri için ideal.', 'Rahat spor pantolon', 'PNT-003', (SELECT id FROM categories WHERE slug = 'pantolon' LIMIT 1), 349.00, 449.00, 45, 'active', 0);

