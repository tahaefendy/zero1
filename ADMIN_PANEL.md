# Admin Panel Kullanım Kılavuzu

## Kurulum

### 1. Veritabanı Şemasını Yükle

Admin paneli için gerekli tabloları oluşturmak için aşağıdaki SQL dosyasını çalıştırın:

```sql
-- database/admin_schema.sql dosyasını veritabanınıza import edin
```

Veya phpMyAdmin üzerinden `database/admin_schema.sql` dosyasını import edebilirsiniz.

### 2. Admin Kullanıcı Girişi

Varsayılan admin kullanıcı bilgileri:
- **E-posta:** admin@zero1.com
- **Şifre:** admin123

**ÖNEMLİ:** İlk girişten sonra şifrenizi değiştirmeniz önerilir.

### 3. Admin Paneline Erişim

Admin paneline erişmek için:
1. Site ana sayfasından giriş yapın (login.php)
2. Admin yetkisine sahip bir hesapla giriş yaptığınızda otomatik olarak admin paneline yönlendirilirsiniz
3. Veya doğrudan: `http://localhost/zero1/admin`

## Admin Panel Modülleri

### Dashboard
- Site genel istatistikleri
- Son siparişler
- Düşük stoklu ürünler
- Yeni mesajlar

### Ürün Yönetimi
- Ürün listesi (arama, filtreleme, sayfalama)
- Yeni ürün ekleme
- Ürün düzenleme
- Ürün silme
- Ürün görselleri yönetimi
- Stok miktarı yönetimi

### Kategori Yönetimi
- Kategori listesi (hierarchical görünüm)
- Yeni kategori ekleme
- Kategori düzenleme
- Kategori silme
- Alt kategori desteği

### Stok Yönetimi
- Tüm ürünlerin stok durumu
- Stok giriş/çıkış işlemleri
- Stok düzeltme
- Düşük stok uyarıları
- Stok hareket geçmişi

### Sipariş Yönetimi
- Sipariş listesi (filtreleme, arama)
- Sipariş detayları
- Sipariş durumu güncelleme
- Ödeme durumu yönetimi
- Müşteri bilgileri görüntüleme

### Kullanıcı Yönetimi
- Kullanıcı listesi
- Kullanıcı düzenleme
- Kullanıcı durumu yönetimi (aktif/pasif/yasaklı)

### Sayfa İçerikleri
- **Hakkında Sayfası:** İçerik düzenleme, SEO ayarları
- **İletişim Sayfası:** İçerik düzenleme, SEO ayarları
- **İletişim Mesajları:** Gelen mesajları görüntüleme, durum güncelleme

### Site Ayarları
- Genel ayarlar (site adı, e-posta, telefon, vb.)
- SEO ayarları
- Sosyal medya linkleri
- Kargo ayarları
- Ödeme ayarları

## Özellikler

### Güvenlik
- Admin yetkilendirme kontrolü
- Tüm sayfalarda oturum kontrolü
- XSS koruması (htmlspecialchars)
- SQL injection koruması (prepared statements)

### Kullanıcı Deneyimi
- Modern ve responsive tasarım
- Mobil uyumlu arayüz
- Hızlı arama ve filtreleme
- Sayfalama desteği
- Flash mesajlar (başarı/hata bildirimleri)

### Veri Yönetimi
- Stok hareket kayıtları
- İletişim mesajları veritabanında saklanır
- Sayfa içerikleri veritabanından çekilir
- Site ayarları merkezi yönetim

## Dosya Yapısı

```
admin/
├── includes/
│   ├── auth.php          # Admin yetkilendirme
│   ├── header.php        # Admin header (sidebar, topbar)
│   └── footer.php        # Admin footer
├── index.php             # Dashboard
├── products/            # Ürün yönetimi
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   └── delete.php
├── categories/          # Kategori yönetimi
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   └── delete.php
├── stock/               # Stok yönetimi
│   ├── index.php
│   ├── update.php
│   └── history.php
├── orders/              # Sipariş yönetimi
│   ├── index.php
│   └── view.php
├── users/               # Kullanıcı yönetimi
│   ├── index.php
│   └── edit.php
├── pages/               # Sayfa içerikleri
│   ├── index.php
│   └── message.php
└── settings/            # Site ayarları
    └── index.php
```

## Veritabanı Tabloları

### Yeni Eklenen Tablolar

1. **site_settings** - Site ayarları
2. **page_contents** - Sayfa içerikleri (hakkında, iletişim)
3. **contact_messages** - İletişim formu mesajları
4. **stock_movements** - Stok hareket kayıtları

## Notlar

- Admin paneli sadece `role = 'admin'` olan kullanıcılar tarafından erişilebilir
- Tüm form işlemleri CSRF koruması için geliştirilebilir
- Dosya yükleme işlemleri için upload klasörü izinleri kontrol edilmelidir
- Üretim ortamında hata mesajları gizlenmelidir

## Sorun Giderme

### Admin paneline giriş yapamıyorum
- Kullanıcı hesabınızın `role` değerinin `admin` olduğundan emin olun
- Veritabanında admin kullanıcısı yoksa `database/schema.sql` dosyasındaki INSERT sorgusunu çalıştırın

### Sayfa bulunamadı hatası
- `.htaccess` dosyası URL yönlendirmeleri için gerekli olabilir
- Apache mod_rewrite modülünün aktif olduğundan emin olun

### Görsel yükleme hatası
- `public/uploads/` klasörünün yazılabilir olduğundan emin olun (chmod 755 veya 777)

