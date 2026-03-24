<?php
/**
 * Yeni Kategori Ekle
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Yeni Kategori Ekle';
$currentPage = 'categories';

$db = Database::getInstance();
$error = '';

// Ana kategoriler
$parent_categories = $db->fetchAll("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name");

$formData = [
    'name' => '',
    'slug' => '',
    'description' => '',
    'parent_id' => '',
    'sort_order' => '0',
    'status' => 'active'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'parent_id' => $_POST['parent_id'] ?? '',
        'sort_order' => $_POST['sort_order'] ?? '0',
        'status' => $_POST['status'] ?? 'active'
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
        $existing = $db->fetch("SELECT id FROM categories WHERE slug = ?", [$formData['slug']]);
        if ($existing) {
            $error = 'Bu slug zaten kullanılıyor.';
        } else {
            try {
                // Fotoğraf yükleme
                $image_path = null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $image_path = uploadFile($_FILES['image'], 'categories');
                    if (!$image_path) {
                        $error = 'Fotoğraf yüklenirken bir hata oluştu.';
                    }
                }

                if (!$error) {
                    $db->query("
                        INSERT INTO categories (name, slug, description, parent_id, sort_order, status, image)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ", [
                        $formData['name'],
                        $formData['slug'],
                        $formData['description'] ?: null,
                        $formData['parent_id'] ?: null,
                        $formData['sort_order'],
                        $formData['status'],
                        $image_path
                    ]);

                    setFlashMessage('success', 'Kategori başarıyla eklendi.');
                    redirect('admin/categories');
                }
            } catch (Exception $e) {
                $error = 'Kategori eklenirken bir hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Yeni Kategori Ekle</h1>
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
                <small class="form-help">Boş bırakılırsa otomatik oluşturulur</small>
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
                <label for="image">Kategori Fotoğrafı</label>
                <input type="file" id="image" name="image" accept="image/*" class="form-control">
                <small class="form-help">JPG, PNG veya WEBP formatında yükleyebilirsiniz</small>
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
                <i class="fas fa-save"></i> Kategoriyi Kaydet
            </button>
            <a href="<?php echo url('admin/categories'); ?>" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<script>
document.getElementById('name').addEventListener('input', function() {
    const slugInput = document.getElementById('slug');
    if (!slugInput.value) {
        slugInput.value = this.value.toLowerCase()
            .replace(/ş/g, 's').replace(/Ş/g, 'S')
            .replace(/ı/g, 'i').replace(/İ/g, 'I')
            .replace(/ğ/g, 'g').replace(/Ğ/g, 'G')
            .replace(/ü/g, 'u').replace(/Ü/g, 'U')
            .replace(/ö/g, 'o').replace(/Ö/g, 'O')
            .replace(/ç/g, 'c').replace(/Ç/g, 'C')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
});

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

