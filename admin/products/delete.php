<?php
/**
 * Ürün Sil
 */
require __DIR__ . '/../includes/auth.php';

$product_id = $_GET['id'] ?? 0;
if (!$product_id) {
    setFlashMessage('error', 'Ürün bulunamadı.');
    redirect('admin/products');
}

$db = Database::getInstance();

$product = $db->fetch("SELECT * FROM products WHERE id = ?", [$product_id]);
if (!$product) {
    setFlashMessage('error', 'Ürün bulunamadı.');
    redirect('admin/products');
}

try {
    $db->beginTransaction();

    // Görselleri sil
    $images = $db->fetchAll("SELECT image_path FROM product_images WHERE product_id = ?", [$product_id]);
    foreach ($images as $img) {
        $file_path = __DIR__ . '/../../public/uploads/' . $img['image_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    // Ürünü sil (CASCADE ile ilişkili kayıtlar da silinir)
    $db->query("DELETE FROM products WHERE id = ?", [$product_id]);

    $db->commit();
    setFlashMessage('success', 'Ürün başarıyla silindi.');
} catch (Exception $e) {
    $db->rollback();
    setFlashMessage('error', 'Ürün silinirken bir hata oluştu: ' . $e->getMessage());
}

redirect('admin/products');

