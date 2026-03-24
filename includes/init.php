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

