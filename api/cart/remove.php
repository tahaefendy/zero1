<?php
/**
 * Sepetten Ürün Silme API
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

if (!isset($input['cart_id'])) {
    echo json_encode(['success' => false, 'message' => 'Cart ID gereklidir']);
    exit;
}

$cartId = (int)$input['cart_id'];

// Sepet öğesini kontrol et ve sil
if ($userId) {
    $cartItem = $db->fetch(
        "SELECT id FROM cart WHERE id = ? AND user_id = ?",
        [$cartId, $userId]
    );
} else {
    $cartItem = $db->fetch(
        "SELECT id FROM cart WHERE id = ? AND session_id = ? AND user_id IS NULL",
        [$cartId, $sessionId]
    );
}

if (!$cartItem) {
    echo json_encode(['success' => false, 'message' => 'Sepet öğesi bulunamadı']);
    exit;
}

$db->query("DELETE FROM cart WHERE id = ?", [$cartId]);

echo json_encode(['success' => true, 'message' => 'Ürün sepetten çıkarıldı']);

