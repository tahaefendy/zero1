<?php
/**
 * Stok Güncelle
 */
require __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/stock');
}

$product_id = $_POST['product_id'] ?? 0;
$movement_type = $_POST['movement_type'] ?? 'in';
$quantity = (int)($_POST['quantity'] ?? 0);
$reason = trim($_POST['reason'] ?? '');

if (!$product_id || $quantity <= 0) {
    setFlashMessage('error', 'Geçersiz işlem.');
    redirect('admin/stock');
}

$db = Database::getInstance();

$product = $db->fetch("SELECT * FROM products WHERE id = ?", [$product_id]);
if (!$product) {
    setFlashMessage('error', 'Ürün bulunamadı.');
    redirect('admin/stock');
}

try {
    $db->beginTransaction();

    $previous_stock = $product['stock_quantity'];
    
    // Yeni stok hesapla
    if ($movement_type === 'in') {
        $new_stock = $previous_stock + $quantity;
    } elseif ($movement_type === 'out') {
        $new_stock = max(0, $previous_stock - $quantity);
    } else { // adjustment
        $new_stock = $quantity;
    }

    // Stoku güncelle
    $db->query("UPDATE products SET stock_quantity = ? WHERE id = ?", [$new_stock, $product_id]);

    // Stok hareketi kaydı
    $db->query("
        INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reason, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ", [
        $product_id,
        $movement_type,
        $quantity,
        $previous_stock,
        $new_stock,
        $reason ?: null,
        $_SESSION['user_id']
    ]);

    // Stok durumunu güncelle
    $status = 'active';
    if ($new_stock <= 0) {
        $status = 'out_of_stock';
    }
    $db->query("UPDATE products SET status = ? WHERE id = ?", [$status, $product_id]);

    $db->commit();
    
    $messages = [
        'in' => 'Stok girişi yapıldı.',
        'out' => 'Stok çıkışı yapıldı.',
        'adjustment' => 'Stok düzeltildi.'
    ];
    setFlashMessage('success', $messages[$movement_type] ?? 'Stok güncellendi.');
} catch (Exception $e) {
    $db->rollback();
    setFlashMessage('error', 'Stok güncellenirken bir hata oluştu: ' . $e->getMessage());
}

redirect('admin/stock');

