<?php
require __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = sanitizeEmail($input['email'] ?? '');

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Lütfen geçerli bir e-posta adresi giriniz.']);
    exit;
}

$db = Database::getInstance();
try {
    $db->query("INSERT INTO newsletter_subscribers (email) VALUES (?)", [$email]);
    echo json_encode(['success' => true, 'message' => 'Aboneliğiniz başarıyla tamamlandı!']);
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        echo json_encode(['success' => true, 'message' => 'Zaten abonesiniz, teşekkürler!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Bir hata oluştu, lütfen tekrar deneyin.']);
    }
}
