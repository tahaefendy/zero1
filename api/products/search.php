<?php
require __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

$q = sanitizeString($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$db = Database::getInstance();
$products = $db->fetchAll("
    SELECT id, name, slug, price, 
           (SELECT image_path FROM product_images WHERE product_id = products.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) as image
    FROM products 
    WHERE status = 'active' AND (name LIKE ? OR sku LIKE ?)
    LIMIT 5
", ["%$q%", "%$q%"]);

foreach ($products as &$product) {
    $product['url'] = url('product/' . $product['slug']);
    $product['image_url'] = imageUrl($product['image']);
    $product['price_formatted'] = money($product['price']);
}

echo json_encode($products);
