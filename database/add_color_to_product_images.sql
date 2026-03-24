-- product_images tablosuna color kolonu ekle
ALTER TABLE product_images 
ADD COLUMN color VARCHAR(100) NULL AFTER sort_order;

-- Mevcut görseller için color değerini NULL olarak bırak (varsayılan görseller)

