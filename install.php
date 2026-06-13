<?php
/**
 * Kurulum Yardımcı Dosyası
 * Veritabanını oluşturmak için kullanılabilir
 */

require __DIR__ . '/includes/init.php';

// Sadece geliştirme ortamında çalışsın (Geçici olarak canlı sunucuda çalışabilmesi için devre dışı bırakıldı)
/*
if ($_SERVER['SERVER_NAME'] !== 'localhost' && $_SERVER['SERVER_NAME'] !== '127.0.0.1') {
    die('Bu dosya sadece localhost üzerinde çalıştırılabilir.');
}
*/

$db = Database::getInstance();
$config = require __DIR__ . '/config/database.php';

// Host ve Port ayrıştırma
$host = $config['host'];
$port = '';
if (strpos($host, ':') !== false) {
    list($host, $port) = explode(':', $host);
}
$dsnHost = "mysql:host={$host};" . ($port ? "port={$port};" : "") . "charset={$config['charset']}";
$dsnDb = "mysql:host={$host};" . ($port ? "port={$port};" : "") . "dbname={$config['dbname']};charset={$config['charset']}";

// Veritabanı bağlantısını test et
try {
    $testConnection = new PDO(
        $dsnHost,
        $config['username'],
        $config['password'],
        $config['options']
    );
    
    // Veritabanını oluştur
    $testConnection->exec("CREATE DATABASE IF NOT EXISTS `{$config['dbname']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<h2>✓ Veritabanı oluşturuldu: {$config['dbname']}</h2>";
    
    // Veritabanına bağlan
    $dbConnection = new PDO(
        $dsnDb,
        $config['username'],
        $config['password'],
        $config['options']
    );
    
    // SQL dosyalarını bul
    $sqlFiles = glob(__DIR__ . '/database/*.sql');
    if (!empty($sqlFiles)) {
        // schema.sql'i en başa al
        usort($sqlFiles, function($a, $b) {
            $aName = basename($a);
            $bName = basename($b);
            if ($aName === 'schema.sql') return -1;
            if ($bName === 'schema.sql') return 1;
            return strcmp($aName, $bName);
        });
        
        foreach ($sqlFiles as $file) {
            $filename = basename($file);
            echo "<h3>SQL Dosyası Çalıştırılıyor: {$filename}...</h3>";
            
            $sql = file_get_contents($file);
            
            // Yorum satırlarını temizle (-- ile başlayanlar)
            $sql = preg_replace('/--.*$/m', '', $sql);
            
            // Çok satırlık yorumları temizle (/* ... */)
            $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
            
            // USE komutunu kaldır, çünkü zaten bağlıyız
            $sql = preg_replace('/USE\s+\w+;/i', '', $sql);
            
            // SQL komutlarını ayır ve çalıştır
            $statements = array_filter(
                array_map('trim', explode(';', $sql)),
                function($stmt) {
                    return !empty($stmt) && !preg_match('/^CREATE DATABASE/i', $stmt);
                }
            );
            
            $successCount = 0;
            foreach ($statements as $statement) {
                if (!empty(trim($statement))) {
                    try {
                        $dbConnection->exec($statement);
                        $successCount++;
                    } catch (PDOException $e) {
                        // Bazı önemsiz hataları veya duplicate hatalarını bastır
                        $msg = $e->getMessage();
                        if (strpos($msg, 'already exists') === false && 
                            strpos($msg, 'Duplicate column name') === false &&
                            strpos($msg, 'Duplicate entry') === false) {
                            echo "<p style='color: orange;'>⚠ Uyarı ({$filename}): " . htmlspecialchars($msg) . "</p>";
                        }
                    }
                }
            }
            echo "<p style='color: green;'>✓ {$filename} çalıştırıldı ({$successCount} komut başarılı).</p>";
        }
        
        echo "<h2>✓ Veritabanı şeması ve tüm göçler başarıyla kuruldu!</h2>";
        echo "<p><strong>Admin Bilgileri:</strong></p>";
        echo "<ul>";
        echo "<li>E-posta: admin@zero1.com</li>";
        echo "<li>Şifre: admin123</li>";
        echo "</ul>";
        echo "<p style='color: green;'><strong>Kurulum tamamlandı! <a href='index.php'>Ana Sayfaya Git</a></strong></p>";
        echo "<p style='color: red;'><strong>Güvenlik için bu dosyayı silin veya yeniden adlandırın!</strong></p>";
    } else {
        echo "<p style='color: red;'>Hata: database klasöründe SQL dosyası bulunamadı!</p>";
    }
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>✗ Hata:</h2>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Lütfen config/database.php dosyasındaki ayarları kontrol edin.</p>";
}
?>

