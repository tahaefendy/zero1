<?php
require __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$code = sanitizeString($input['code'] ?? '');

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Lütfen bir kupon kodu giriniz.']);
    exit;
}

$db = Database::getInstance();
$coupon = $db->fetch("
    SELECT * FROM coupons 
    WHERE code = ? 
    AND status = 'active' 
    AND (start_date IS NULL OR start_date <= CURRENT_DATE) 
    AND (end_date IS NULL OR end_date >= CURRENT_DATE)
    AND (usage_limit IS NULL OR used_count < usage_limit)
", [$code]);

if (!$coupon) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz veya süresi dolmuş kupon kodu.']);
    exit;
}

// Session'a kaydet
startSession();
$_SESSION['applied_coupon'] = [
    'id' => $coupon['id'],
    'code' => $coupon['code'],
    'type' => $coupon['type'],
    'value' => $coupon['value'],
    'min_purchase' => $coupon['min_purchase_amount']
];

echo json_encode([
    'success' => true, 
    'message' => 'Kupon başarıyla uygulandı.',
    'coupon' => $_SESSION['applied_coupon']
]);
