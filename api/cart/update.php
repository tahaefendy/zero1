<?php
/**
 * Sepet Ürün Miktarını Güncelleme API
 */

header('Content-Type: application/json');
require __DIR__ . '/../../includes/init.php';

$db = Database::getInstance();

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionId = isset($_SESSION['session_id']) ? $_SESSION['session_id'] : session_id();
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['cart_id']) || !isset($input['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Cart ID ve miktar gereklidir']);
    exit;
}

$cartId = (int)$input['cart_id'];
$quantity = (int)$input['quantity'];

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Miktar 0\'dan büyük olmalıdır']);
    exit;
}

// Sepet öğesini kontrol et
if ($userId) {
    $cartItem = $db->fetch(
        "SELECT c.*, p.stock_quantity FROM cart c 
         INNER JOIN products p ON c.product_id = p.id 
         WHERE c.id = ? AND c.user_id = ?",
        [$cartId, $userId]
    );
} else {
    $cartItem = $db->fetch(
        "SELECT c.*, p.stock_quantity FROM cart c 
         INNER JOIN products p ON c.product_id = p.id 
         WHERE c.id = ? AND c.session_id = ? AND c.user_id IS NULL",
        [$cartId, $sessionId]
    );
}

if (!$cartItem) {
    echo json_encode(['success' => false, 'message' => 'Sepet öğesi bulunamadı']);
    exit;
}

if ($quantity > $cartItem['stock_quantity']) {
    echo json_encode(['success' => false, 'message' => 'Yeterli stok bulunmamaktadır']);
    exit;
}

$db->query("UPDATE cart SET quantity = ? WHERE id = ?", [$quantity, $cartId]);

echo json_encode(['success' => true, 'message' => 'Miktar güncellendi']);

