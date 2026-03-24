<?php
/**
 * Kategori Sıralama Güncelle
 */
require __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
    exit;
}

$category_orders_json = isset($_POST['category_orders']) ? $_POST['category_orders'] : '';
$category_orders = json_decode($category_orders_json, true);

if (empty($category_orders) || !is_array($category_orders)) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz veri']);
    exit;
}

$db = Database::getInstance();

try {
    $db->beginTransaction();
    
    foreach ($category_orders as $index => $category_id) {
        $category_id = (int)$category_id;
        $sort_order = $index + 1; // 1'den başlayarak sıralama
        
        $db->query("UPDATE categories SET sort_order = ? WHERE id = ?", [$sort_order, $category_id]);
    }
    
    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Sıralama başarıyla güncellendi.']);
} catch (Exception $e) {
    $db->rollback();
    echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
}

