<?php
require __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

// Giriş kontrolü
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Yorum yapmak için giriş yapmalısınız.']);
    exit;
}

// POST kontrolü
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu.']);
    exit;
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// POST verilerini al
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : null;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
$isAnonymous = isset($_POST['is_anonymous']) && $_POST['is_anonymous'] == '1' ? 1 : 0;

// Validasyon
if ($productId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Geçersiz ürün ID.']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Yıldız puanı 1-5 arasında olmalıdır.']);
    exit;
}

if (empty($comment)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Yorum alanı boş bırakılamaz.']);
    exit;
}

// Ürün kontrolü
$product = $db->fetch("SELECT id FROM products WHERE id = ? AND status = 'active'", [$productId]);
if (!$product) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı.']);
    exit;
}

// Sipariş kontrolü (eğer order_id varsa)
if ($orderId) {
    $order = $db->fetch(
        "SELECT id, status, user_id FROM orders WHERE id = ? AND user_id = ?",
        [$orderId, $userId]
    );
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Sipariş bulunamadı.']);
        exit;
    }
    
    // Siparişin teslim edilmiş olması gerekiyor
    if ($order['status'] !== 'delivered') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Sadece teslim edilmiş siparişler için yorum yapabilirsiniz.']);
        exit;
    }
    
    // Bu siparişte bu ürün var mı kontrol et
    $orderItem = $db->fetch(
        "SELECT id FROM order_items WHERE order_id = ? AND product_id = ?",
        [$orderId, $productId]
    );
    
    if (!$orderItem) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Bu ürün bu siparişte bulunmuyor.']);
        exit;
    }
}

// Daha önce bu ürün için yorum yapılmış mı kontrol et (aynı sipariş için)
$existingReview = null;
if ($orderId) {
    $existingReview = $db->fetch(
        "SELECT id FROM reviews WHERE user_id = ? AND product_id = ? AND order_id = ?",
        [$userId, $productId, $orderId]
    );
} else {
    // Sipariş ID yoksa, kullanıcının bu ürün için yorumu var mı kontrol et
    $existingReview = $db->fetch(
        "SELECT id FROM reviews WHERE user_id = ? AND product_id = ?",
        [$userId, $productId]
    );
}

if ($existingReview) {
    // Mevcut yorumu güncelle
    $db->query(
        "UPDATE reviews SET rating = ?, title = ?, comment = ?, is_anonymous = ?, status = 'pending', updated_at = NOW() WHERE id = ?",
        [$rating, $title, $comment, $isAnonymous, $existingReview['id']]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Yorumunuz güncellendi. Onaylandıktan sonra görünecektir.',
        'review_id' => $existingReview['id']
    ]);
} else {
    // Yeni yorum ekle
    $db->query(
        "INSERT INTO reviews (product_id, user_id, order_id, rating, title, comment, is_anonymous, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')",
        [$productId, $userId, $orderId, $rating, $title, $comment, $isAnonymous]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Yorumunuz başarıyla gönderildi. Onaylandıktan sonra görünecektir.',
        'review_id' => $db->lastInsertId()
    ]);
}

