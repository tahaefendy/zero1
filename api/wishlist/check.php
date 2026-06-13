<?php
/**
 * Ürünün Favoride Olup Olmadığını Kontrol Etme API
 * Sadece giriş yapan kullanıcılar için
 */

header('Content-Type: application/json');
require __DIR__ . '/../../includes/init.php';

$db = Database::getInstance();

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => true,
        'is_favorite' => false,
        'requires_login' => true
    ]);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// GET parametresinden ürün ID'sini al
$productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

if ($productId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz ürün ID'
    ]);
    exit;
}

try {
    // Favoride var mı kontrol et
    $existingWishlist = $db->fetch(
        "SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?",
        [$userId, $productId]
    );

    echo json_encode([
        'success' => true,
        'is_favorite' => !empty($existingWishlist)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Veritabanı hatası: ' . $e->getMessage()
    ]);
}

