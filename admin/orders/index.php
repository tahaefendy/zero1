<?php
/**
 * Sipariş Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Sipariş Yönetimi';
$currentPage = 'orders';

$db = Database::getInstance();

// Sayfalama
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filtreleme
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$where = [];
$params = [];

if ($status) {
    $where[] = "o.status = ?";
    $params[] = $status;
}

if ($search) {
    $where[] = "(o.order_number LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Toplam kayıt sayısı
$total = $db->fetch("
    SELECT COUNT(*) as count
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    $whereClause
", $params)['count'];

$totalPages = ceil($total / $perPage);

// Siparişleri getir
$orders = $db->fetchAll("
    SELECT o.*, u.first_name, u.last_name, u.email,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    $whereClause
    ORDER BY o.created_at DESC
    LIMIT ? OFFSET ?
", array_merge($params, [(int)$perPage, (int)$offset]));

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Siparişler</h1>
            <p class="page-description">Tüm siparişleri görüntüleyin ve yönetin</p>
        </div>
    </div>

    <!-- Filtreler -->
    <div class="filters-card">
        <form method="GET" action="" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Sipariş no, müşteri ara..." class="form-control">
            </div>
            <div class="filter-group">
                <select name="status" class="form-control">
                    <option value="">Tüm Durumlar</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Bekliyor</option>
                    <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>İşleniyor</option>
                    <option value="shipped" <?php echo $status === 'shipped' ? 'selected' : ''; ?>>Kargoda</option>
                    <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Teslim Edildi</option>
                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>İptal</option>
                    <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>İade</option>
                </select>
            </div>
            <div class="filter-group">
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Filtrele
                </button>
                <a href="<?php echo url('admin/orders'); ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Temizle
                </a>
            </div>
        </form>
    </div>

    <!-- Sipariş Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sipariş No</th>
                            <th>Müşteri</th>
                            <th>Ürün Sayısı</th>
                            <th>Tutar</th>
                            <th>Durum</th>
                            <th>Ödeme Durumu</th>
                            <th>Tarih</th>
                            <th width="150">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8" class="text-center">Sipariş bulunamadı</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong>#<?php echo e($order['order_number']); ?></strong></td>
                            <td>
                                <?php if ($order['user_id']): ?>
                                    <?php echo e($order['first_name'] . ' ' . $order['last_name']); ?><br>
                                    <small><?php echo e($order['email']); ?></small>
                                <?php else: ?>
                                    <?php echo e($order['guest_email']); ?><br>
                                    <small>Misafir</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $order['item_count']; ?></td>
                            <td><strong><?php echo money($order['total_amount']); ?></strong></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $order['status'] === 'pending' ? 'warning' : 
                                        ($order['status'] === 'delivered' ? 'success' : 
                                        ($order['status'] === 'cancelled' ? 'danger' : 'info')); 
                                ?>">
                                    <?php
                                    $statuses = [
                                        'pending' => 'Bekliyor',
                                        'processing' => 'İşleniyor',
                                        'shipped' => 'Kargoda',
                                        'delivered' => 'Teslim Edildi',
                                        'cancelled' => 'İptal',
                                        'refunded' => 'İade'
                                    ];
                                    echo e($statuses[$order['status']] ?? $order['status']);
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $order['payment_status'] === 'paid' ? 'success' : 
                                        ($order['payment_status'] === 'failed' ? 'danger' : 'warning'); 
                                ?>">
                                    <?php
                                    $payment_statuses = [
                                        'pending' => 'Bekliyor',
                                        'paid' => 'Ödendi',
                                        'failed' => 'Başarısız',
                                        'refunded' => 'İade Edildi'
                                    ];
                                    echo e($payment_statuses[$order['payment_status']] ?? $order['payment_status']);
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></td>
                            <td>
                                <a href="<?php echo url('admin/orders/view?id=' . $order['id']); ?>" class="btn-icon" title="Görüntüle">
                                    <i class="fas fa-eye"></i>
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
                <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_filter(['status' => $status, 'search' => $search])); ?>" class="pagination-btn">
                    <i class="fas fa-chevron-left"></i> Önceki
                </a>
                <?php endif; ?>
                
                <span class="pagination-info">
                    Sayfa <?php echo $page; ?> / <?php echo $totalPages; ?> (Toplam: <?php echo $total; ?>)
                </span>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_filter(['status' => $status, 'search' => $search])); ?>" class="pagination-btn">
                    Sonraki <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

