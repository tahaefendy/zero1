<?php
/**
 * Admin Dashboard
 */
require __DIR__ . '/includes/auth.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

$db = Database::getInstance();

// İstatistikler
$stats = [
    'total_products' => $db->fetch("SELECT COUNT(*) as count FROM products")['count'],
    'active_products' => $db->fetch("SELECT COUNT(*) as count FROM products WHERE status = 'active'")['count'],
    'total_orders' => $db->fetch("SELECT COUNT(*) as count FROM orders")['count'],
    'pending_orders' => $db->fetch("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")['count'],
    'total_users' => $db->fetch("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")['count'],
    'total_revenue' => $db->fetch("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE payment_status = 'paid'")['total'],
    'low_stock' => $db->fetch("SELECT COUNT(*) as count FROM products WHERE stock_quantity < 10 AND status = 'active'")['count'],
    'new_messages' => $db->fetch("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'new'")['count'] ?? 0,
];

// Son siparişler
$recent_orders = $db->fetchAll("
    SELECT o.*, u.first_name, u.last_name, u.email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 10
");

// Son eklenen ürünler
$recent_products = $db->fetchAll("
    SELECT p.*, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.created_at DESC
    LIMIT 10
");

// Düşük stoklu ürünler
$low_stock_products = $db->fetchAll("
    SELECT p.*, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.stock_quantity < 10 AND p.status = 'active'
    ORDER BY p.stock_quantity ASC
    LIMIT 10
");

// Günlük Satış Verileri (Son 7 Gün)
$daily_sales = $db->fetchAll("
    SELECT DATE(created_at) as date, SUM(total_amount) as total
    FROM orders 
    WHERE payment_status = 'paid' 
    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");

$chart_labels = [];
$chart_data = [];
$today = new DateTime();
for ($i = 6; $i >= 0; $i--) {
    $date = (clone $today)->modify("-$i days")->format('Y-m-d');
    $chart_labels[] = (clone $today)->modify("-$i days")->format('d M');
    $val = 0;
    foreach ($daily_sales as $sale) {
        if ($sale['date'] === $date) {
            $val = $sale['total'];
            break;
        }
    }
    $chart_data[] = $val;
}

include __DIR__ . '/includes/header.php';
?>

<div class="dashboard">
    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_products']); ?></h3>
                <p>Toplam Ürün</p>
                <span class="stat-badge"><?php echo $stats['active_products']; ?> aktif</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_orders']); ?></h3>
                <p>Toplam Sipariş</p>
                <span class="stat-badge warning"><?php echo $stats['pending_orders']; ?> bekliyor</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_users']); ?></h3>
                <p>Toplam Kullanıcı</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-lira-sign"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo money($stats['total_revenue']); ?></h3>
                <p>Toplam Gelir</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['low_stock']); ?></h3>
                <p>Düşük Stok</p>
                <a href="<?php echo url('admin/stock'); ?>" class="stat-link">Görüntüle</a>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon teal">
                <i class="fas fa-envelope"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['new_messages']); ?></h3>
                <p>Yeni Mesajlar</p>
                <a href="<?php echo url('admin/pages?tab=messages'); ?>" class="stat-link">Görüntüle</a>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="dashboard-grid" style="margin-top: 20px;">
        <div class="dashboard-card">
            <div class="card-header">
                <h2>Son 7 Günlük Satış Trendi</h2>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Günlük Satış (₺)',
                    data: <?php echo json_encode($chart_data); ?>,
                    borderColor: '#CC3636',
                    backgroundColor: 'rgba(204, 54, 54, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    });
    </script>

    <!-- Content Grid -->
    <div class="dashboard-grid">
        <!-- Son Siparişler -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2>Son Siparişler</h2>
                <a href="<?php echo url('admin/orders'); ?>" class="btn-link">Tümünü Gör</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Sipariş No</th>
                                <th>Müşteri</th>
                                <th>Tutar</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_orders)): ?>
                            <tr>
                                <td colspan="6" class="text-center">Henüz sipariş bulunmuyor</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>#<?php echo e($order['order_number']); ?></td>
                                <td>
                                    <?php if ($order['user_id']): ?>
                                        <?php echo e($order['first_name'] . ' ' . $order['last_name']); ?>
                                    <?php else: ?>
                                        <?php echo e($order['guest_email']); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo money($order['total_amount']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $order['status'] === 'pending' ? 'warning' : ($order['status'] === 'delivered' ? 'success' : 'info'); ?>">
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
            </div>
        </div>

        <!-- Düşük Stoklu Ürünler -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2>Düşük Stoklu Ürünler</h2>
                <a href="<?php echo url('admin/stock'); ?>" class="btn-link">Stok Yönetimi</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Ürün Adı</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($low_stock_products)): ?>
                            <tr>
                                <td colspan="4" class="text-center">Düşük stoklu ürün bulunmuyor</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($low_stock_products as $product): ?>
                            <tr>
                                <td><?php echo e($product['name']); ?></td>
                                <td><?php echo e($product['category_name']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $product['stock_quantity'] < 5 ? 'danger' : 'warning'; ?>">
                                        <?php echo $product['stock_quantity']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?php echo url('admin/products/edit?id=' . $product['id']); ?>" class="btn-icon" title="Düzenle">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

