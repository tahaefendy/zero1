<?php
/**
 * Kategori Düzenle
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Kategori Düzenle';
$currentPage = 'categories';

$db = Database::getInstance();
$error = '';

$category_id = $_GET['id'] ?? 0;
if (!$category_id) {
    setFlashMessage('error', 'Kategori bulunamadı.');
    redirect('admin/categories');
}

$category = $db->fetch("SELECT * FROM categories WHERE id = ?", [$category_id]);
if (!$category) {
    setFlashMessage('error', 'Kategori bulunamadı.');
    redirect('admin/categories');
}

// Ana kategoriler (mevcut kategori hariç)
$parent_categories = $db->fetchAll("
    SELECT id, name FROM categories 
    WHERE parent_id IS NULL AND id != ? 
    ORDER BY name
", [$category_id]);

$formData = [
    'name' => $category['name'],
    'slug' => $category['slug'],
    'description' => $category['description'],
    'parent_id' => $category['parent_id'],
    'sort_order' => $category['sort_order'],
    'status' => $category['status'],
    'image' => $category['image'] ?? null,
    'meta_title' => $category['meta_title'] ?? '',
    'meta_description' => $category['meta_description'] ?? ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'parent_id' => $_POST['parent_id'] ?? '',
        'sort_order' => $_POST['sort_order'] ?? '0',
        'status' => $_POST['status'] ?? 'active',
        'meta_title' => trim($_POST['meta_title'] ?? ''),
        'meta_description' => trim($_POST['meta_description'] ?? '')
    ];

    if (empty($formData['name'])) {
        $error = 'Kategori adı zorunludur.';
    } else {
        if (empty($formData['slug'])) {
            $formData['slug'] = slugify($formData['name']);
        } else {
            $formData['slug'] = slugify($formData['slug']);
        }

        // Slug kontrolü
        $existing = $db->fetch("SELECT id FROM categories WHERE slug = ? AND id != ?", [$formData['slug'], $category_id]);
        if ($existing) {
            $error = 'Bu slug zaten kullanılıyor.';
        } else {
            // Kendisini alt kategori yapmaya çalışıyorsa engelle
            if ($formData['parent_id'] == $category_id) {
                $error = 'Bir kategori kendisinin alt kategorisi olamaz.';
            } else {
                try {
                    // Fotoğraf yükleme
                    $image_path = $formData['image'];
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        // Eski fotoğrafı sil
                        if ($image_path && file_exists(__DIR__ . '/../../public/uploads/' . $image_path)) {
                            @unlink(__DIR__ . '/../../public/uploads/' . $image_path);
                        }
                        $image_path = uploadFile($_FILES['image'], 'categories');
                        if (!$image_path) {
                            $error = 'Fotoğraf yüklenirken bir hata oluştu.';
                        }
                    }

                    if (!$error) {
                        $db->query("
                            UPDATE categories SET
                                name = ?, slug = ?, description = ?, parent_id = ?, sort_order = ?, status = ?, image = ?,
                                meta_title = ?, meta_description = ?
                            WHERE id = ?
                        ", [
                            $formData['name'],
                            $formData['slug'],
                            $formData['description'] ?: null,
                            $formData['parent_id'] ?: null,
                            $formData['sort_order'],
                            $formData['status'],
                            $image_path,
                            $formData['meta_title'] ?: null,
                            $formData['meta_description'] ?: null,
                            $category_id
                        ]);

                        setFlashMessage('success', 'Kategori başarıyla güncellendi.');
                        redirect('admin/categories');
                    }
                } catch (Exception $e) {
                    $error = 'Kategori güncellenirken bir hata oluştu: ' . $e->getMessage();
                }
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Kategori Düzenle</h1>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/categories'); ?>" class="btn btn-outline">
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
        <div class="form-section">
            <div class="form-group">
                <label for="name">Kategori Adı <span class="required">*</span></label>
                <input type="text" id="name" name="name" value="<?php echo e($formData['name']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="slug">URL Slug</label>
                <input type="text" id="slug" name="slug" value="<?php echo e($formData['slug']); ?>" class="form-control">
            </div>

            <div class="form-group">
                <label for="parent_id">Ana Kategori</label>
                <select id="parent_id" name="parent_id" class="form-control">
                    <option value="">Ana Kategori (Üst Kategori Yok)</option>
                    <?php foreach ($parent_categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $formData['parent_id'] == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo e($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="description">Açıklama</label>
                <textarea id="description" name="description" rows="4" class="form-control"><?php echo e($formData['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="meta_title">Meta Başlık (SEO)</label>
                <input type="text" id="meta_title" name="meta_title" value="<?php echo e($formData['meta_title']); ?>" class="form-control" placeholder="Arama motoru başlığı">
            </div>

            <div class="form-group">
                <label for="meta_description">Meta Açıklama (SEO)</label>
                <textarea id="meta_description" name="meta_description" rows="3" class="form-control" placeholder="Arama motoru açıklaması"><?php echo e($formData['meta_description']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="image">Kategori Fotoğrafı</label>
                <?php if ($formData['image']): ?>
                <div class="current-image" style="margin-bottom: 10px;">
                    <img src="<?php echo imageUrl($formData['image']); ?>" alt="Mevcut fotoğraf" style="max-width: 200px; max-height: 200px; border-radius: 4px; border: 1px solid var(--border-color);">
                </div>
                <?php endif; ?>
                <input type="file" id="image" name="image" accept="image/*" class="form-control">
                <small class="form-help">JPG, PNG veya WEBP formatında yükleyebilirsiniz. Yeni fotoğraf yüklerseniz mevcut fotoğraf değiştirilir.</small>
                <div id="imagePreview" class="image-preview" style="display: none; margin-top: 10px;">
                    <img id="previewImg" src="" alt="Önizleme" style="max-width: 200px; max-height: 200px; border-radius: 4px;">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="sort_order">Sıralama</label>
                    <input type="number" id="sort_order" name="sort_order" value="<?php echo e($formData['sort_order']); ?>" class="form-control">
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

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Değişiklikleri Kaydet
            </button>
            <a href="<?php echo url('admin/categories'); ?>" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<script>
// Fotoğraf önizleme
document.getElementById('image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        document.getElementById('imagePreview').style.display = 'none';
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

