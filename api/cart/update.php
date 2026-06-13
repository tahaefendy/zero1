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

// Sepet toplamlarını yeniden hesapla
if ($userId) {
    $cartItems = $db->fetchAll(
        "SELECT c.id, c.quantity, p.price, p.compare_price 
         FROM cart c
         INNER JOIN products p ON c.product_id = p.id
         WHERE c.user_id = ?",
        [$userId]
    );
} else {
    $cartItems = $db->fetchAll(
        "SELECT c.id, c.quantity, p.price, p.compare_price 
         FROM cart c
         INNER JOIN products p ON c.product_id = p.id
         WHERE c.session_id = ? AND c.user_id IS NULL",
        [$sessionId]
    );
}

$subtotal = 0;
$originalSubtotal = 0;
$updatedItemSubtotal = 0;

foreach ($cartItems as $item) {
    $itemSubtotal = $item['price'] * $item['quantity'];
    $subtotal += $itemSubtotal;
    
    if ($item['id'] === $cartId) {
        $updatedItemSubtotal = $itemSubtotal;
    }
    
    $originalPrice = $item['compare_price'] && $item['compare_price'] > $item['price'] 
        ? $item['compare_price'] 
        : $item['price'];
    $originalSubtotal += $originalPrice * $item['quantity'];
}

$freeShippingThreshold = (float)getSetting('free_shipping_threshold', 2000);
$remainingForFreeShipping = max(0, $freeShippingThreshold - $subtotal);

$shippingCost = (float)getSetting('shipping_cost', 99.99);
if ($subtotal >= $freeShippingThreshold) {
    $shippingCost = 0;
}

$couponDiscount = 0;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;

if ($appliedCoupon) {
    if ($subtotal >= $appliedCoupon['min_purchase']) {
        if ($appliedCoupon['type'] === 'percentage') {
            $couponDiscount = ($subtotal * $appliedCoupon['value']) / 100;
        } else {
            $couponDiscount = $appliedCoupon['value'];
        }
        $couponDiscount = min($couponDiscount, $subtotal);
    } else {
        unset($_SESSION['applied_coupon']);
        $appliedCoupon = null;
    }
}

$total = ($subtotal - $couponDiscount) + $shippingCost;
$cartCount = count($cartItems);

// Format money values helper for JSON
function formatJsonMoney($amount) {
    return '₺' . number_format($amount, 2, ',', '.');
}

echo json_encode([
    'success' => true,
    'message' => 'Miktar güncellendi',
    'totals' => [
        'item_subtotal' => formatJsonMoney($updatedItemSubtotal),
        'subtotal' => formatJsonMoney($subtotal),
        'original_subtotal' => formatJsonMoney($originalSubtotal),
        'shipping_cost' => $shippingCost > 0 ? formatJsonMoney($shippingCost) : 'Ücretsiz',
        'coupon_discount' => formatJsonMoney($couponDiscount),
        'has_coupon' => $appliedCoupon ? true : false,
        'coupon_code' => $appliedCoupon ? $appliedCoupon['code'] : '',
        'total' => formatJsonMoney($total),
        'cart_count' => $cartCount,
        'remaining_free_shipping' => formatJsonMoney($remainingForFreeShipping),
        'has_free_shipping' => $subtotal >= $freeShippingThreshold
    ]
]);


