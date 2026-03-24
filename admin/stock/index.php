<?php
/**
 * Stok Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Stok Yönetimi';
$currentPage = 'stock';

$db = Database::getInstance();

// Sayfalama
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Arama ve filtreleme
$search = $_GET['search'] ?? '';
$low_stock = isset($_GET['low_stock']) ? 1 : 0;

$where = [];
$params = [];

if ($search) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($low_stock) {
    $where[] = "p.stock_quantity < 10";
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
    SELECT p.*, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $whereClause
    ORDER BY p.stock_quantity ASC, p.name
    LIMIT ? OFFSET ?
", array_merge($params, [(int)$perPage, (int)$offset]));

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Stok Yönetimi</h1>
            <p class="page-description">Ürün stoklarını görüntüleyin ve güncelleyin</p>
        </div>
    </div>

    <!-- Filtreler -->
    <div class="filters-card">
        <form method="GET" action="" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Ürün adı veya SKU ara..." class="form-control">
            </div>
            <div class="filter-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="low_stock" value="1" <?php echo $low_stock ? 'checked' : ''; ?>>
                    <span>Sadece düşük stoklu ürünler</span>
                </label>
            </div>
            <div class="filter-group">
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Filtrele
                </button>
                <a href="<?php echo url('admin/stock'); ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Temizle
                </a>
            </div>
        </form>
    </div>

    <!-- Stok Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ürün Adı</th>
                            <th>SKU</th>
                            <th>Kategori</th>
                            <th>Mevcut Stok</th>
                            <th width="200">Stok İşlemi</th>
                            <th width="150">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="text-center">Ürün bulunamadı</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><strong><?php echo e($product['name']); ?></strong></td>
                            <td><?php echo e($product['sku'] ?: '-'); ?></td>
                            <td><?php echo e($product['category_name']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $product['stock_quantity'] < 10 ? 'danger' : ($product['stock_quantity'] < 50 ? 'warning' : 'success'); ?>">
                                    <?php echo $product['stock_quantity']; ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="<?php echo url('admin/stock/update'); ?>" class="stock-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <div class="stock-input-group">
                                        <select name="movement_type" class="form-control form-control-sm">
                                            <option value="in">Giriş</option>
                                            <option value="out">Çıkış</option>
                                            <option value="adjustment">Düzeltme</option>
                                        </select>
                                        <input type="number" name="quantity" min="1" value="1" class="form-control form-control-sm" required>
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </div>
                                </form>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/products/edit?id=' . $product['id']); ?>" class="btn-icon" title="Düzenle">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?php echo url('admin/stock/history?product_id=' . $product['id']); ?>" class="btn-icon" title="Stok Geçmişi">
                                    <i class="fas fa-history"></i>
                                </a>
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
                <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_filter(['search' => $search, 'low_stock' => $low_stock])); ?>" class="pagination-btn">
                    <i class="fas fa-chevron-left"></i> Önceki
                </a>
                <?php endif; ?>
                
                <span class="pagination-info">
                    Sayfa <?php echo $page; ?> / <?php echo $totalPages; ?> (Toplam: <?php echo $total; ?>)
                </span>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_filter(['search' => $search, 'low_stock' => $low_stock])); ?>" class="pagination-btn">
                    Sonraki <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

