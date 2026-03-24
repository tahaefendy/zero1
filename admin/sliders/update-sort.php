<?php
/**
 * Slider Sıralama Güncelle
 */
require __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
    exit;
}

$slider_id = isset($_POST['slider_id']) ? (int)$_POST['slider_id'] : 0;
$sort_order = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;

if (!$slider_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz slider ID']);
    exit;
}

$db = Database::getInstance();

try {
    $db->query("UPDATE sliders SET sort_order = ? WHERE id = ?", [$sort_order, $slider_id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

