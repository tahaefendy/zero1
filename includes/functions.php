<?php
/**
 * Yardımcı Fonksiyonlar
 */

// Güvenli çıktı (XSS koruması)
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// SQL injection koruması için string temizleme
function sanitizeString($string) {
    return trim(strip_tags($string));
}

// Integer değer doğrulama ve temizleme
function sanitizeInt($value, $min = null, $max = null) {
    $int = (int)$value;
    if ($min !== null && $int < $min) {
        return $min;
    }
    if ($max !== null && $int > $max) {
        return $max;
    }
    return $int;
}

// Float değer doğrulama ve temizleme
function sanitizeFloat($value, $min = null, $max = null) {
    $float = (float)$value;
    if ($min !== null && $float < $min) {
        return $min;
    }
    if ($max !== null && $float > $max) {
        return $max;
    }
    return $float;
}

// Email doğrulama
function sanitizeEmail($email) {
    $email = trim($email);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

// Array değerlerini integer'a cast et (SQL IN clause için)
function sanitizeIntArray($array) {
    if (!is_array($array)) {
        return [];
    }
    $result = array_map('intval', $array);
    return array_filter($result, function($id) { return $id > 0; });
}

// ===== CSRF KORUMASI =====
// CSRF token oluştur
function generateCsrfToken() {
    startSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF token doğrula
function verifyCsrfToken($token) {
    startSession();
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// CSRF token input field oluştur
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

// CSRF token kontrolü yap (POST istekleri için)
function checkCsrfToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            http_response_code(403);
            die('Güvenlik hatası: Geçersiz istek. Lütfen sayfayı yenileyip tekrar deneyin.');
        }
    }
}

// ===== SESSION GÜVENLİĞİ =====
// Güvenli session başlat
function secureSessionStart() {
    if (session_status() === PHP_SESSION_NONE) {
        // Session cookie güvenlik ayarları
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                   (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps, // HTTPS kullanılıyorsa true
            'httponly' => true, // JavaScript erişimini engelle
            'samesite' => 'Strict' // CSRF koruması
        ]);
        
        session_start();
        
        // Session fixation koruması - her başarılı login'de regenerate edilmeli
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) { // 30 dakika
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

// ===== RATE LIMITING =====
// Rate limit kontrolü
function checkRateLimit($key, $maxAttempts = 5, $timeWindow = 300) {
    startSession();
    $rateLimitKey = 'rate_limit_' . $key;
    
    if (!isset($_SESSION[$rateLimitKey])) {
        $_SESSION[$rateLimitKey] = [
            'attempts' => 0,
            'reset_time' => time() + $timeWindow
        ];
    }
    
    $rateLimit = $_SESSION[$rateLimitKey];
    
    // Zaman penceresi dolmuşsa sıfırla
    if (time() > $rateLimit['reset_time']) {
        $_SESSION[$rateLimitKey] = [
            'attempts' => 0,
            'reset_time' => time() + $timeWindow
        ];
        $rateLimit = $_SESSION[$rateLimitKey];
    }
    
    // Deneme sayısını artır
    $rateLimit['attempts']++;
    $_SESSION[$rateLimitKey] = $rateLimit;
    
    if ($rateLimit['attempts'] > $maxAttempts) {
        $remainingTime = $rateLimit['reset_time'] - time();
        return [
            'allowed' => false,
            'remaining_time' => $remainingTime,
            'message' => "Çok fazla deneme yaptınız. Lütfen " . ceil($remainingTime / 60) . " dakika sonra tekrar deneyin."
        ];
    }
    
    return ['allowed' => true];
}

// ===== PASSWORD GÜVENLİĞİ =====
// Güçlü şifre kontrolü
function validatePasswordStrength($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Şifre en az 8 karakter olmalıdır.';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Şifre en az bir büyük harf içermelidir.';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Şifre en az bir küçük harf içermelidir.';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Şifre en az bir rakam içermelidir.';
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Şifre en az bir özel karakter içermelidir.';
    }
    
    return $errors;
}

// ===== FILE UPLOAD GÜVENLİĞİ =====
// Güvenli dosya yükleme
function secureUploadFile($file, $directory = 'products', $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif']) {
    // Dosya yükleme hatası kontrolü
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Dosya yükleme hatası.'];
    }
    
    // Dosya boyutu kontrolü (max 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Dosya boyutu çok büyük. Maksimum 5MB olmalıdır.'];
    }
    
    // MIME type kontrolü
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Geçersiz dosya tipi. Sadece resim dosyaları yüklenebilir.'];
    }
    
    // Dosya uzantısı kontrolü
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($extension, $allowedExtensions)) {
        return ['success' => false, 'message' => 'Geçersiz dosya uzantısı.'];
    }
    
    // Güvenli dosya adı oluştur
    $config = require __DIR__ . '/../config/app.php';
    $uploadDir = $config['upload_path'] . $directory . '/';
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Dosyayı taşı
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Dosya izinlerini ayarla
        chmod($filepath, 0644);
        return [
            'success' => true,
            'path' => $directory . '/' . $filename,
            'filename' => $filename
        ];
    }
    
    return ['success' => false, 'message' => 'Dosya yüklenemedi.'];
}

// URL oluştur
function url($path = '') {
    // Dinamik protokol tespiti
    $protocol = 'http://';
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
        (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
        (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on')) {
        $protocol = 'https://';
    }
    
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Alt klasör tespiti (APPROOT ve DOCUMENT_ROOT karşılaştırması)
    $subDir = '';
    if (defined('APPROOT') && isset($_SERVER['DOCUMENT_ROOT'])) {
        $appRoot = str_replace('\\', '/', APPROOT);
        $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
        if (strpos($appRoot, $docRoot) === 0) {
            $subDir = substr($appRoot, strlen($docRoot));
        }
    }
    $subDir = rtrim(str_replace('\\', '/', $subDir), '/');
    
    // Alt klasörün tarayıcı URL yolunda (REQUEST_URI) gerçekten olup olmadığını doğrula
    if ($subDir !== '') {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $requestPath = parse_url($requestUri, PHP_URL_PATH) ?: '';
        
        // Eğer REQUEST_URI bu alt klasörle başlamıyorsa, bu bir virtual host yönlendirmesidir
        if (strpos($requestPath, $subDir) !== 0) {
            $subDir = '';
        }
    }
    
    $baseUrl = $protocol . $host . $subDir;
    return $baseUrl . '/' . ltrim($path, '/');
}

// Site ayarlarını veritabanından çek
function getSetting($key, $default = '') {
    try {
        $db = Database::getInstance();
        $setting = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = ?", [$key]);
        return $setting ? $setting['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// Para formatı
function money($amount) {
    $config = require __DIR__ . '/../config/app.php';
    return number_format($amount, 2, ',', '.') . ' ' . $config['currency_symbol'];
}

// Slug oluştur
function slugify($text) {
    $turkish = ['ş','Ş','ı','İ','ğ','Ğ','ü','Ü','ö','Ö','ç','Ç'];
    $english = ['s','s','i','i','g','g','u','u','o','o','c','c'];
    $text = str_replace($turkish, $english, $text);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

// Oturum başlat
function startSession() {
    secureSessionStart();
}

// Kullanıcı giriş kontrolü
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

// Admin kontrolü
function isAdmin() {
    startSession();
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Aktif kullanıcı bilgisi
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = Database::getInstance();
    return $db->fetch(
        "SELECT id, email, first_name, last_name, role FROM users WHERE id = ?",
        [$_SESSION['user_id']]
    );
}

// Mesaj göster
function setFlashMessage($type, $message) {
    startSession();
    $_SESSION['flash_message'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

// Mesajı al ve temizle
function getFlashMessage() {
    startSession();
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// Yönlendirme
function redirect($url) {
    header("Location: " . url($url));
    exit;
}

// 404 hatası
function abort($code = 404, $message = 'Sayfa bulunamadı') {
    http_response_code($code);
    require __DIR__ . '/../views/errors/' . $code . '.php';
    exit;
}

// Dosya yükleme (geriye dönük uyumluluk için - güvenli versiyon kullanılmalı)
function uploadFile($file, $directory = 'products') {
    $result = secureUploadFile($file, $directory);
    return $result['success'] ? $result['path'] : false;
}

// Görsel URL'i
function imageUrl($path) {
    if (empty($path)) {
        return url('public/images/no-image.svg');
    }
    
    $config = require __DIR__ . '/../config/app.php';
    if (strpos($path, 'http') === 0) {
        return $path;
    }
    
    return $config['upload_url'] . $path;
}

// E-posta gönder (SMTP veya mail() ile)
function sendEmail($to, $subject, $message, $isHTML = true) {
    $config = require __DIR__ . '/../config/app.php';
    $db = Database::getInstance();
    
    // Site ayarlarından e-posta bilgilerini çek
    $smtpEnabled = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'smtp_enabled'")['setting_value'] ?? '0';
    $smtpHost = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'smtp_host'")['setting_value'] ?? '';
    $smtpPort = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'smtp_port'")['setting_value'] ?? '587';
    $smtpUsername = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'smtp_username'")['setting_value'] ?? '';
    $smtpPassword = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'smtp_password'")['setting_value'] ?? '';
    $smtpEncryption = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'smtp_encryption'")['setting_value'] ?? 'tls';
    
    $from = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'site_email'")['setting_value'] ?? ($config['mail_from'] ?? 'noreply@zero1.com');
    $fromName = $config['mail_from_name'] ?? 'ZERO1 WEAR';
    
    // HTML mesaj formatı
    if ($isHTML) {
        $htmlMessage = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #cc3636 0%, #8b1f1f 100%); color: white; padding: 30px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 5px 5px; }
                .button { display: inline-block; padding: 12px 30px; background: #cc3636; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>' . e($config['name']) . '</h1>
                </div>
                <div class="content">
                    ' . $message . '
                </div>
                <div class="footer">
                    <p>Bu e-posta ' . e($config['name']) . ' tarafından gönderilmiştir.</p>
                </div>
            </div>
        </body>
        </html>';
        $message = $htmlMessage;
    }
    
    // SMTP kullanılıyorsa
    if ($smtpEnabled === '1' && !empty($smtpHost) && !empty($smtpUsername)) {
        return sendEmailSMTP($to, $subject, $message, $from, $fromName, $smtpHost, $smtpPort, $smtpUsername, $smtpPassword, $smtpEncryption);
    }
    
    // Standart mail() fonksiyonu
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: ' . ($isHTML ? 'text/html' : 'text/plain') . '; charset=UTF-8';
    $headers[] = 'From: ' . $fromName . ' <' . $from . '>';
    $headers[] = 'Reply-To: ' . $from;
    $headers[] = 'X-Mailer: PHP/' . phpversion();
    
    return @mail($to, $subject, $message, implode("\r\n", $headers));
}

// SMTP ile e-posta gönder
function sendEmailSMTP($to, $subject, $message, $from, $fromName, $host, $port, $username, $password, $encryption = 'tls') {
    try {
        require_once __DIR__ . '/../classes/SMTP.php';
        $smtp = new SMTP($host, $port, $username, $password, $encryption);
        return $smtp->send($from, $fromName, $to, $subject, $message);
    } catch (Exception $e) {
        return false;
    }
}

