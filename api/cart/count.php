<?php
/**
 * Sepet Sayısı ve Toplam Fiyat API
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

// Sepet bilgilerini çek
if ($userId) {
    // Giriş yapmış kullanıcı için
    $cartData = $db->fetch(
        "SELECT 
            COUNT(*) as count,
            COALESCE(SUM(c.quantity * p.price), 0) as total
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?",
        [$userId]
    );
} else {
    // Misafir kullanıcı için
    $cartData = $db->fetch(
        "SELECT 
            COUNT(*) as count,
            COALESCE(SUM(c.quantity * p.price), 0) as total
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ? AND c.user_id IS NULL",
        [$sessionId]
    );
}

echo json_encode([
    'success' => true,
    'count' => (int)($cartData['count'] ?? 0),
    'total' => (float)($cartData['total'] ?? 0)
]);

