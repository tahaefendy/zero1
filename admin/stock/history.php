<?php
/**
 * Stok Geçmişi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Stok Geçmişi';
$currentPage = 'stock';

$db = Database::getInstance();

$product_id = $_GET['product_id'] ?? 0;
if (!$product_id) {
    redirect('admin/stock');
}

$product = $db->fetch("SELECT * FROM products WHERE id = ?", [$product_id]);
if (!$product) {
    redirect('admin/stock');
}

// Stok hareketleri
$movements = $db->fetchAll("
    SELECT sm.*, u.first_name, u.last_name
    FROM stock_movements sm
    LEFT JOIN users u ON sm.created_by = u.id
    WHERE sm.product_id = ?
    ORDER BY sm.created_at DESC
    LIMIT 100
", [$product_id]);

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Stok Geçmişi</h1>
            <p class="page-description"><?php echo e($product['name']); ?></p>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/stock'); ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Geri Dön
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tarih</th>
                            <th>İşlem Tipi</th>
                            <th>Miktar</th>
                            <th>Önceki Stok</th>
                            <th>Yeni Stok</th>
                            <th>Neden</th>
                            <th>İşlemi Yapan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($movements)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Stok hareketi bulunamadı</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($movements as $movement): ?>
                        <tr>
                            <td><?php echo date('d.m.Y H:i', strtotime($movement['created_at'])); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $movement['movement_type'] === 'in' ? 'success' : 
                                        ($movement['movement_type'] === 'out' ? 'danger' : 'warning'); 
                                ?>">
                                    <?php
                                    $types = [
                                        'in' => 'Giriş',
                                        'out' => 'Çıkış',
                                        'adjustment' => 'Düzeltme'
                                    ];
                                    echo e($types[$movement['movement_type']] ?? $movement['movement_type']);
                                    ?>
                                </span>
                            </td>
                            <td><?php echo $movement['quantity']; ?></td>
                            <td><?php echo $movement['previous_stock']; ?></td>
                            <td><strong><?php echo $movement['new_stock']; ?></strong></td>
                            <td><?php echo e($movement['reason'] ?: '-'); ?></td>
                            <td><?php echo e($movement['first_name'] . ' ' . $movement['last_name']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

