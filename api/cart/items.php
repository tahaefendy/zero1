<?php
/**
 * Sepet İçeriğini Getirme API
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

// Kullanıcı ID'si (giriş yapmışsa)
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// Sepet içeriğini çek
if ($userId) {
    // Giriş yapmış kullanıcı için
    $cartItems = $db->fetchAll(
        "SELECT 
            c.id as cart_id,
            c.product_id,
            c.quantity,
            c.attribute_id,
            p.name,
            p.slug,
            p.price,
            p.compare_price,
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('renk', 'color') LIMIT 1) as color,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('beden', 'size') LIMIT 1) as size
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC",
        [$userId]
    );
} else {
    // Misafir kullanıcı için
    $cartItems = $db->fetchAll(
        "SELECT 
            c.id as cart_id,
            c.product_id,
            c.quantity,
            c.attribute_id,
            p.name,
            p.slug,
            p.price,
            p.compare_price,
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('renk', 'color') LIMIT 1) as color,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('beden', 'size') LIMIT 1) as size
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ? AND c.user_id IS NULL
        ORDER BY c.created_at DESC",
        [$sessionId]
    );
}

// Toplam hesapla
$total = 0;
foreach ($cartItems as &$item) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $total += $item['subtotal'];
    // Görsel URL'ini düzenle
    $item['image_url'] = imageUrl($item['image'] ?? '');
}
unset($item);

echo json_encode([
    'success' => true,
    'items' => $cartItems,
    'total' => $total,
    'count' => count($cartItems)
]);

