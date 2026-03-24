<?php
/**
 * Slider Düzenle
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Slider Düzenle';
$currentPage = 'sliders';

$db = Database::getInstance();
$error = '';
$success = '';

$slider_id = $_GET['id'] ?? 0;
if (!$slider_id) {
    setFlashMessage('error', 'Slider bulunamadı.');
    redirect('admin/sliders');
}

$slider = $db->fetch("SELECT * FROM sliders WHERE id = ?", [$slider_id]);
if (!$slider) {
    setFlashMessage('error', 'Slider bulunamadı.');
    redirect('admin/sliders');
}

// Form verileri
$formData = [
    'title' => $slider['title'],
    'description' => $slider['description'],
    'link_url' => $slider['link_url'],
    'link_text' => $slider['link_text'],
    'sort_order' => $slider['sort_order'],
    'status' => $slider['status']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'title' => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'link_url' => trim($_POST['link_url'] ?? ''),
        'link_text' => trim($_POST['link_text'] ?? ''),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'status' => $_POST['status'] ?? 'active'
    ];

    try {
        $db->beginTransaction();

        $image_path = $slider['image_path'];
        $video_path = $slider['video_path'];

        // Yeni görsel yükle
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Eski görseli sil
            if ($image_path) {
                $old_file = __DIR__ . '/../../public/uploads/' . $image_path;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            $file = [
                'name' => $_FILES['image']['name'],
                'type' => $_FILES['image']['type'],
                'tmp_name' => $_FILES['image']['tmp_name'],
                'error' => $_FILES['image']['error'],
                'size' => $_FILES['image']['size']
            ];
            $image_path = uploadFile($file, 'sliders');
            if (!$image_path) {
                throw new Exception('Görsel yüklenirken bir hata oluştu.');
            }
        }

        // Yeni video yükle
        if (!empty($_FILES['video']['name']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
            // Eski videoyu sil
            if ($video_path) {
                $old_file = __DIR__ . '/../../public/uploads/' . $video_path;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            $file = [
                'name' => $_FILES['video']['name'],
                'type' => $_FILES['video']['type'],
                'tmp_name' => $_FILES['video']['tmp_name'],
                'error' => $_FILES['video']['error'],
                'size' => $_FILES['video']['size']
            ];
            $video_path = uploadFile($file, 'sliders');
            if (!$video_path) {
                throw new Exception('Video yüklenirken bir hata oluştu.');
            }
        }

        // Görsel veya video silme
        if (isset($_POST['delete_image']) && $_POST['delete_image'] == '1') {
            if ($image_path) {
                $old_file = __DIR__ . '/../../public/uploads/' . $image_path;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
            $image_path = null;
        }

        if (isset($_POST['delete_video']) && $_POST['delete_video'] == '1') {
            if ($video_path) {
                $old_file = __DIR__ . '/../../public/uploads/' . $video_path;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
            $video_path = null;
        }

        // En az bir medya olmalı
        if (!$image_path && !$video_path) {
            throw new Exception('En az bir görsel veya video olmalıdır.');
        }

        // Slider'ı güncelle
        $db->query("
            UPDATE sliders SET
                title = ?, description = ?, image_path = ?, video_path = ?,
                link_url = ?, link_text = ?, sort_order = ?, status = ?
            WHERE id = ?
        ", [
            $formData['title'] ?: null,
            $formData['description'] ?: null,
            $image_path,
            $video_path,
            $formData['link_url'] ?: null,
            $formData['link_text'] ?: null,
            $formData['sort_order'],
            $formData['status'],
            $slider_id
        ]);

        $db->commit();
        setFlashMessage('success', 'Slider başarıyla güncellendi.');
        redirect('admin/sliders');
    } catch (Exception $e) {
        $db->rollback();
        $error = 'Slider güncellenirken bir hata oluştu: ' . $e->getMessage();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Slider Düzenle</h1>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/sliders'); ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Geri Dön
            </a>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo e($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-card">
        <div class="form-grid">
            <!-- Sol Kolon -->
            <div class="form-column">
                <div class="form-section">
                    <h2 class="section-title">Temel Bilgiler</h2>
                    
                    <div class="form-group">
                        <label for="title">Başlık</label>
                        <input type="text" id="title" name="title" value="<?php echo e($formData['title']); ?>" class="form-control" placeholder="Slider başlığı (opsiyonel)">
                    </div>

                    <div class="form-group">
                        <label for="description">Açıklama</label>
                        <textarea id="description" name="description" class="form-control" rows="4" placeholder="Slider açıklaması (opsiyonel)"><?php echo e($formData['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="link_url">Link URL</label>
                        <input type="url" id="link_url" name="link_url" value="<?php echo e($formData['link_url']); ?>" class="form-control" placeholder="https://example.com">
                        <small class="form-help">Slider'a tıklandığında yönlendirilecek URL (opsiyonel)</small>
                    </div>

                    <div class="form-group">
                        <label for="link_text">Link Metni</label>
                        <input type="text" id="link_text" name="link_text" value="<?php echo e($formData['link_text']); ?>" class="form-control" placeholder="Daha Fazla Bilgi">
                        <small class="form-help">Link butonunda görünecek metin (opsiyonel)</small>
                    </div>
                </div>
            </div>

            <!-- Sağ Kolon -->
            <div class="form-column">
                <div class="form-section">
                    <h2 class="section-title">Medya</h2>
                    
                    <?php if ($slider['image_path']): ?>
                    <div class="form-group">
                        <label>Mevcut Görsel</label>
                        <div style="margin-bottom: 10px;">
                            <img src="<?php echo imageUrl($slider['image_path']); ?>" alt="Slider görseli" 
                                 style="max-width: 100%; height: auto; border-radius: 4px; border: 1px solid #e0e0e0;">
                        </div>
                        <label class="checkbox-label">
                            <input type="checkbox" name="delete_image" value="1">
                            <span>Görseli Sil</span>
                        </label>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="image"><?php echo $slider['image_path'] ? 'Yeni Görsel' : 'Görsel'; ?></label>
                        <input type="file" id="image" name="image" accept="image/*" class="form-control">
                        <small class="form-help">Yeni görsel yüklemek için (opsiyonel)</small>
                    </div>

                    <?php if ($slider['video_path']): ?>
                    <div class="form-group">
                        <label>Mevcut Video</label>
                        <div style="margin-bottom: 10px;">
                            <video src="<?php echo imageUrl($slider['video_path']); ?>" controls 
                                   style="max-width: 100%; height: auto; border-radius: 4px; border: 1px solid #e0e0e0;">
                            </video>
                        </div>
                        <label class="checkbox-label">
                            <input type="checkbox" name="delete_video" value="1">
                            <span>Videoyu Sil</span>
                        </label>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="video"><?php echo $slider['video_path'] ? 'Yeni Video' : 'Video'; ?></label>
                        <input type="file" id="video" name="video" accept="video/*" class="form-control">
                        <small class="form-help">Yeni video yüklemek için (opsiyonel)</small>
                    </div>

                    <div class="form-group">
                        <label for="sort_order">Sıralama</label>
                        <input type="number" id="sort_order" name="sort_order" value="<?php echo e($formData['sort_order']); ?>" min="0" class="form-control">
                        <small class="form-help">Düşük sayı önce gösterilir</small>
                    </div>

                    <div class="form-group">
                        <label for="status">Durum</label>
                        <select id="status" name="status" class="form-control">
                            <option value="active" <?php echo $formData['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="inactive" <?php echo $formData['status'] === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a href="<?php echo url('admin/sliders'); ?>" class="btn btn-outline">İptal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Kaydet
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

