# Zero1 E-Ticaret - Kurulum Kılavuzu

## Hızlı Kurulum

### 1. XAMPP'i Başlatın
- Apache ve MySQL servislerini başlatın

### 2. Veritabanını Oluşturun

**Yöntem 1: Kurulum Dosyası (Önerilen)**
- Tarayıcıda `http://localhost/zero1/install.php` adresine gidin
- Otomatik olarak veritabanı ve tablolar oluşturulacaktır
- **Güvenlik için kurulum sonrası install.php dosyasını silin!**

**Yöntem 2: phpMyAdmin**
- phpMyAdmin'e gidin: `http://localhost/phpmyadmin`
- Yeni veritabanı oluştur: `zero1_eticaret`
- `database/schema.sql` dosyasını import edin

**Yöntem 3: Komut Satırı**
```bash
mysql -u root -p < database/schema.sql
```

### 3. Yapılandırma Kontrolü

`config/database.php` dosyasını kontrol edin:
- Varsayılan ayarlar XAMPP için uygundur (root, boş şifre)
- Farklı ayarlar kullanıyorsanız düzenleyin

### 4. Klasör İzinleri

Windows'ta genellikle gerekmez, ancak Linux/Mac için:
```bash
chmod 755 public/uploads
chmod 755 public/uploads/products
```

### 5. Siteyi Test Edin

Tarayıcıda `http://localhost/zero1` adresine gidin.

## Varsayılan Giriş Bilgileri

**Admin:**
- E-posta: `admin@zero1.com`
- Şifre: `admin123`

**Önemli:** İlk girişten sonra şifrenizi mutlaka değiştirin!

## Sorun Giderme

### Veritabanı Bağlantı Hatası
- MySQL servisinin çalıştığından emin olun
- `config/database.php` dosyasındaki bilgileri kontrol edin
- Veritabanının oluşturulduğundan emin olun

### Görseller Görünmüyor
- `public/uploads/` klasörünün yazılabilir olduğundan emin olun
- `.htaccess` dosyasının mevcut olduğunu kontrol edin

### 404 Hatası
- Apache mod_rewrite modülünün aktif olduğundan emin olun
- `.htaccess` dosyasının doğru çalıştığını kontrol edin

## Sonraki Adımlar

1. ✅ Veritabanı kurulumu tamamlandı
2. ⏭️ Ürün ekleme sayfası (admin panel)
3. ⏭️ Kategori yönetimi
4. ⏭️ Kullanıcı kayıt/giriş sistemi
5. ⏭️ Sepet ve ödeme sistemi

## Destek

Sorun yaşıyorsanız:
- README.md dosyasını kontrol edin
- Veritabanı bağlantı bilgilerini doğrulayın
- Apache error loglarını kontrol edin

