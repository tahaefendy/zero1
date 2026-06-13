<?php
/**
 * Uygulama Başlatma Dosyası
 * Tüm sayfalarda bu dosya include edilmeli
 */

// Hata raporlama (geliştirme ortamı için)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Güvenli oturumu başlat
require __DIR__ . '/functions.php';
secureSessionStart();

// Yardımcı fonksiyonları yükle (sadece bir kez)
if (!function_exists('e')) {
    require __DIR__ . '/functions.php';
}

// Zaman dilimi
$config = require __DIR__ . '/../config/app.php';
date_default_timezone_set($config['timezone']);

// Autoloader
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

// Oturumdaki kullanıcının veritabanında hala var olup olmadığını kontrol et (Veritabanı sıfırlanma durumları için)
if (isset($_SESSION['user_id'])) {
    try {
        $db = Database::getInstance();
        $user = $db->fetch("SELECT id FROM users WHERE id = ?", [(int)$_SESSION['user_id']]);
        if (!$user) {
            unset($_SESSION['user_id']);
            if (isset($_SESSION['user_role'])) {
                unset($_SESSION['user_role']);
            }
        }
    } catch (Exception $e) {
        // Veritabanı henüz kurulmamış veya bağlantı hatası varsa hata vermeden devam et
    }
}

// Bakım Modu Kontrolü
try {
    if (getSetting('maintenance_mode', '0') === '1') {
        $currentScript = $_SERVER['SCRIPT_NAME'] ?? '';
        $isAdminPath = (strpos($currentScript, '/admin/') !== false);
        $isLoginOrLogout = (strpos($currentScript, 'login.php') !== false || strpos($currentScript, 'logout.php') !== false);
        
        if (!isAdmin() && !$isAdminPath && !$isLoginOrLogout) {
            http_response_code(503);
            if (file_exists(__DIR__ . '/../views/errors/maintenance.php')) {
                require __DIR__ . '/../views/errors/maintenance.php';
            } else {
                echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Bakım Modu</title></head><body><h1>Bakım Modundayız</h1></body></html>';
            }
            exit;
        }
    }
} catch (Exception $e) {
    // Veritabanı bağlantı veya tablo sorunlarını yoksay
}



