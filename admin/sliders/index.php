<?php
/**
 * Slider Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Slider Yönetimi';
$currentPage = 'sliders';

$db = Database::getInstance();

// Slider silme
if (isset($_GET['delete']) && $_GET['delete']) {
    $slider_id = (int)$_GET['delete'];
    $slider = $db->fetch("SELECT image_path, video_path FROM sliders WHERE id = ?", [$slider_id]);
    
    if ($slider) {
        // Dosyaları sil
        if ($slider['image_path']) {
            $file_path = __DIR__ . '/../../public/uploads/' . $slider['image_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        if ($slider['video_path']) {
            $file_path = __DIR__ . '/../../public/uploads/' . $slider['video_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        $db->query("DELETE FROM sliders WHERE id = ?", [$slider_id]);
        setFlashMessage('success', 'Slider başarıyla silindi.');
    }
    redirect('admin/sliders');
}

// Durum güncelleme
if (isset($_GET['toggle_status']) && $_GET['toggle_status']) {
    $slider_id = (int)$_GET['toggle_status'];
    $slider = $db->fetch("SELECT status FROM sliders WHERE id = ?", [$slider_id]);
    
    if ($slider) {
        $new_status = $slider['status'] === 'active' ? 'inactive' : 'active';
        $db->query("UPDATE sliders SET status = ? WHERE id = ?", [$new_status, $slider_id]);
        setFlashMessage('success', 'Slider durumu güncellendi.');
    }
    redirect('admin/sliders');
}

// Slider'ları getir
$sliders = $db->fetchAll("SELECT * FROM sliders ORDER BY sort_order ASC, id DESC");

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Slider Yönetimi</h1>
            <p class="page-description">Ana sayfa slider görselleri ve videolarını yönetin</p>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/sliders/add'); ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Yeni Slider Ekle
            </a>
        </div>
    </div>

    <?php if (empty($sliders)): ?>
    <div class="empty-state">
        <i class="fas fa-images"></i>
        <p>Henüz slider eklenmemiş.</p>
        <a href="<?php echo url('admin/sliders/add'); ?>" class="btn btn-primary" style="margin-top: 20px;">
            <i class="fas fa-plus"></i> İlk Slider'ı Ekle
        </a>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 100px;">Görsel/Video</th>
                            <th>Başlık</th>
                            <th style="width: 100px;">Tip</th>
                            <th style="width: 100px;">Sıra</th>
                            <th style="width: 100px;">Durum</th>
                            <th style="width: 150px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sliders as $slider): ?>
                        <tr>
                            <td>
                                <?php if ($slider['video_path']): ?>
                                    <div class="slider-preview" style="width: 80px; height: 60px; background: #000; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #fff;">
                                        <i class="fas fa-video" style="font-size: 24px;"></i>
                                    </div>
                                <?php elseif ($slider['image_path']): ?>
                                    <img src="<?php echo imageUrl($slider['image_path']); ?>" alt="<?php echo e($slider['title'] ?? ''); ?>" 
                                         style="width: 80px; height: 60px; object-fit: cover; border-radius: 4px;">
                                <?php else: ?>
                                    <div class="slider-preview" style="width: 80px; height: 60px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #999;">
                                        <i class="fas fa-image" style="font-size: 24px;"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo e($slider['title'] ?? 'Başlıksız'); ?></strong>
                                <?php if ($slider['description']): ?>
                                    <br><small style="color: #64748b;"><?php echo e(substr($slider['description'], 0, 50)); ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($slider['video_path']): ?>
                                    <span class="badge badge-info">Video</span>
                                <?php elseif ($slider['image_path']): ?>
                                    <span class="badge badge-success">Görsel</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Boş</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm" 
                                       value="<?php echo $slider['sort_order']; ?>" 
                                       min="0" 
                                       onchange="updateSortOrder(<?php echo $slider['id']; ?>, this.value)"
                                       style="width: 70px;">
                            </td>
                            <td>
                                <a href="<?php echo url('admin/sliders?toggle_status=' . $slider['id']); ?>" 
                                   class="badge badge-<?php echo $slider['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo $slider['status'] === 'active' ? 'Aktif' : 'Pasif'; ?>
                                </a>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="<?php echo url('admin/sliders/edit?id=' . $slider['id']); ?>" class="btn-icon btn-primary" title="Düzenle">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?php echo url('admin/sliders?delete=' . $slider['id']); ?>" 
                                       class="btn-icon btn-danger" 
                                       title="Sil"
                                       onclick="return confirm('Bu slider\'ı silmek istediğinize emin misiniz?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function updateSortOrder(sliderId, sortOrder) {
    fetch('<?php echo url('admin/sliders/update-sort'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'slider_id=' + sliderId + '&sort_order=' + sortOrder
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Başarılı - sayfayı yenile
            location.reload();
        } else {
            alert('Sıralama güncellenirken bir hata oluştu.');
        }
    })
    .catch(error => {
        console.error('Hata:', error);
        alert('Sıralama güncellenirken bir hata oluştu.');
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

