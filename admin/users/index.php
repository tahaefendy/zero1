<?php
/**
 * Kullanıcı Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Kullanıcı Yönetimi';
$currentPage = 'users';

$db = Database::getInstance();

// Sayfalama
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Arama ve filtreleme
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';

$where = ['role != "admin"']; // Admin kullanıcıları gösterme
$params = [];

if ($search) {
    $where[] = "(email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($role) {
    $where[] = "role = ?";
    $params[] = $role;
}

if ($status) {
    $where[] = "status = ?";
    $params[] = $status;
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

// Toplam kayıt sayısı
$total = $db->fetch("
    SELECT COUNT(*) as count
    FROM users
    $whereClause
", $params)['count'];

$totalPages = ceil($total / $perPage);

// Kullanıcıları getir
$users = $db->fetchAll("
    SELECT u.*,
           (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count
    FROM users u
    $whereClause
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
", array_merge($params, [(int)$perPage, (int)$offset]));

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Kullanıcılar</h1>
            <p class="page-description">Tüm kullanıcıları görüntüleyin ve yönetin</p>
        </div>
    </div>

    <!-- Filtreler -->
    <div class="filters-card">
        <form method="GET" action="" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="E-posta, ad, soyad ara..." class="form-control">
            </div>
            <div class="filter-group">
                <select name="role" class="form-control">
                    <option value="">Tüm Roller</option>
                    <option value="customer" <?php echo $role === 'customer' ? 'selected' : ''; ?>>Müşteri</option>
                </select>
            </div>
            <div class="filter-group">
                <select name="status" class="form-control">
                    <option value="">Tüm Durumlar</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                    <option value="banned" <?php echo $status === 'banned' ? 'selected' : ''; ?>>Yasaklı</option>
                </select>
            </div>
            <div class="filter-group">
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Filtrele
                </button>
                <a href="<?php echo url('admin/users'); ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Temizle
                </a>
            </div>
        </form>
    </div>

    <!-- Kullanıcı Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ad Soyad</th>
                            <th>E-posta</th>
                            <th>Telefon</th>
                            <th>Sipariş Sayısı</th>
                            <th>Durum</th>
                            <th>Kayıt Tarihi</th>
                            <th width="150">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Kullanıcı bulunamadı</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?php echo e($user['first_name'] . ' ' . $user['last_name']); ?></strong></td>
                            <td><?php echo e($user['email']); ?></td>
                            <td><?php echo e($user['phone'] ?: '-'); ?></td>
                            <td><?php echo $user['order_count']; ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $user['status'] === 'active' ? 'success' : 
                                        ($user['status'] === 'banned' ? 'danger' : 'secondary'); 
                                ?>">
                                    <?php
                                    $statuses = [
                                        'active' => 'Aktif',
                                        'inactive' => 'Pasif',
                                        'banned' => 'Yasaklı'
                                    ];
                                    echo e($statuses[$user['status']] ?? $user['status']);
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <a href="<?php echo url('admin/users/edit?id=' . $user['id']); ?>" class="btn-icon" title="Düzenle">
                                    <i class="fas fa-edit"></i>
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
                <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_filter(['search' => $search, 'role' => $role, 'status' => $status])); ?>" class="pagination-btn">
                    <i class="fas fa-chevron-left"></i> Önceki
                </a>
                <?php endif; ?>
                
                <span class="pagination-info">
                    Sayfa <?php echo $page; ?> / <?php echo $totalPages; ?> (Toplam: <?php echo $total; ?>)
                </span>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_filter(['search' => $search, 'role' => $role, 'status' => $status])); ?>" class="pagination-btn">
                    Sonraki <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

