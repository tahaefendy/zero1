<?php
/**
 * Yorum Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Yorum Yönetimi';
$currentPage = 'reviews';

$db = Database::getInstance();

// Durum güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $reviewId = (int)($_POST['review_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    
    if ($reviewId > 0 && in_array($action, ['approve', 'reject', 'delete'])) {
        try {
            if ($action === 'delete') {
                $db->query("DELETE FROM reviews WHERE id = ?", [$reviewId]);
                setFlashMessage('success', 'Yorum başarıyla silindi.');
            } else {
                $status = $action === 'approve' ? 'approved' : 'rejected';
                $db->query("UPDATE reviews SET status = ? WHERE id = ?", [$status, $reviewId]);
                setFlashMessage('success', $action === 'approve' ? 'Yorum başarıyla onaylandı.' : 'Yorum reddedildi.');
            }
            redirect('admin/reviews');
        } catch (Exception $e) {
            setFlashMessage('error', 'Bir hata oluştu: ' . $e->getMessage());
        }
    }
}

// Toplu işlem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $bulkAction = $_POST['bulk_action'] ?? '';
    $reviewIds = $_POST['review_ids'] ?? [];
    
    if (!empty($reviewIds) && in_array($bulkAction, ['approve', 'reject', 'delete'])) {
        try {
            // Güvenlik: Tüm ID'leri integer'a cast et
            $reviewIds = array_map('intval', $reviewIds);
            $reviewIds = array_filter($reviewIds, function($id) { return $id > 0; });
            
            if (empty($reviewIds)) {
                setFlashMessage('error', 'Geçersiz yorum ID\'leri.');
                redirect('admin/reviews');
            }
            
            $placeholders = implode(',', array_fill(0, count($reviewIds), '?'));
            
            if ($bulkAction === 'delete') {
                $db->query("DELETE FROM reviews WHERE id IN ($placeholders)", $reviewIds);
                setFlashMessage('success', count($reviewIds) . ' yorum başarıyla silindi.');
            } else {
                $status = $bulkAction === 'approve' ? 'approved' : 'rejected';
                $db->query("UPDATE reviews SET status = ? WHERE id IN ($placeholders)", array_merge([$status], $reviewIds));
                setFlashMessage('success', count($reviewIds) . ' yorum başarıyla güncellendi.');
            }
            redirect('admin/reviews');
        } catch (Exception $e) {
            setFlashMessage('error', 'Bir hata oluştu: ' . $e->getMessage());
        }
    }
}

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
    $where[] = "r.status = ?";
    $params[] = $status;
}

if ($search) {
    $where[] = "(p.name LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR r.comment LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Toplam kayıt sayısı
$total = $db->fetch("
    SELECT COUNT(*) as count
    FROM reviews r
    LEFT JOIN products p ON r.product_id = p.id
    LEFT JOIN users u ON r.user_id = u.id
    $whereClause
", $params)['count'];

$totalPages = ceil($total / $perPage);

// Yorumları getir
$reviews = $db->fetchAll("
    SELECT r.*, 
           p.name as product_name, p.slug as product_slug,
           u.first_name, u.last_name, u.email,
           (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as product_image
    FROM reviews r
    LEFT JOIN products p ON r.product_id = p.id
    LEFT JOIN users u ON r.user_id = u.id
    $whereClause
    ORDER BY r.created_at DESC
    LIMIT ? OFFSET ?
", array_merge($params, [(int)$perPage, (int)$offset]));

// İstatistikler
$statsData = $db->fetch("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM reviews
");
$stats = [
    'total' => (int)($statsData['total'] ?? 0),
    'pending' => (int)($statsData['pending'] ?? 0),
    'approved' => (int)($statsData['approved'] ?? 0),
    'rejected' => (int)($statsData['rejected'] ?? 0)
];


include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Yorumlar</h1>
            <p class="page-description">Ürün yorumlarını görüntüleyin, onaylayın veya reddedin</p>
        </div>
    </div>

    <!-- İstatistikler -->
    <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 30px;">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);">
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Toplam Yorum</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Onay Bekleyen</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $stats['approved']; ?></div>
                <div class="stat-label">Onaylanan</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $stats['rejected']; ?></div>
                <div class="stat-label">Reddedilen</div>
            </div>
        </div>
    </div>

    <!-- Filtreler -->
    <div class="filters-card">
        <form method="GET" action="" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Ürün, kullanıcı veya yorum ara..." class="form-control">
            </div>
            <div class="filter-group">
                <select name="status" class="form-control">
                    <option value="">Tüm Durumlar</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Onay Bekleyen</option>
                    <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Onaylanan</option>
                    <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Reddedilen</option>
                </select>
            </div>
            <div class="filter-group">
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Filtrele
                </button>
                <a href="<?php echo url('admin/reviews'); ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Temizle
                </a>
            </div>
        </form>
    </div>

    <!-- Toplu İşlem -->
    <form method="POST" action="" id="bulkForm" style="margin-bottom: 20px;">
        <div class="bulk-actions" style="display: flex; gap: 10px; align-items: center;">
            <select name="bulk_action" class="form-control" style="width: 200px;" required>
                <option value="">Toplu İşlem Seçin</option>
                <option value="approve">Onayla</option>
                <option value="reject">Reddet</option>
                <option value="delete">Sil</option>
            </select>
            <button type="submit" class="btn btn-secondary" onclick="return confirm('Seçili yorumlara işlem yapmak istediğinize emin misiniz?');">
                <i class="fas fa-check"></i> Uygula
            </button>
        </div>
    </form>

        <!-- Yorum Listesi -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                </th>
                                <th>Ürün</th>
                                <th>Kullanıcı</th>
                                <th>Yıldız</th>
                                <th>Yorum</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                                <th width="200">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reviews)): ?>
                            <tr>
                                <td colspan="8" class="text-center">Yorum bulunamadı</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="review_ids[]" value="<?php echo $review['id']; ?>" class="review-checkbox" form="bulkForm">
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <?php if ($review['product_image']): ?>
                                        <img src="<?php echo imageUrl($review['product_image']); ?>" 
                                             alt="<?php echo e($review['product_name']); ?>" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px;">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo e($review['product_name'] ?? 'Ürün Silinmiş'); ?></strong>
                                            <?php if ($review['product_slug']): ?>
                                            <br><a href="<?php echo url('product/' . $review['product_slug']); ?>" target="_blank" style="font-size: 12px; color: #6366f1;">
                                                <i class="fas fa-external-link-alt"></i> Ürünü Görüntüle
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo e($review['first_name'] . ' ' . $review['last_name']); ?></strong>
                                    <br><small style="color: #6b7280;"><?php echo e($review['email']); ?></small>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 2px;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span style="color: <?php echo $i <= $review['rating'] ? '#fbbf24' : '#d1d5db'; ?>; font-size: 16px;">★</span>
                                        <?php endfor; ?>
                                    </div>
                                    <small style="color: #6b7280;"><?php echo $review['rating']; ?>/5</small>
                                </td>
                                <td>
                                    <?php if ($review['title']): ?>
                                    <strong><?php echo e($review['title']); ?></strong><br>
                                    <?php endif; ?>
                                    <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo e($review['comment']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $review['status'] === 'approved' ? 'success' : 
                                            ($review['status'] === 'rejected' ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php
                                        $statuses = [
                                            'pending' => 'Onay Bekliyor',
                                            'approved' => 'Onaylandı',
                                            'rejected' => 'Reddedildi'
                                        ];
                                        echo e($statuses[$review['status']] ?? $review['status']);
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <?php if ($review['status'] !== 'approved'): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn-icon" style="background: #10b981; color: white;" title="Onayla" onclick="return confirm('Bu yorumu onaylamak istediğinize emin misiniz?');">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($review['status'] !== 'rejected'): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn-icon" style="background: #ef4444; color: white;" title="Reddet" onclick="return confirm('Bu yorumu reddetmek istediğinize emin misiniz?');">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn-icon" style="background: #6b7280; color: white;" title="Sil" onclick="return confirm('Bu yorumu silmek istediğinize emin misiniz? Bu işlem geri alınamaz!');">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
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

<script>
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.review-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

