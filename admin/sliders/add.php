<?php
/**
 * Yeni Slider Ekle
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Yeni Slider Ekle';
$currentPage = 'sliders';

$db = Database::getInstance();
$error = '';
$success = '';

// Form verileri
$formData = [
    'title' => '',
    'description' => '',
    'link_url' => '',
    'link_text' => '',
    'sort_order' => 0,
    'status' => 'active'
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

    // Görsel veya video kontrolü
    $hasImage = !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;
    $hasVideo = !empty($_FILES['video']['name']) && $_FILES['video']['error'] === UPLOAD_ERR_OK;

    if (!$hasImage && !$hasVideo) {
        $error = 'Lütfen bir görsel veya video yükleyin.';
    } else {
        try {
            $db->beginTransaction();

            $image_path = null;
            $video_path = null;

            // Görsel yükle
            if ($hasImage) {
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

            // Video yükle
            if ($hasVideo) {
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

            // Slider'ı ekle
            $db->query("
                INSERT INTO sliders (title, description, image_path, video_path, link_url, link_text, sort_order, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $formData['title'] ?: null,
                $formData['description'] ?: null,
                $image_path,
                $video_path,
                $formData['link_url'] ?: null,
                $formData['link_text'] ?: null,
                $formData['sort_order'],
                $formData['status']
            ]);

            $db->commit();
            setFlashMessage('success', 'Slider başarıyla eklendi.');
            redirect('admin/sliders');
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Slider eklenirken bir hata oluştu: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Yeni Slider Ekle</h1>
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
                    
                    <div class="form-group">
                        <label for="image">Görsel <span class="required">*</span></label>
                        <input type="file" id="image" name="image" accept="image/*" class="form-control">
                        <small class="form-help">Slider görseli (Görsel VEYA Video yüklemelisiniz)</small>
                    </div>

                    <div class="form-group">
                        <label for="video">Video <span class="required">*</span></label>
                        <input type="file" id="video" name="video" accept="video/*" class="form-control">
                        <small class="form-help">Slider videosu (Görsel VEYA Video yüklemelisiniz)</small>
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

