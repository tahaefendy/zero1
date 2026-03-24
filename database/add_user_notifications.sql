-- Kullanıcı bildirim tercihleri ve üyelik koşulları kolonları ekle
ALTER TABLE users 
ADD COLUMN email_notifications TINYINT(1) DEFAULT 0 COMMENT 'E-posta ile kampanya, duyuru, bilgilendirmelerden haberdar olmak',
ADD COLUMN whatsapp_notifications TINYINT(1) DEFAULT 0 COMMENT 'WhatsApp ile kampanya, sipariş, duyuru bilgilendirmelerinden haberdar olmak',
ADD COLUMN terms_accepted TINYINT(1) DEFAULT 0 COMMENT 'Üyelik koşullarını ve kişisel verilerin korunmasını kabul etme';

