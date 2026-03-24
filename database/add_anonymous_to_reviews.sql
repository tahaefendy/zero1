-- Yorumlara isim gizleme özelliği ekle
ALTER TABLE reviews ADD COLUMN is_anonymous TINYINT(1) DEFAULT 0 AFTER order_id;

