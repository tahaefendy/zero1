<?php
/**
 * Sepete Ürün Ekleme API
 * Giriş yapmadan da çalışır (session_id kullanır)
 */

header('Content-Type: application/json');
require __DIR__ . '/../../includes/init.php';

$db = Database::getInstance();

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session ID oluştur veya al
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}
$sessionId = $_SESSION['session_id'];

// POST verilerini al
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['product_id']) || !isset($input['quantity'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Ürün ID ve miktar gereklidir'
    ]);
    exit;
}

$productId = (int)$input['product_id'];
$quantity = (int)$input['quantity'];

if ($productId <= 0 || $quantity <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz ürün ID veya miktar'
    ]);
    exit;
}

// Ürünün var olup olmadığını kontrol et
$product = $db->fetch(
    "SELECT id, name, price, stock_quantity, status FROM products WHERE id = ? AND status = 'active'",
    [$productId]
);

if (!$product) {
    echo json_encode([
        'success' => false,
        'message' => 'Ürün bulunamadı veya aktif değil'
    ]);
    exit;
}

// Stok kontrolü
if ($product['stock_quantity'] < $quantity) {
    echo json_encode([
        'success' => false,
        'message' => 'Yeterli stok bulunmamaktadır'
    ]);
    exit;
}

// Kullanıcı ID'si (giriş yapmışsa)
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// Aynı ürün sepette var mı kontrol et
$existingCart = null;
if ($userId) {
    // Giriş yapmış kullanıcı için
    $existingCart = $db->fetch(
        "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?",
        [$userId, $productId]
    );
} else {
    // Misafir kullanıcı için
    $existingCart = $db->fetch(
        "SELECT id, quantity FROM cart WHERE session_id = ? AND product_id = ? AND user_id IS NULL",
        [$sessionId, $productId]
    );
}

if ($existingCart) {
    // Mevcut ürünün miktarını güncelle
    $newQuantity = $existingCart['quantity'] + $quantity;
    
    // Stok kontrolü
    if ($product['stock_quantity'] < $newQuantity) {
        echo json_encode([
            'success' => false,
            'message' => 'Yeterli stok bulunmamaktadır'
        ]);
        exit;
    }
    
    $db->query(
        "UPDATE cart SET quantity = ?, updated_at = NOW() WHERE id = ?",
        [$newQuantity, $existingCart['id']]
    );
} else {
    // Yeni ürün ekle
    $db->query(
        "INSERT INTO cart (user_id, session_id, product_id, quantity) VALUES (?, ?, ?, ?)",
        [$userId, $userId ? null : $sessionId, $productId, $quantity]
    );
}

echo json_encode([
    'success' => true,
    'message' => 'Ürün sepete eklendi'
]);

