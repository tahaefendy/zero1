# Zero1 E-Ticaret Sitesi

Modern ve güvenilir bir e-ticaret platformu. Ayakkabı ve kıyafet ürünleri üzerine odaklanmış, ileride genişletilebilir yapıda tasarlanmıştır.

## Kurulum

### Gereksinimler
- XAMPP (PHP 7.4+)
- MySQL/MariaDB
- Apache Web Server

### Kurulum Adımları

1. **Veritabanını Oluştur**
   - phpMyAdmin'e gidin
   - `database/schema.sql` dosyasını import edin
   - Veya MySQL komut satırından:
   ```bash
   mysql -u root -p < database/schema.sql
   ```

2. **Yapılandırma**
   - `config/database.php` dosyasında veritabanı bilgilerinizi kontrol edin
   - Gerekirse düzenleyin

3. **Klasör İzinleri**
   - `public/uploads/` klasörüne yazma izni verin:
   ```bash
   chmod 755 public/uploads
   ```

4. **Siteyi Başlatın**
   - XAMPP'i başlatın
   - Tarayıcıda `http://localhost/zero1` adresine gidin

## Varsayılan Admin Bilgileri

- **E-posta:** admin@zero1.com
- **Şifre:** admin123

**Not:** Gerçek uygulamada şifreler hashlenmiş olmalıdır. İlk girişten sonra şifrenizi değiştirin.

## Proje Yapısı

```
zero1/
├── classes/          # PHP Sınıfları
│   └── Database.php
├── config/           # Yapılandırma dosyaları
│   ├── app.php
│   └── database.php
├── database/         # Veritabanı şemaları
│   └── schema.sql
├── includes/         # Include dosyaları
│   ├── functions.php
│   └── init.php
├── public/           # Public erişilebilir dosyalar
│   ├── css/
│   ├── js/
│   └── uploads/
├── views/            # Görünüm dosyaları
│   ├── errors/
│   └── layouts/
└── index.php         # Ana sayfa
```

## Özellikler

- ✅ Modern ve responsive tasarım
- ✅ Güvenli veritabanı yapısı
- ✅ Kategori yönetimi
- ✅ Ürün yönetimi
- ✅ Sepet sistemi (yakında)
- ✅ Kullanıcı yönetimi
- ✅ Sipariş yönetimi
- ✅ Ödeme entegrasyonu (gelecek)
- ✅ İnceleme sistemi

## Geliştirme Notları

- PHP 7.4+ uyumlu
- PDO kullanılarak hazırlanmış SQL sorguları (SQL injection koruması)
- XSS koruması için htmlspecialchars kullanımı
- Modern CSS Grid ve Flexbox ile responsive tasarım
- Font Awesome ikonları
- Google Fonts (Poppins)

## Lisans

Bu proje eğitim amaçlı geliştirilmiştir.

