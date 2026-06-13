-- Yeni e-ticaret veri mimarisine uygun sokak modası giyim ürünleri, müşteriler, yorumlar ve geçmiş siparişler
USE zero1_eticaret;

-- Önce foreign key constraint'i geçici olarak devre dışı bırak
SET FOREIGN_KEY_CHECKS = 0;

-- Tüm ilişkili verileri sil
DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM reviews;
DELETE FROM product_attributes;
DELETE FROM product_images;
DELETE FROM products;
DELETE FROM categories;
DELETE FROM users WHERE role = 'customer';

-- AUTO_INCREMENT değerlerini sıfırla
ALTER TABLE categories AUTO_INCREMENT = 1;
ALTER TABLE products AUTO_INCREMENT = 1;
ALTER TABLE product_images AUTO_INCREMENT = 1;
ALTER TABLE product_attributes AUTO_INCREMENT = 1;
ALTER TABLE reviews AUTO_INCREMENT = 1;
ALTER TABLE orders AUTO_INCREMENT = 1;
ALTER TABLE order_items AUTO_INCREMENT = 1;
ALTER TABLE users AUTO_INCREMENT = 2; -- Admin id 1'de kalabilir

-- Foreign key constraint'i tekrar aktif et
SET FOREIGN_KEY_CHECKS = 1;

-- Yeni genç sokak giyim kategorilerini ekle (ID: 1 - 5)
INSERT INTO categories (id, name, slug, description, sort_order, status) VALUES
(1, 'Ayakkabı', 'ayakkabi', 'Sokak stiline uygun en tarz sneaker ve ayakkabılar.', 1, 'active'),
(2, 'Sweatshirt', 'sweatshirt', 'Oversize ve premium kesim kapüşonlu sweatshirtler.', 2, 'active'),
(3, 'Pantolon', 'pantolon', 'Baggy, cargo ve klasik kesim pantolon seçenekleri.', 3, 'active'),
(4, 'Eşofman', 'esofman', 'Rahat ve tarz jogger eşofman modelleri.', 4, 'active'),
(5, 'Şort', 'sort', 'Yaz aylarında konforu elden bırakmayan şort modelleri.', 5, 'active');

-- 1. Örnek Müşteri Kullanıcılarını Ekle (ID: 2 - 46)
INSERT INTO users (id, email, password, first_name, last_name, role, status) VALUES
(2, 'ahmet.yilmaz@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmet', 'Yılmaz', 'customer', 'active'),
(3, 'buse.kaya@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Buse', 'Kaya', 'customer', 'active'),
(4, 'caner.demir@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Caner', 'Demir', 'customer', 'active'),
(5, 'elif.cetin@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Elif', 'Çetin', 'customer', 'active'),
(6, 'merve.sen@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Merve', 'Şen', 'customer', 'active'),
(7, 'deniz.arslan@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Deniz', 'Arslan', 'customer', 'active'),
(8, 'volkan.sahin@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Volkan', 'Şahin', 'customer', 'active'),
(9, 'seda.kurt@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Seda', 'Kurt', 'customer', 'active'),
(10, 'kaan.yildiz@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kaan', 'Yıldız', 'customer', 'active'),
(11, 'baris.ozturk@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Barış', 'Öztürk', 'customer', 'active'),
(12, 'gizem.tas@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gizem', 'Taş', 'customer', 'active'),
(13, 'oktay.yildirim@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Oktay', 'Yıldırım', 'customer', 'active'),
(14, 'kemal.kaya@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kemal', 'Kaya', 'customer', 'active'),
(15, 'burak.unal@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Burak', 'Ünal', 'customer', 'active'),
(16, 'serkan.aydin@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Serkan', 'Aydın', 'customer', 'active'),
(17, 'tufan.eser@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tufan', 'Eser', 'customer', 'active'),
(18, 'melis.yalcin@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Melis', 'Yalçın', 'customer', 'active'),
(19, 'murat.aslan@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Murat', 'Aslan', 'customer', 'active'),
(20, 'selim.aksoy@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Selim', 'Aksoy', 'customer', 'active'),
(21, 'nihal.yildiz@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nihal', 'Yıldız', 'customer', 'active'),
(22, 'hakan.tekin@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Hakan', 'Tekin', 'customer', 'active'),
(23, 'cem.gunes@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Cem', 'Güneş', 'customer', 'active'),
(24, 'ali.koc@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ali', 'Koç', 'customer', 'active'),
(25, 'omer.duran@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ömer', 'Duran', 'customer', 'active'),
(26, 'ece.yilmaz@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ece', 'Yılmaz', 'customer', 'active'),
(27, 'yavuz.ozdemir@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Yavuz', 'Özdemir', 'customer', 'active'),
(28, 'oguz.karaca@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Oğuz', 'Karaca', 'customer', 'active'),
(29, 'deniz.saygili@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Deniz', 'Saygılı', 'customer', 'active'),
(30, 'bulent.avci@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bülent', 'Avcı', 'customer', 'active'),
(31, 'sibel.kaya@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sibel', 'Kaya', 'customer', 'active'),
(32, 'yasemin.ak@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Yasemin', 'Ak', 'customer', 'active'),
(33, 'zeynep.bal@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Zeynep', 'Bal', 'customer', 'active'),
(34, 'tarik.yaman@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tarık', 'Yaman', 'customer', 'active'),
(35, 'gokhan.ege@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gökhan', 'Ege', 'customer', 'active'),
(36, 'asli.kilic@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Aslı', 'Kılıç', 'customer', 'active'),
(37, 'firat.tan@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Fırat', 'Tan', 'customer', 'active'),
(38, 'bahar.kaya@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bahar', 'Kaya', 'customer', 'active'),
(39, 'metin.dincer@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Metin', 'Dinçer', 'customer', 'active'),
(40, 'kadir.aydin@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kadir', 'Aydın', 'customer', 'active'),
(41, 'ertan.tek@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ertan', 'Tek', 'customer', 'active'),
(42, 'zelal.can@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Zelal', 'Can', 'customer', 'active'),
(43, 'samet.kara@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Samet', 'Kara', 'customer', 'active'),
(44, 'ceren.kurt@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ceren', 'Kurt', 'customer', 'active'),
(45, 'fatma.sen@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Fatma', 'Şen', 'customer', 'active'),
(46, 'onur.demir@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Onur', 'Demir', 'customer', 'active');

-- 2. Ürünleri Ekle (ID: 1 - 25)
INSERT INTO products (id, name, slug, description, short_description, sku, category_id, price, compare_price, stock_quantity, status, featured) VALUES
-- AYAKKABI (Kategori 1)
(1, 'Retro Platform Sneaker', 'retro-platform-sneaker', '90lar tarzını modern dokunuşla birleştiren kalın platform tabanlı, aşınmaya dayanıklı ve nefes alabilen günlük sneaker.', 'Kalın platform tabanlı retro sneaker', 'AYK-RT-001', 1, 1800.00, 2400.00, 27, 'active', 1),
(2, 'Urban Street Koşu Ayakkabısı', 'urban-street-kosu-ayakkabisi', 'Hafif örgü kumaş dış yüzeyi ve ultra yumuşak köpük tabanıyla gün boyu maksimum konfor sunan sokak stili koşu ayakkabısı.', 'Ultra hafif sokak stili koşu ayakkabısı', 'AYK-UR-002', 1, 2200.00, NULL, 22, 'active', 1),
(3, 'Klasik Boğazlı Kanvas Ayakkabı', 'klasik-bogazli-kanvas-ayakkabi', 'Dayanıklı pamuklu kanvas kumaş, boğazlı retro kesim ve metal bağcık delikleriyle zamansız bir klasik sokak ayakkabısı.', 'Yüksek bilekli klasik kanvas ayakkabı', 'AYK-KN-003', 1, 1200.00, 1500.00, 57, 'active', 0),
(4, 'Chunky Outdoor Antrenman Ayakkabısı', 'chunky-outdoor-antrenman-ayakkabisi', 'Kaymaz tırtıklı dişli dış taban, dayanıklı deri paneller ve kalın tasarımıyla hem spor hem günlük kullanıma uygun ayakkabı.', 'Dişli tabanlı kalın antrenman ayakkabısı', 'AYK-CH-004', 1, 2600.00, NULL, 34, 'active', 0),
(5, 'Slip-On Günlük Kanvas', 'slip-on-gunluk-kanvas', 'Bağcıksız pratik tasarım, elastik yan bantlar ve rahat iç astarı ile yaz aylarının vazgeçilmezi hafif kanvas ayakkabı.', 'Bağcıksız pratik günlük kanvas ayakkabı', 'AYK-SL-005', 1, 950.00, 1100.00, 39, 'active', 1),

-- SWEATSHIRT (Kategori 2)
(6, 'Oversize Vintage Grafik Hoodie', 'oversize-vintage-grafik-hoodie', 'Retro grafik baskılı, aşırı rahat kesim, içi yumuşacık şardonlu ve kalın pamuk kumaştan üretilmiş kapüşonlu sweatshirt.', 'Retro grafik baskılı oversize kapüşonlu', 'SWE-VT-006', 2, 850.00, 1100.00, 27, 'active', 1),
(7, 'Basic Crewneck Sweatshirt', 'basic-crewneck-sweatshirt', 'Düz minimalist tasarım, pamuklu yumuşak doku ve ribanalı manşetleriyle her kombine uyum sağlayan bisiklet yaka sweatshirt.', 'Bisiklet yaka pamuklu basic sweatshirt', 'SWE-CR-007', 2, 590.00, NULL, 45, 'active', 1),
(8, 'Acid Wash Fermuarlı Hoodie', 'acid-wash-fermuarli-hoodie', 'Özel asit yıkama tekniği ile eskitilmiş vintage görünümlü, önü tam fermuarlı ve geniş kapüşonlu sokak tarzı sweatshirt.', 'Eskitilmiş asit yıkama fermuarlı hoodie', 'SWE-AW-008', 2, 990.00, 1250.00, 37, 'active', 0),
(9, 'Retro Colorblock Sweatshirt', 'retro-colorblock-sweatshirt', 'Nostaljik renk bloklu retro tasarım, rahat kesim ve gün boyu konfor sunan yumuşak örme pamuklu sweatshirt kumaşı.', 'Renk bloklu nostaljik spor sweatshirt', 'SWE-CB-009', 2, 780.00, NULL, 22, 'active', 0),
(10, 'Ağır Gramaj Premium Hoodie', 'agir-gramaj-premium-hoodie', '450 gsm ekstra kalın şardonlu kumaş, çift kat dikişli geniş kapüşon ve dökümlü premium duruşlu düz kapüşonlu.', 'Ekstra kalın dökümlü premium hoodie', 'SWE-PR-010', 2, 1150.00, 1400.00, 57, 'active', 1),

-- PANTOLON (Kategori 3)
(11, 'Baggy Fit Kargo Pantolon', 'baggy-fit-kargo-pantolon', 'Geniş salaş kesim, bol yan cepler ve paçaları ayarlanabilir stoperli büzgü detaylı poplin kargo pantolon.', 'Bol kesim cepli büzgülü kargo pantolon', 'PNT-KG-011', 3, 890.00, 1150.00, 87, 'active', 0),
(12, 'Classic Wide-Leg Denim Jean', 'classic-wide-leg-denim-jean', '90lar modasını yansıtan geniş paçalı, taşlanmış mavi denim renkli ve yüksek bel kesimli sağlam kot pantolon.', 'Geniş paça klasik taşlanmış kot pantolon', 'PNT-DM-012', 3, 1090.00, NULL, 40, 'active', 0),
(13, 'Utility Carpenter Denim Pantolon', 'utility-carpenter-denim-pantolon', 'Yandan çekiç askılıklı ve alet cepli, kalın dikişli ve dayanıklı kanvas denimden üretilmiş marangoz tipi pantolon.', 'Çekiç askılı kargo marangoz kot pantolon', 'PNT-CP-013', 3, 950.00, 1200.00, 32, 'active', 1),
(14, 'Relaxed Fit Chino Pantolon', 'relaxed-fit-chino-pantolon', 'Hafif esnek gabardin kumaştan üretilen, hem şık hem rahat kesimiyle her mevsime uygun düz renk kanvas pantolon.', 'Rahat kesim esnek gabardin chino pantolon', 'PNT-CH-014', 3, 820.00, NULL, 27, 'active', 0),
(15, 'Rip & Repair Yırtık Jean', 'rip-repair-yirtik-jean', 'Ön yüzeyinde diz ve uyluk kısımlarında yamalı yırtık detayları bulunan, eskitilmiş sokak tarzı denim pantolon.', 'Yamalı ve yırtık detaylı eskitilmiş kot', 'PNT-RP-015', 3, 1350.00, 1600.00, 42, 'active', 1),

-- ESOFMAN (Kategori 4)
(16, 'Oversize Jogger Eşofman Altı', 'oversize-jogger-esofman-alti', 'Aşırı bol kesim, paçası lastikli, geniş bel kordonlu ve içi yumuşak polar dolgulu rahat eşofman altı.', 'Oversize şardonlu rahat jogger eşofman', 'ESF-JG-016', 4, 590.00, 750.00, 30, 'active', 0),
(17, 'Klasik Şardonlu Eşofman Altı', 'klasik-sardonlu-esofman-alti', 'Günlük kullanım ve ev giyimi için tasarlanmış, standart düz kesim ve tüylenme yapmayan yumuşak pamuklu eşofman altı.', 'Standart kesim düz rahat eşofman altı', 'ESF-CL-017', 4, 550.00, NULL, 20, 'active', 0),
(18, 'Kargo Cepli Tasarım Jogger', 'kargo-cepli-tasarim-jogger', 'Yanda kargo cepleri bulunan, dizayn dikişli ve esnek bilek ribanalı teknik sokak stili eşofman altı.', 'Kargo cepli tasarım jogger eşofman', 'ESF-KG-018', 4, 720.00, 890.00, 35, 'active', 1),
(19, 'Geniş Paça Lounge Eşofman', 'genis-paca-lounge-esofman', 'Paçaları lastiksiz düz ve geniş inen, belden bağcıklı ve dökümlü fitilli kumaştan üretilmiş lounge eşofman altı.', 'Geniş paçalı rahat kesim lounge eşofman', 'ESF-LG-019', 4, 620.00, NULL, 15, 'active', 0),
(20, 'Tech Fleece Atletik Jogger', 'tech-fleece-atletik-jogger', 'Hafif termal yapılı pürüzsüz çift taraflı kumaş, fermuarlı kargo cebi ve vücudu saran modern kesim spor eşofman.', 'Fermuarlı cepli tech fleece spor eşofman', 'ESF-TF-020', 4, 1250.00, 1500.00, 25, 'active', 1),

-- SORT (Kategori 5)
(21, 'File Basketbol Şortu', 'file-basketbol-sortu', 'Nefes alan çift kat file kumaş, geniş sporcu kesimi ve retro şerit detaylarıyla basketbol tarzı rahat şort.', 'Çift kat nefes alabilen file basketbol şortu', 'SRT-BS-021', 5, 450.00, 590.00, 50, 'active', 0),
(22, 'Püsküllü Denim Şort', 'puskullu-denim-sort', 'Paçaları yıpratılmış püskül detaylı, yüksek bel kesimli ve taşlanmış açık mavi denim kumaştan jean şort.', 'Yıpratılmış püsküllü denim kot şort', 'SRT-DM-022', 5, 620.00, NULL, 30, 'active', 0),
(23, 'Rahat Kesim Sweat Şort', 'rahat-kesim-sweat-sort', 'Yumuşak pamuklu eşofman kumaşından üretilmiş, beli lastikli ve cepli günlük rahat sweat şort.', 'Pamuklu yumuşak günlük sweat şort', 'SRT-SW-023', 5, 380.00, 490.00, 40, 'active', 0),
(24, 'Utility Kargo Şort', 'utility-kargo-sort', 'Aşınmaya dayanıklı ripstop kumaştan üretilen, fonksiyonel çoklu cepleriyle outdoor ve sokak giyimine uygun şort.', 'Dayanıklı çok cepli ripstop kargo şort', 'SRT-KG-024', 5, 540.00, NULL, 25, 'active', 0),
(25, 'Aktif Koşu & Antrenman Şortu', 'aktif-kosu-antrenman-sortu', 'İç astarlı, fermuarlı arka cepli ve terletmeyen hafif kuru tutan kumaş yapısıyla atletik antrenman şortu.', 'İç astarlı terletmeyen spor koşu şortu', 'SRT-AK-025', 5, 420.00, 520.00, 45, 'active', 1);

-- 3. Ürün Görsellerini Ekle (Unsplash Direct Linkler)
INSERT INTO product_images (product_id, image_path, alt_text, sort_order, is_primary) VALUES
-- Ayakkabı
(1, 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?auto=format&fit=crop&q=80&w=600', 'Retro Platform Sneaker', 1, 1),
(2, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&q=80&w=600', 'Urban Street Koşu Ayakkabısı', 1, 1),
(3, 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&q=80&w=600', 'Klasik Boğazlı Kanvas Ayakkabı', 1, 1),
(4, 'https://images.unsplash.com/photo-1539185441755-769473a23570?auto=format&fit=crop&q=80&w=600', 'Chunky Outdoor Antrenman Ayakkabısı', 1, 1),
(5, 'https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?auto=format&fit=crop&q=80&w=600', 'Slip-On Günlük Kanvas', 1, 1),
-- Sweatshirt
(6, 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&q=80&w=600', 'Oversize Vintage Grafik Hoodie', 1, 1),
(7, 'https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?auto=format&fit=crop&q=80&w=600', 'Basic Crewneck Sweatshirt', 1, 1),
(8, 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?auto=format&fit=crop&q=80&w=600', 'Acid Wash Fermuarlı Hoodie', 1, 1),
(9, 'https://images.unsplash.com/photo-1609873814058-a8928924184a?auto=format&fit=crop&q=80&w=600', 'Retro Colorblock Sweatshirt', 1, 1),
(10, 'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&q=80&w=600', 'Ağır Gramaj Premium Hoodie', 1, 1),
-- Pantolon
(11, 'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&q=80&w=600', 'Baggy Fit Kargo Pantolon', 1, 1),
(12, 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&q=80&w=600', 'Classic Wide-Leg Denim Jean', 1, 1),
(13, 'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?auto=format&fit=crop&q=80&w=600', 'Utility Carpenter Denim Pantolon', 1, 1),
(14, 'https://images.unsplash.com/photo-1479064555552-3ef4979f8908?auto=format&fit=crop&q=80&w=600', 'Relaxed Fit Chino Pantolon', 1, 1),
(15, 'https://images.unsplash.com/photo-1582552938357-32b906df43cd?auto=format&fit=crop&q=80&w=600', 'Rip & Repair Yırtık Jean', 1, 1),
-- Eşofman
(16, 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&q=80&w=600', 'Oversize Jogger Eşofman Altı', 1, 1),
(17, 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&q=80&w=600', 'Klasik Şardonlu Eşofman Altı', 1, 1),
(18, 'https://images.unsplash.com/photo-1551854838-212c50b4c184?auto=format&fit=crop&q=80&w=600', 'Kargo Cepli Tasarım Jogger', 1, 1),
(19, 'https://images.unsplash.com/photo-1515664069236-68a14c65485d?auto=format&fit=crop&q=80&w=600', 'Geniş Paça Lounge Eşofman', 1, 1),
(20, 'https://images.unsplash.com/photo-1506152983158-b4a74a01c721?auto=format&fit=crop&q=80&w=600', 'Tech Fleece Atletik Jogger', 1, 1),
-- Şort
(21, 'https://images.unsplash.com/photo-1591195853828-11db59a44f6b?auto=format&fit=crop&q=80&w=600', 'File Basketbol Şortu', 1, 1),
(22, 'https://images.unsplash.com/photo-1539185441755-769473a23570?auto=format&fit=crop&q=80&w=600', 'Püsküllü Denim Şort', 1, 1),
(23, 'https://images.unsplash.com/photo-1519242220831-09410926fbff?auto=format&fit=crop&q=80&w=600', 'Rahat Kesim Sweat Şort', 1, 1),
(24, 'https://images.unsplash.com/photo-1604176354204-9268737828e4?auto=format&fit=crop&q=80&w=600', 'Utility Kargo Şort', 1, 1),
(25, 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&q=80&w=600', 'Aktif Koşu & Antrenman Şortu', 1, 1);

-- 4. Ürün Özelliklerini ve Varyasyonlarını Ekle (Fiyat Modifikatörleri ve Stok Kuralları ile)
INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity, price_modifier, sku_suffix) VALUES
-- Retro Platform Sneaker (ID 1)
(1, 'beden', '39', 0, 0.00, '39'),
(1, 'beden', '40', 2, 0.00, '40'),
(1, 'beden', '41', 15, -600.00, '41'), -- %25 İndirimli
(1, 'beden', '42', 10, 0.00, '42'),

-- Urban Street Koşu Ayakkabısı (ID 2)
(2, 'beden', '40', 2, 0.00, '40'),
(2, 'beden', '41', 12, 0.00, '41'),
(2, 'beden', '42', 8, 0.00, '42'),
(2, 'beden', '43', 0, 0.00, '43'),

-- Klasik Boğazlı Kanvas Ayakkabı (ID 3)
(3, 'beden', '40', 25, 0.00, '40'),
(3, 'beden', '41', 30, -300.00, '41'), -- %20 İndirimli
(3, 'beden', '42', 2, 0.00, '42'),
(3, 'beden', '43', 0, 0.00, '43'),

-- Chunky Outdoor Antrenman Ayakkabısı (ID 4)
(4, 'beden', '41', 2, 0.00, '41'),
(4, 'beden', '42', 18, 0.00, '42'),
(4, 'beden', '43', 14, 0.00, '43'),
(4, 'beden', '44', 0, 0.00, '44'),

-- Slip-On Günlük Kanvas (ID 5)
(5, 'beden', '40', 0, 0.00, '40'),
(5, 'beden', '41', 2, 0.00, '41'),
(5, 'beden', '42', 15, -150.00, '42'), -- İndirimli
(5, 'beden', '43', 22, 0.00, '43'),

-- Oversize Vintage Grafik Hoodie (ID 6)
(6, 'beden', 'S', 10, 0.00, 'S'),
(6, 'beden', 'M', 15, -250.00, 'M'), -- %20 İndirimli
(6, 'beden', 'L', 2, 0.00, 'L'),
(6, 'beden', 'XL', 0, 0.00, 'XL'),

-- Basic Crewneck Sweatshirt (ID 7)
(7, 'beden', 'S', 25, 0.00, 'S'),
(7, 'beden', 'M', 2, 0.00, 'M'),
(7, 'beden', 'L', 18, 0.00, 'L'),
(7, 'beden', 'XL', 0, 0.00, 'XL'),

-- Acid Wash Fermuarlı Hoodie (ID 8)
(8, 'beden', 'S', 35, 0.00, 'S'),
(8, 'beden', 'M', 2, 0.00, 'M'),
(8, 'beden', 'L', 0, 0.00, 'L'),

-- Retro Colorblock Sweatshirt (ID 9)
(9, 'beden', 'S', 14, 0.00, 'S'),
(9, 'beden', 'M', 8, 0.00, 'M'),
(9, 'beden', 'L', 0, 0.00, 'L'),

-- Ağır Gramaj Premium Hoodie (ID 10)
(10, 'beden', 'S', 40, 0.00, 'S'),
(10, 'beden', 'M', 2, 0.00, 'M'),
(10, 'beden', 'L', 0, 0.00, 'L'),
(10, 'beden', 'XL', 15, -250.00, 'XL'),

-- Baggy Fit Kargo Pantolon (ID 11)
(11, 'beden', 'M', 50, 0.00, 'M'),
(11, 'beden', 'L', 2, 0.00, 'L'),
(11, 'beden', 'XL', 35, -260.00, 'XL'),
(11, 'beden', 'XXL', 0, 0.00, 'XXL'),

-- Classic Wide-Leg Denim Jean (ID 12)
(12, 'beden', '28/32', 18, 0.00, '2832'),
(12, 'beden', '30/32', 2, 0.00, '3032'),
(12, 'beden', '32/32', 20, 0.00, '3232'),
(12, 'beden', '34/32', 0, 0.00, '3432'),

-- Utility Carpenter Denim Pantolon (ID 13)
(13, 'beden', '30/32', 30, 0.00, '3032'),
(13, 'beden', '32/32', 2, 0.00, '3232'),
(13, 'beden', '34/32', 0, 0.00, '3432'),

-- Relaxed Fit Chino Pantolon (ID 14)
(14, 'beden', '30/32', 15, 0.00, '3032'),
(14, 'beden', '32/32', 10, 0.00, '3232'),
(14, 'beden', '34/32', 2, 0.00, '3432'),
(14, 'beden', '36/32', 0, 0.00, '3632'),

-- Rip & Repair Yırtık Jean (ID 15)
(15, 'beden', '30/32', 25, 0.00, '3032'),
(15, 'beden', '32/32', 2, 0.00, '3232'),
(15, 'beden', '34/32', 15, -250.00, '3432'),
(15, 'beden', '36/32', 0, 0.00, '3632'),

-- Oversize Jogger Eşofman Altı (ID 16)
(16, 'beden', 'S', 10, 0.00, 'S'),
(16, 'beden', 'M', 15, -160.00, 'M'),
(16, 'beden', 'L', 2, 0.00, 'L'),
(16, 'beden', 'XL', 0, 0.00, 'XL'),

-- shadow-cl-jogger (ID 17)
(17, 'beden', 'S', 25, 0.00, 'S'),
(17, 'beden', 'M', 2, 0.00, 'M'),
(17, 'beden', 'L', 18, 0.00, 'L'),

-- Kargo Cepli Tasarım Jogger (ID 18)
(18, 'beden', 'S', 35, 0.00, 'S'),
(18, 'beden', 'M', 2, 0.00, 'M'),
(18, 'beden', 'L', 0, 0.00, 'L'),

-- Geniş Paça Lounge Eşofman (ID 19)
(19, 'beden', 'S', 14, 0.00, 'S'),
(19, 'beden', 'M', 8, 0.00, 'M'),
(19, 'beden', 'L', 0, 0.00, 'L'),

-- Tech Fleece Atletik Jogger (ID 20)
(20, 'beden', 'S', 40, 0.00, 'S'),
(20, 'beden', 'M', 2, 0.00, 'M'),
(20, 'beden', 'L', 0, 0.00, 'L'),
(20, 'beden', 'XL', 15, -250.00, 'XL'),

-- File Basketbol Şortu (ID 21)
(21, 'beden', 'M', 50, 0.00, 'M'),
(21, 'beden', 'L', 2, 0.00, 'L'),
(21, 'beden', 'XL', 35, -140.00, 'XL'),
(21, 'beden', 'XXL', 0, 0.00, 'XXL'),

-- Püsküllü Denim Şort (ID 22)
(22, 'beden', '36', 18, 0.00, '36'),
(22, 'beden', '38', 2, 0.00, '38'),
(22, 'beden', '40', 20, 0.00, '40'),
(22, 'beden', '42', 0, 0.00, '42'),

-- Rahat Kesim Sweat Şort (ID 23)
(23, 'beden', 'S', 30, 0.00, 'S'),
(23, 'beden', 'M', 2, 0.00, 'M'),
(23, 'beden', 'L', 0, 0.00, 'L'),

-- Utility Kargo Şort (ID 24)
(24, 'beden', 'M', 15, 0.00, 'M'),
(24, 'beden', 'L', 10, 0.00, 'L'),
(24, 'beden', 'XL', 2, 0.00, 'XL'),
(24, 'beden', 'XXL', 0, 0.00, 'XXL'),

-- Aktif Koşu & Antrenman Şortu (ID 25)
(25, 'beden', 'S', 25, 0.00, 'S'),
(25, 'beden', 'M', 2, 0.00, 'M'),
(25, 'beden', 'L', 15, -100.00, 'L'),
(25, 'beden', 'XL', 0, 0.00, 'XL');

-- 5. Ürünlerin Müşteri Yorumlarını Ekle (Her ürün için en az 3 yorum)
INSERT INTO reviews (product_id, user_id, rating, title, comment, status, is_anonymous) VALUES
-- Retro Platform Sneaker (ID 1)
(1, 2, 5, 'Çok Rahat', 'Platform tabanı çok yumuşak ve rahat. Boyu da hafif uzun gösteriyor bayıldım.', 'approved', 0),
(1, 3, 4, 'Tarz Ayakkabı', 'Tasarımı çok modern, genç tarzı için harika. Sadece beyaz kısımları çabuk kirleniyor.', 'approved', 0),
(1, 4, 2, 'Kalıbı Dar', 'Yarım numara büyük alınmalı, parmaklarımı çok sıktı. Mecburen iade edip büyük bedenini alacağım.', 'approved', 0),

-- Urban Street Koşu Ayakkabısı (ID 2)
(2, 5, 5, 'Günlük Koşuya Çok Uygun', 'Çok hafif ve tabanı yay gibi yaylanıyor. Koşu yaparken ayağı hiç yormuyor.', 'approved', 0),
(2, 6, 4, 'Fiyat/Performans', 'Fiyatına göre çok kaliteli ve hafif bir ayakkabı. Rengi de çok canlı.', 'approved', 0),
(2, 7, 2, 'Tabanı Sert', 'Sokak yürüyüşleri için uygun ama uzun mesafeli koşularda tabanı bana sert geldi.', 'approved', 0),

-- Klasik Boğazlı Kanvas Ayakkabı (ID 3)
(3, 8, 5, 'Zamansız Klasik', 'Her pantolonun altına harika uyum sağlıyor. Çok şık ve dayanıklı bir kanvas.', 'approved', 0),
(3, 9, 4, 'Çok Şık', 'Sarı rengini aldım, jean pantolonlarla harika kombinleniyor. Oldukça tarz duruyor.', 'approved', 0),
(3, 10, 2, 'Topuk Kısmı Vurdu', 'İlk birkaç giymemde topuk kısmımı aşırı derecede vurdu ve yara yaptı, kalın çorapla giymek lazım.', 'approved', 0),

-- Chunky Outdoor Antrenman Ayakkabısı (ID 4)
(4, 11, 5, 'Tam Bir Kışlık/Outdoor', 'Kalın dişli tabanı karlı havalarda bile kaymıyor. Çok sağlam bir yapısı var.', 'approved', 0),
(4, 12, 4, 'Kaliteli Tasarım', 'Kaba duran ayakkabıları sevenler için mükemmel bir tercih. Malzemesi kaliteli deri.', 'approved', 0),
(4, 13, 2, 'Aşırı Ağır', 'Ayakkabı tasarımı güzel ama yürürken ayağımda ağırlık yapıyor, bir süre sonra yoruyor.', 'approved', 0),

-- Slip-On Günlük Kanvas (ID 5)
(5, 14, 5, 'Yazın En Rahatı', 'Bağcıksız olması çok pratik. Sahilde ve günlük gezilerde sürekli bunu giyiyorum.', 'approved', 0),
(5, 15, 4, 'Hafif ve Rahat', 'İnce yapısı sayesinde ayağı hiç terletmiyor. Çorapsız da giyilebiliyor.', 'approved', 0),
(5, 16, 2, 'Çabuk Yırtıldı', 'Bir ay giydikten sonra ön birleşme yerindeki bez kısımdan açılma yaptı, pek dayanıklı değil.', 'approved', 0),

-- Oversize Vintage Grafik Hoodie (ID 6)
(6, 17, 5, 'Harika Vintage Baskı', 'Baskısı yıkamada hiç bozulmadı, kumaş kalitesi çok kalın ve kaliteli.', 'approved', 0),
(6, 18, 4, 'Bol Kesim severler için', 'Tam istediğim salaşlıkta. Kendi bedeninizi alabilirsiniz, zaten oversize duruyor.', 'approved', 0),
(6, 19, 2, 'Kumaşı Sert', 'İçi şardonlu ama dış kumaşı bana biraz sert geldi. Daha yumuşak olabilirdi.', 'approved', 0),

-- Basic Crewneck Sweatshirt (ID 7)
(7, 20, 5, 'Mükemmel Basic', 'Her dolapta olması gereken kurtarıcı bir parça. Yumuşacık kumaşı var.', 'approved', 0),
(7, 21, 4, 'Kalıbı Güzel', 'Kalıbı tam oturdu, yıkandıktan sonra çekme yapmadı. Rengi de solmuyor.', 'approved', 0),
(7, 22, 2, 'Tüylendi', 'Üçüncü yıkamadan sonra koltuk altı ve göğüs kısımlarında tüylenmeler başladı.', 'approved', 0),

-- Acid Wash Fermuarlı Hoodie (ID 8)
(8, 23, 5, 'Çok Tarz Eskitme', 'Asit yıkama rengi efsane duruyor. Fermuarı çok kaliteli, takılma yapmıyor.', 'approved', 0),
(8, 24, 4, 'Sokak Tarzı', 'Kombinlemesi çok kolay, kapüşonu çift katlı ve oldukça dolgun duruyor.', 'approved', 0),
(8, 25, 2, 'Kolları Dar', 'Bedeni geniş ama kol manşetleri ve kolları gereğinden fazla dar yapılmış, rahat hareket edilmiyor.', 'approved', 0),

-- Retro Colorblock Sweatshirt (ID 9)
(9, 26, 5, 'Renkleri Çok Canlı', '90lar havasını tamamen yansıtıyor. Renk uyumu harika, arkadaşlarımdan çok iltifat aldım.', 'approved', 0),
(9, 27, 4, 'Rahat ve Şık', 'İnce sweatshirtlerden değil, oldukça tok bir duruşu var. Bahar ayları için ideal.', 'approved', 0),
(9, 28, 2, 'Renkleri Birbirine Karıştı', 'İlk yıkamada (30 derecede yıkamama rağmen) kırmızı renk beyaz kısımlara hafif leke verdi.', 'approved', 0),

-- Ağır Gramaj Premium Hoodie (ID 10)
(10, 29, 5, 'Kalınlık Efsane', '450 gsm ağırlığı hissediyorsunuz, mont giymeye gerek kalmıyor. Duruşu çok dik ve kaliteli.', 'approved', 0),
(10, 30, 4, 'Çok Kaliteli Ürün', 'Kapüşonunun büyüklüğü ve dikiş kalitesi harika. Fiyatını sonuna kadar hak ediyor.', 'approved', 0),
(10, 31, 3, 'Çok Ağır', 'Giydiğimde omuzlarımda ağırlık hissediyorum, kapüşonu arkaya doğru çekiyor ve boynumu sıkıyor.', 'approved', 0),

-- Baggy Fit Kargo Pantolon (ID 11)
(11, 32, 5, 'Tam Aradığım Salaşlık', 'Kargo cepleri çok kullanışlı. Paçalarını sıkıştırınca ayrı, bol bırakınca ayrı tarz duruyor.', 'approved', 0),
(11, 33, 4, 'Kumaşı İnce ve Rahat', 'Yazın giymek için harika bir poplin kumaş. Terletmiyor ve aşırı rahat hareket ediliyor.', 'approved', 0),
(11, 34, 2, 'Boyu Çok Uzun', 'Genişliği güzel ama boyu çok uzun geldi, terziye götürüp paçalarını yaptırmak zorunda kaldım.', 'approved', 0),

-- Classic Wide-Leg Denim Jean (ID 12)
(12, 35, 5, 'Retro Kot Kalitesi', 'Kalıbı tam oturdu, taşlanmış rengi görseldeki gibi harika bir mavi. Çok memnun kaldım.', 'approved', 0),
(12, 36, 4, 'Kalın Denim Kumaş', 'Gerçek sert kot kumaşı, likralı değil ama geniş paça olduğu için çok rahat ettiriyor.', 'approved', 0),
(12, 37, 2, 'Aşırı Bol', 'Geniş paça dedikleri kadar varmış, paçaları neredeyse yerleri süpürüyor. Çok dökümlü duruyor.', 'approved', 0),

-- Utility Carpenter Denim Pantolon (ID 13)
(13, 38, 5, 'Sokak Stilinin Zirvesi', ' Carpenter detayları ve çekiç askılığı çok tarz duruyor. Kumaşı oldukça dayanıklı.', 'approved', 0),
(13, 39, 4, 'Sağlam ve Tarz', 'İş elbiselerinden esinlenilmiş tarzı çok sevdim. Günlük giyimde çok havalı duruyor.', 'approved', 0),
(13, 40, 2, 'Kumaş Aşırı Sert', 'Pantolon kumaşı çok sert ve esnek değil. Oturup kalkarken dizlerimi çok zorluyor.', 'approved', 0),

-- Relaxed Fit Chino Pantolon (ID 14)
(14, 41, 5, 'Hem Spor Hem Şık', 'Hafif esnek yapısı sayesinde çok rahat. Okulda ve günlük gezilerde vazgeçilmezim oldu.', 'approved', 0),
(14, 42, 4, 'Güzel Gabardin', 'Gabardin kalitesi iyi, rengi solma yapacak gibi durmuyor. Düzgün ve ütülü duruyor.', 'approved', 0),
(14, 43, 3, 'Beli Dar', 'Bacak kısımları relaxed ama bel kısmı diğer pantolonlarıma göre bir tık dar yapılmış.', 'approved', 0),

-- Rip & Repair Yırtık Jean (ID 15)
(15, 44, 5, 'Yamalı Tasarım Çok İyi', 'Yırtıkların altındaki yamalar sayesinde dizlerim görünmüyor, çok havalı bir tarzı var.', 'approved', 0),
(15, 45, 4, 'Genç Tarzı', 'Sokak modasına tamamen uyumlu. Yıkadıktan sonra yırtık kısımları daha da doğal durdu.', 'approved', 0),
(15, 46, 2, 'Yırtıklar Çok Genişledi', 'İki kez giydikten sonra yırtık olan kısımlardaki ipler koptu ve delikler çok fazla büyüdü.', 'approved', 0),

-- Oversize Jogger Eşofman Altı (ID 16)
(16, 2, 5, 'Yumuşacık İç Doku', 'İçi polarlı olduğu için kış aylarında sıcacık tutuyor. Kalıbı tam istediğim gibi salaş.', 'approved', 0),
(16, 3, 4, 'Çok Rahat Jogger', 'Beli lastikli ve kordonu kalın yapılmış. Evde ve sokakta çok rahat kullanıyorum.', 'approved', 0),
(16, 4, 2, 'Hemen Diz Yaptı', 'İlk gün giymemden sonra diz izi yaptı ve sarkma oldu. Kumaşı kendini çabuk salıyor.', 'approved', 0),

-- shadow-cl-jogger (ID 17)
(17, 5, 5, 'Günlük Klasik', 'Tüylenme yapmayan kaliteli bir pamuk. Spor salonunda ve günlük yürüyüşlerde çok iyi.', 'approved', 0),
(17, 6, 4, 'Tam Beden', 'Kendi bedenimi aldım tam oldu. Rengi antrasit çok kullanışlı bir renk.', 'approved', 0),
(17, 7, 2, 'Lastikleri Sıkı', 'Bilek kısmındaki lastikler ayağımı çok sıkıyor ve iz yapıyor. Keşke biraz daha gevşek olsaydı.', 'approved', 0),

-- Kargo Cepli Tasarım Jogger (ID 18)
(18, 8, 5, 'Tasarım Eşofman', 'Dizlerindeki dikiş detayları ve kargo cepleri eşofmana bambaşka bir tarz katmış.', 'approved', 0),
(18, 9, 4, 'Sokak Modası Jogger', 'Kumaşı ince ve esnek, bahar ve yaz akşamlarında giymek için çok ideal.', 'approved', 0),
(18, 10, 2, 'Cepler Cırtcırtlı Değil', 'Kargo ceplerinde fermuar veya cırt cırt bulunmuyor, telefon koyduğumda yürürken düşüyor.', 'approved', 0),

-- Geniş Paça Lounge Eşofman (ID 19)
(19, 11, 5, 'Evde ve Dışarıda Çok Rahat', 'Paçalarının lastiksiz düz inmesi çok şık. Babet veya spor ayakkabıyla harika duruyor.', 'approved', 0),
(19, 12, 4, 'Dökümlü Kumaş', 'Fitilli kumaşı çok dökümlü ve kaliteli duruyor. Üzerinizde yokmuş gibi hafif.', 'approved', 0),
(19, 13, 2, 'İç Gösteriyor', 'Krem rengini aldım ama kumaşı biraz ince olduğu için iç çamaşır hatlarını belli ediyor.', 'approved', 0),

-- Tech Fleece Atletik Jogger (ID 20)
(20, 14, 5, 'Tech Fleece Kalitesi', 'Termal kumaşı çok pürüzsüz ve şık duruyor. Fermuarlı cebi telefon taşımak için harika.', 'approved', 0),
(20, 15, 4, 'Modern Fit Kesim', 'Vücuda oturan kesimi spor yaparken hareketleri kısıtlamıyor. Oldukça esnek.', 'approved', 0),
(20, 16, 3, 'Fiyatı Yüksek', 'Kalitesi çok iyi ama bir eşofman altı için fiyatı biraz yüksek kalıyor.', 'approved', 0),

-- File Basketbol Şortu (ID 21)
(21, 17, 5, 'Saha İçi ve Günlük Tarz', 'Çift kat file olduğu için iç göstermiyor. Basketbol oynarken ve sokakta giymek için mükemmel.', 'approved', 0),
(21, 18, 4, 'Rahat ve Geniş', 'Bol kesim sevenler için ideal. Bel lastiği kalın ve kaliteli, kayma yapmıyor.', 'approved', 0),
(21, 19, 2, 'Çabuk İp Çekti', 'File gözenekleri çok hassas, bir yere sürtünce hemen ip çekti ve kötü bir görüntü oluştu.', 'approved', 0),

-- Püsküllü Denim Şort (ID 22)
(22, 20, 5, 'Yazın En Tarz Parçası', 'Yıpratılmış paça detayları çok doğal duruyor. Crop tişörtlerle kombinlemek için harika.', 'approved', 0),
(22, 21, 4, 'Güzel Taşlanmış Kot', 'Kot kalitesi sağlam, yüksek bel kesimi çok iyi oturuyor.', 'approved', 0),
(22, 22, 2, 'Boyu Çok Kısa', 'Görseldekinden çok daha kısa duruyor, hareket ederken yukarı toplanıyor.', 'approved', 0),

-- Rahat Kesim Sweat Şort (ID 23)
(23, 23, 5, 'Yumuşacık Ev Şortu', 'Evde giymek için aldım ama dışarıda kahve içmeye giderken de giyiyorum. Aşırı rahat.', 'approved', 0),
(23, 24, 4, 'Kullanışlı Cepler', 'Cepleri derin yapılmış, anahtar ve cüzdan sığıyor. Kumaşı ince pamuklu.', 'approved', 0),
(23, 25, 2, 'Yıkamada Çekti', '30 derecede yıkamama rağmen boyu biraz çekme yaptı, yıkarken dikkat etmek lazım.', 'approved', 0),

-- Utility Kargo Şort (ID 24)
(24, 26, 5, 'Sağlam Ripstop Kumaş', 'Yırtılmaz ripstop kumaştan yapılmış, doğa yürüyüşlerinde ve günlük kullanımda çok sağlam.', 'approved', 0),
(24, 27, 4, 'Fonksiyonel Şort', 'Çok fazla cebi var, cüzdan çanta taşımaya gerek kalmıyor. Rengi de solmuyor.', 'approved', 0),
(24, 28, 3, 'Kalıbı Çok Geniş', 'Kendi bedenimi aldım ama bel kısmı oldukça bol geldi, kemerle kullanmak gerekiyor.', 'approved', 0),

-- Aktif Koşu & Antrenman Şortu (ID 25)
(25, 29, 5, 'İç Astarlı Olması Süper', 'Koşarken ekstra tayt giymeye gerek kalmıyor. Telefon cebi de telefonu sıkıca tutuyor.', 'approved', 0),
(25, 30, 4, 'Terletmeyen Hafif Kumaş', 'Hızlı kuruyan kumaşı spor esnasında ıslak kalmıyor. Çok hafif ve esnek.', 'approved', 0),
(25, 31, 2, 'Astarı Sıkıyor', 'Şort bol ama içindeki astar tayt bacaklarımı gereğinden fazla sıkıyor, rahatsız edici.', 'approved', 0);

-- 6. Örnek Sipariş Geçmişini Ekle (En az 5 sipariş, Teslim Edildi durumunda)
-- Sipariş 1 (ORD-20260601-1002) - Kullanıcı Ahmet Yılmaz (ID 2)
INSERT INTO orders (id, order_number, user_id, guest_email, status, subtotal, shipping_cost, tax_amount, discount_amount, total_amount, shipping_address, billing_address, payment_method, payment_status, created_at) VALUES
(1, 'ORD-20260601-1002', 2, NULL, 'delivered', 3840.00, 0.00, 691.20, 140.00, 3700.00, 'Ahmet Yılmaz\nKadıköy, İstanbul', 'Ahmet Yılmaz\nKadıköy, İstanbul', 'Kredi Kartı', 'paid', '2026-06-01 14:32:00');

INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price, attribute_info) VALUES
(1, 1, 'Retro Platform Sneaker', 'AYK-RT-001', 1, 1800.00, 1800.00, '{"beden":"41"}'),
(1, 6, 'Oversize Vintage Grafik Hoodie', 'SWE-VT-006', 2, 850.00, 1700.00, '{"beden":"M"}');

-- Sipariş 2 (ORD-20260602-1003) - Kullanıcı Melis Yalçın (ID 18)
INSERT INTO orders (id, order_number, user_id, guest_email, status, subtotal, shipping_cost, tax_amount, discount_amount, total_amount, shipping_address, billing_address, payment_method, payment_status, created_at) VALUES
(2, 'ORD-20260602-1003', 18, NULL, 'delivered', 2200.00, 0.00, 396.00, 0.00, 2200.00, 'Melis Yalçın\nÇankaya, Ankara', 'Melis Yalçın\nÇankaya, Ankara', 'Kredi Kartı', 'paid', '2026-06-02 09:15:00');

INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price, attribute_info) VALUES
(2, 2, 'Urban Street Koşu Ayakkabısı', 'AYK-UR-002', 1, 2200.00, 2200.00, '{"beden":"42"}');

-- Sipariş 3 (ORD-20260603-1004) - Kullanıcı Gökhan Ege (ID 35)
INSERT INTO orders (id, order_number, user_id, guest_email, status, subtotal, shipping_cost, tax_amount, discount_amount, total_amount, shipping_address, billing_address, payment_method, payment_status, created_at) VALUES
(3, 'ORD-20260603-1004', 35, NULL, 'delivered', 2230.00, 0.00, 401.40, 0.00, 2230.00, 'Gökhan Ege\nNilüfer, Bursa', 'Gökhan Ege\nNilüfer, Bursa', 'Havale/EFT', 'paid', '2026-06-03 11:45:00');

INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price, attribute_info) VALUES
(3, 11, 'Baggy Fit Kargo Pantolon', 'PNT-KG-011', 2, 890.00, 1780.00, '{"beden":"XL"}'),
(3, 21, 'File Basketbol Şortu', 'SRT-BS-021', 1, 450.00, 450.00, '{"beden":"M"}');

-- Sipariş 4 (ORD-20260604-1005) - Kullanıcı Bahar Kaya (ID 38)
INSERT INTO orders (id, order_number, user_id, guest_email, status, subtotal, shipping_cost, tax_amount, discount_amount, total_amount, shipping_address, billing_address, payment_method, payment_status, created_at) VALUES
(4, 'ORD-20260604-1005', 38, NULL, 'delivered', 1720.00, 0.00, 309.60, 0.00, 1720.00, 'Bahar Kaya\nKarşıyaka, İzmir', 'Bahar Kaya\nKarşıyaka, İzmir', 'Kredi Kartı', 'paid', '2026-06-04 16:20:00');

INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price, attribute_info) VALUES
(4, 13, 'Utility Carpenter Denim Pantolon', 'PNT-CP-013', 1, 950.00, 950.00, '{"beden":"32/32"}'),
(4, 9, 'Retro Colorblock Sweatshirt', 'SWE-CB-009', 1, 780.00, 780.00, '{"beden":"M"}');

-- Sipariş 5 (ORD-20260605-1006) - Kullanıcı Kemal Kaya (ID 14)
INSERT INTO orders (id, order_number, user_id, guest_email, status, subtotal, shipping_cost, tax_amount, discount_amount, total_amount, shipping_address, billing_address, payment_method, payment_status, created_at) VALUES
(5, 'ORD-20260605-1006', 14, NULL, 'delivered', 1570.00, 0.00, 282.60, 0.00, 1570.00, 'Kemal Kaya\nMuratpaşa, Antalya', 'Kemal Kaya\nMuratpaşa, Antalya', 'Kredi Kartı', 'paid', '2026-06-05 18:10:00');

INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price, attribute_info) VALUES
(5, 7, 'Basic Crewneck Sweatshirt', 'SWE-CR-007', 1, 590.00, 590.00, '{"beden":"M"}'),
(5, 8, 'Acid Wash Fermuarlı Hoodie', 'SWE-AW-008', 1, 990.00, 990.00, '{"beden":"S"}');
