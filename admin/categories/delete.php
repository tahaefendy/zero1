<?php
/**
 * Kategori Sil
 */
require __DIR__ . '/../includes/auth.php';

$category_id = $_GET['id'] ?? 0;
if (!$category_id) {
    setFlashMessage('error', 'Kategori bulunamadı.');
    redirect('admin/categories');
}

$db = Database::getInstance();

$category = $db->fetch("SELECT * FROM categories WHERE id = ?", [$category_id]);
if (!$category) {
    setFlashMessage('error', 'Kategori bulunamadı.');
    redirect('admin/categories');
}

// Alt kategori kontrolü
$children = $db->fetchAll("SELECT COUNT(*) as count FROM categories WHERE parent_id = ?", [$category_id]);
if ($children[0]['count'] > 0) {
    setFlashMessage('error', 'Bu kategorinin alt kategorileri var. Önce alt kategorileri silin.');
    redirect('admin/categories');
}

// Ürün kontrolü
$products = $db->fetchAll("SELECT COUNT(*) as count FROM products WHERE category_id = ?", [$category_id]);
if ($products[0]['count'] > 0) {
    setFlashMessage('error', 'Bu kategoride ürünler var. Önce ürünleri başka kategoriye taşıyın.');
    redirect('admin/categories');
}

try {
    $db->query("DELETE FROM categories WHERE id = ?", [$category_id]);
    setFlashMessage('success', 'Kategori başarıyla silindi.');
} catch (Exception $e) {
    setFlashMessage('error', 'Kategori silinirken bir hata oluştu: ' . $e->getMessage());
}

redirect('admin/categories');

