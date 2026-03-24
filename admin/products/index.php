<?php
/**
 * Ürün Listesi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Ürün Yönetimi';
$currentPage = 'products';

$db = Database::getInstance();

// Sayfalama
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Arama ve filtreleme
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($search) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_id) {
    $where[] = "p.category_id = ?";
    $params[] = $category_id;
}

if ($status) {
    $where[] = "p.status = ?";
    $params[] = $status;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Toplam kayıt sayısı
$total = $db->fetch("
    SELECT COUNT(*) as count
    FROM products p
    $whereClause
", $params)['count'];

$totalPages = ceil($total / $perPage);

// Ürünleri getir
$products = $db->fetchAll("
    SELECT p.*, c.name as category_name,
           (SELECT image_path FROM product_images 
            WHERE product_id = p.id 
            ORDER BY 
              CASE WHEN color IS NULL OR color = '' THEN 0 ELSE 1 END,
              is_primary DESC, 
              sort_order ASC, 
              id ASC 
            LIMIT 1) as primary_image
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $whereClause
    ORDER BY p.created_at DESC
    LIMIT ? OFFSET ?
", array_merge($params, [(int)$perPage, (int)$offset]));

// Kategoriler (filtre için)
$categories = $db->fetchAll("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name");

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Ürünler</h1>
            <p class="page-description">Tüm ürünleri görüntüleyin ve yönetin</p>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/products/add'); ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Yeni Ürün Ekle
            </a>
        </div>
    </div>

    <!-- Filtreler -->
    <div class="filters-card">
        <form method="GET" action="" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Ürün adı veya SKU ara..." class="form-control">
            </div>
            <div class="filter-group">
                <select name="category_id" class="form-control">
                    <option value="">Tüm Kategoriler</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo e($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <select name="status" class="form-control">
                    <option value="">Tüm Durumlar</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                    <option value="out_of_stock" <?php echo $status === 'out_of_stock' ? 'selected' : ''; ?>>Stokta Yok</option>
                </select>
            </div>
            <div class="filter-group">
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Filtrele
                </button>
                <a href="<?php echo url('admin/products'); ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Temizle
                </a>
            </div>
        </form>
    </div>

    <!-- Ürün Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="80">Görsel</th>
                            <th>Ürün Adı</th>
                            <th>SKU</th>
                            <th>Kategori</th>
                            <th>Fiyat</th>
                            <th>Stok</th>
                            <th>Durum</th>
                            <th width="150">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" class="text-center">Ürün bulunamadı</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <img src="<?php echo imageUrl($product['primary_image']); ?>" alt="" class="product-thumb">
                            </td>
                            <td>
                                <strong><?php echo e($product['name']); ?></strong>
                                <?php if ($product['featured']): ?>
                                <span class="badge badge-info">Öne Çıkan</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($product['sku'] ?: '-'); ?></td>
                            <td><?php echo e($product['category_name']); ?></td>
                            <td><?php echo money($product['price']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $product['stock_quantity'] < 10 ? 'danger' : 'success'; ?>">
                                    <?php echo $product['stock_quantity']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $product['status'] === 'active' ? 'success' : ($product['status'] === 'out_of_stock' ? 'danger' : 'secondary'); ?>">
                                    <?php
                                    $statuses = [
                                        'active' => 'Aktif',
                                        'inactive' => 'Pasif',
                                        'out_of_stock' => 'Stokta Yok'
                                    ];
                                    echo e($statuses[$product['status']] ?? $product['status']);
                                    ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="<?php echo url('admin/products/edit?id=' . $product['id']); ?>" class="btn-icon" title="Düzenle">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?php echo url('product?slug=' . $product['slug']); ?>" target="_blank" class="btn-icon" title="Görüntüle">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?php echo url('admin/products/delete?id=' . $product['id']); ?>" 
                                       class="btn-icon btn-danger" 
                                       title="Sil"
                                       onclick="return confirm('Bu ürünü silmek istediğinize emin misiniz?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Sayfalama -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_filter(['search' => $search, 'category_id' => $category_id, 'status' => $status])); ?>" class="pagination-btn">
                    <i class="fas fa-chevron-left"></i> Önceki
                </a>
                <?php endif; ?>
                
                <span class="pagination-info">
                    Sayfa <?php echo $page; ?> / <?php echo $totalPages; ?> (Toplam: <?php echo $total; ?>)
                </span>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_filter(['search' => $search, 'category_id' => $category_id, 'status' => $status])); ?>" class="pagination-btn">
                    Sonraki <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

