-- Ürünlere ölçü tablosu ekle
ALTER TABLE products ADD COLUMN size_chart TEXT NULL AFTER description;
ALTER TABLE products ADD COLUMN specifications TEXT NULL AFTER size_chart;

