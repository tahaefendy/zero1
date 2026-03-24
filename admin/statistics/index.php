<?php
/**
 * İstatistik Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'İstatistik Yönetimi';
$currentPage = 'statistics';

$db = Database::getInstance();
$error = '';
$success = '';

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_statistics'])) {
    try {
        $db->beginTransaction();
        
        if (isset($_POST['statistics']) && is_array($_POST['statistics'])) {
            foreach ($_POST['statistics'] as $id => $data) {
                $id = (int)$id;
                $title = trim($data['title'] ?? '');
                $value = (int)($data['value'] ?? 0);
                $suffix = trim($data['suffix'] ?? '+');
                $icon = trim($data['icon'] ?? '');
                $color = trim($data['color'] ?? 'orange');
                $sort_order = (int)($data['sort_order'] ?? 0);
                $status = $data['status'] ?? 'active';
                
                $db->query("
                    UPDATE statistics SET
                        title = ?, value = ?, suffix = ?, icon = ?, color = ?, sort_order = ?, status = ?
                    WHERE id = ?
                ", [$title, $value, $suffix, $icon, $color, $sort_order, $status, $id]);
            }
        }
        
        $db->commit();
        setFlashMessage('success', 'İstatistikler başarıyla güncellendi.');
        redirect('admin/statistics');
    } catch (Exception $e) {
        $db->rollback();
        $error = 'İstatistikler güncellenirken bir hata oluştu: ' . $e->getMessage();
    }
}

// Yeni istatistik ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_statistic'])) {
    $title = trim($_POST['new_title'] ?? '');
    $value = (int)($_POST['new_value'] ?? 0);
    $suffix = trim($_POST['new_suffix'] ?? '+');
    $icon = trim($_POST['new_icon'] ?? '');
    $color = trim($_POST['new_color'] ?? 'orange');
    $sort_order = (int)($_POST['new_sort_order'] ?? 0);
    
    if ($title) {
        try {
            $db->query("
                INSERT INTO statistics (title, value, suffix, icon, color, sort_order, status)
                VALUES (?, ?, ?, ?, ?, ?, 'active')
            ", [$title, $value, $suffix, $icon, $color, $sort_order]);
            
            setFlashMessage('success', 'İstatistik başarıyla eklendi.');
            redirect('admin/statistics');
        } catch (Exception $e) {
            $error = 'İstatistik eklenirken bir hata oluştu: ' . $e->getMessage();
        }
    } else {
        $error = 'Başlık alanı zorunludur.';
    }
}

// İstatistik silme
if (isset($_GET['delete']) && $_GET['delete']) {
    $id = (int)$_GET['delete'];
    $db->query("DELETE FROM statistics WHERE id = ?", [$id]);
    setFlashMessage('success', 'İstatistik başarıyla silindi.');
    redirect('admin/statistics');
}

// İstatistikleri getir
$statistics = $db->fetchAll("SELECT * FROM statistics ORDER BY sort_order ASC, id ASC");

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>İstatistik Yönetimi</h1>
            <p class="page-description">Ana sayfa istatistik kartlarını yönetin</p>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo e($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST" class="form-card">
        <input type="hidden" name="update_statistics" value="1">
        
        <div class="card">
            <div class="card-header">
                <h2>Mevcut İstatistikler</h2>
            </div>
            <div class="card-body">
                <?php if (empty($statistics)): ?>
                <div class="empty-state">
                    <i class="fas fa-chart-bar"></i>
                    <p>Henüz istatistik eklenmemiş.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width: 200px;">Başlık</th>
                                <th style="width: 120px;">Değer</th>
                                <th style="width: 80px;">Suffix</th>
                                <th style="width: 100px;">İkon</th>
                                <th style="width: 100px;">Renk</th>
                                <th style="width: 100px;">Sıra</th>
                                <th style="width: 100px;">Durum</th>
                                <th style="width: 100px;">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($statistics as $stat): ?>
                            <tr>
                                <td>
                                    <input type="text" name="statistics[<?php echo $stat['id']; ?>][title]" 
                                           value="<?php echo e($stat['title']); ?>" 
                                           class="form-control" required>
                                </td>
                                <td>
                                    <input type="number" name="statistics[<?php echo $stat['id']; ?>][value]" 
                                           value="<?php echo $stat['value']; ?>" 
                                           min="0" class="form-control" required>
                                </td>
                                <td>
                                    <input type="text" name="statistics[<?php echo $stat['id']; ?>][suffix]" 
                                           value="<?php echo e($stat['suffix']); ?>" 
                                           class="form-control" maxlength="10">
                                </td>
                                <td>
                                    <input type="text" name="statistics[<?php echo $stat['id']; ?>][icon]" 
                                           value="<?php echo e($stat['icon']); ?>" 
                                           class="form-control" placeholder="fas fa-">
                                    <small class="form-help">Font Awesome ikon</small>
                                </td>
                                <td>
                                    <select name="statistics[<?php echo $stat['id']; ?>][color]" class="form-control">
                                        <option value="orange" <?php echo $stat['color'] === 'orange' ? 'selected' : ''; ?>>Turuncu</option>
                                        <option value="blue" <?php echo $stat['color'] === 'blue' ? 'selected' : ''; ?>>Mavi</option>
                                        <option value="green" <?php echo $stat['color'] === 'green' ? 'selected' : ''; ?>>Yeşil</option>
                                        <option value="pink" <?php echo $stat['color'] === 'pink' ? 'selected' : ''; ?>>Pembe</option>
                                        <option value="purple" <?php echo $stat['color'] === 'purple' ? 'selected' : ''; ?>>Mor</option>
                                        <option value="red" <?php echo $stat['color'] === 'red' ? 'selected' : ''; ?>>Kırmızı</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="statistics[<?php echo $stat['id']; ?>][sort_order]" 
                                           value="<?php echo $stat['sort_order']; ?>" 
                                           min="0" class="form-control">
                                </td>
                                <td>
                                    <select name="statistics[<?php echo $stat['id']; ?>][status]" class="form-control">
                                        <option value="active" <?php echo $stat['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="inactive" <?php echo $stat['status'] === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                                    </select>
                                </td>
                                <td>
                                    <a href="<?php echo url('admin/statistics?delete=' . $stat['id']); ?>" 
                                       class="btn-icon btn-danger" 
                                       title="Sil"
                                       onclick="return confirm('Bu istatistiği silmek istediğinize emin misiniz?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Değişiklikleri Kaydet
            </button>
        </div>
    </form>

    <!-- Yeni İstatistik Ekle -->
    <div class="card" style="margin-top: 30px;">
        <div class="card-header">
            <h2>Yeni İstatistik Ekle</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="add_statistic" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="new_title">Başlık <span class="required">*</span></label>
                        <input type="text" id="new_title" name="new_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="new_value">Değer</label>
                        <input type="number" id="new_value" name="new_value" value="0" min="0" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="new_suffix">Suffix</label>
                        <input type="text" id="new_suffix" name="new_suffix" value="+" maxlength="10" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="new_icon">İkon</label>
                        <input type="text" id="new_icon" name="new_icon" class="form-control" placeholder="fas fa-shopping-cart">
                        <small class="form-help">Font Awesome ikon sınıfı</small>
                    </div>
                    <div class="form-group">
                        <label for="new_color">Renk</label>
                        <select id="new_color" name="new_color" class="form-control">
                            <option value="orange">Turuncu</option>
                            <option value="blue">Mavi</option>
                            <option value="green">Yeşil</option>
                            <option value="pink">Pembe</option>
                            <option value="purple">Mor</option>
                            <option value="red">Kırmızı</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="new_sort_order">Sıralama</label>
                        <input type="number" id="new_sort_order" name="new_sort_order" value="0" min="0" class="form-control">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ekle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

