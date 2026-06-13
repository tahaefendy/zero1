<?php
/**
 * Favori Ekleme/Çıkarma API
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
        'success' => false,
        'message' => 'Favorilere eklemek için giriş yapmanız gerekmektedir',
        'requires_login' => true
    ]);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// POST verilerini al
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['product_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Ürün ID gereklidir'
    ]);
    exit;
}

$productId = (int)$input['product_id'];

if ($productId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz ürün ID'
    ]);
    exit;
}

try {
    // Ürünün var olup olmadığını kontrol et
    $product = $db->fetch(
        "SELECT id, name, status FROM products WHERE id = ? AND status = 'active'",
        [$productId]
    );

    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Ürün bulunamadı veya aktif değil'
        ]);
        exit;
    }

    // Favoride var mı kontrol et
    $existingWishlist = $db->fetch(
        "SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?",
        [$userId, $productId]
    );

    if ($existingWishlist) {
        // Favoriden çıkar
        $db->query(
            "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?",
            [$userId, $productId]
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Ürün favorilerden çıkarıldı',
            'is_favorite' => false
        ]);
    } else {
        // Favoriye ekle
        $db->query(
            "INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)",
            [$userId, $productId]
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Ürün favorilere eklendi',
            'is_favorite' => true
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Veritabanı hatası: ' . $e->getMessage()
    ]);
}

