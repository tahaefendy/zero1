<?php
/**
 * Wishlist Tablosunu Oluşturma Scripti
 * Bu dosyayı bir kez çalıştırarak wishlist tablosunu oluşturabilirsiniz
 */

require __DIR__ . '/includes/init.php';

$db = Database::getInstance();

try {
    // Wishlist tablosunu oluştur
    $db->query("
        CREATE TABLE IF NOT EXISTS wishlist (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            product_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            UNIQUE KEY unique_user_product (user_id, product_id),
            INDEX idx_user (user_id),
            INDEX idx_product (product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    echo "✅ Wishlist tablosu başarıyla oluşturuldu!\n";
    echo "✅ Tablo hazır ve kullanıma uygun.\n";
    
    // Tablo yapısını kontrol et
    $tableExists = $db->fetch("
        SELECT COUNT(*) as count 
        FROM information_schema.tables 
        WHERE table_schema = DATABASE() 
        AND table_name = 'wishlist'
    ");
    
    if ($tableExists['count'] > 0) {
        echo "\n✅ Tablo kontrolü: Wishlist tablosu mevcut.\n";
        
        // Örnek veri sayısını kontrol et
        $wishlistCount = $db->fetch("SELECT COUNT(*) as count FROM wishlist");
        echo "📊 Toplam favori kayıt sayısı: " . $wishlistCount['count'] . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Hata: " . $e->getMessage() . "\n";
    echo "\nLütfen veritabanı bağlantısını ve kullanıcı izinlerini kontrol edin.\n";
    exit(1);
}

echo "\n🎉 Kurulum tamamlandı! Artık wishlist özelliğini kullanabilirsiniz.\n";
echo "💡 Bu dosyayı güvenlik için silmek isteyebilirsiniz.\n";

