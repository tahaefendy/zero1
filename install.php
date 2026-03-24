<?php
/**
 * Kurulum Yardımcı Dosyası
 * Veritabanını oluşturmak için kullanılabilir
 */

require __DIR__ . '/includes/init.php';

// Sadece geliştirme ortamında çalışsın
if ($_SERVER['SERVER_NAME'] !== 'localhost' && $_SERVER['SERVER_NAME'] !== '127.0.0.1') {
    die('Bu dosya sadece localhost üzerinde çalıştırılabilir.');
}

$db = Database::getInstance();
$config = require __DIR__ . '/config/database.php';

// Veritabanı bağlantısını test et
try {
    $testConnection = new PDO(
        "mysql:host={$config['host']};charset={$config['charset']}",
        $config['username'],
        $config['password'],
        $config['options']
    );
    
    // Veritabanını oluştur
    $testConnection->exec("CREATE DATABASE IF NOT EXISTS `{$config['dbname']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<h2>✓ Veritabanı oluşturuldu: {$config['dbname']}</h2>";
    
    // SQL dosyasını oku ve çalıştır
    $sqlFile = __DIR__ . '/database/schema.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // USE komutunu kaldır, çünkü zaten bağlıyız
        $sql = str_replace("USE zero1_eticaret;", "", $sql);
        
        // Veritabanına bağlan
        $dbConnection = new PDO(
            "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}",
            $config['username'],
            $config['password'],
            $config['options']
        );
        
        // SQL komutlarını ayır ve çalıştır
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($stmt) {
                return !empty($stmt) && !preg_match('/^--/', $stmt) && !preg_match('/^CREATE DATABASE/i', $stmt);
            }
        );
        
        foreach ($statements as $statement) {
            if (!empty(trim($statement))) {
                try {
                    $dbConnection->exec($statement);
                } catch (PDOException $e) {
                    // Bazı hataları görmezden gel (tablo zaten varsa)
                    if (strpos($e->getMessage(), 'already exists') === false) {
                        echo "<p style='color: orange;'>⚠ Uyarı: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                }
            }
        }
        
        echo "<h2>✓ Veritabanı şeması başarıyla kuruldu!</h2>";
        echo "<p><strong>Admin Bilgileri:</strong></p>";
        echo "<ul>";
        echo "<li>E-posta: admin@zero1.com</li>";
        echo "<li>Şifre: admin123</li>";
        echo "</ul>";
        echo "<p style='color: green;'><strong>Kurulum tamamlandı! <a href='index.php'>Ana Sayfaya Git</a></strong></p>";
        echo "<p style='color: red;'><strong>Güvenlik için bu dosyayı silin veya yeniden adlandırın!</strong></p>";
    } else {
        echo "<p style='color: red;'>Hata: schema.sql dosyası bulunamadı!</p>";
    }
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>✗ Hata:</h2>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Lütfen config/database.php dosyasındaki ayarları kontrol edin.</p>";
}
?>

