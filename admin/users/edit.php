<?php
/**
 * Kullanıcı Düzenle
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Kullanıcı Düzenle';
$currentPage = 'users';

$db = Database::getInstance();
$error = '';

$user_id = $_GET['id'] ?? 0;
if (!$user_id) {
    redirect('admin/users');
}

$user = $db->fetch("SELECT * FROM users WHERE id = ? AND role != 'admin'", [$user_id]);
if (!$user) {
    redirect('admin/users');
}

$formData = [
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'email' => $user['email'],
    'phone' => $user['phone'],
    'status' => $user['status']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'status' => $_POST['status'] ?? 'active'
    ];

    if (empty($formData['first_name']) || empty($formData['last_name'])) {
        $error = 'Ad ve soyad zorunludur.';
    } elseif (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Geçerli bir e-posta adresi giriniz.';
    } else {
        // E-posta benzersizlik kontrolü
        $existing = $db->fetch("SELECT id FROM users WHERE email = ? AND id != ?", [$formData['email'], $user_id]);
        if ($existing) {
            $error = 'Bu e-posta adresi zaten kullanılıyor.';
        } else {
            try {
                $db->query("
                    UPDATE users SET
                        first_name = ?, last_name = ?, email = ?, phone = ?, status = ?
                    WHERE id = ?
                ", [
                    $formData['first_name'],
                    $formData['last_name'],
                    $formData['email'],
                    $formData['phone'] ?: null,
                    $formData['status'],
                    $user_id
                ]);

                setFlashMessage('success', 'Kullanıcı başarıyla güncellendi.');
                redirect('admin/users');
            } catch (Exception $e) {
                $error = 'Kullanıcı güncellenirken bir hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Kullanıcı Düzenle</h1>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/users'); ?>" class="btn btn-outline">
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

    <form method="POST" class="form-card">
        <div class="form-section">
            <div class="form-group">
                <label for="first_name">Ad <span class="required">*</span></label>
                <input type="text" id="first_name" name="first_name" value="<?php echo e($formData['first_name']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="last_name">Soyad <span class="required">*</span></label>
                <input type="text" id="last_name" name="last_name" value="<?php echo e($formData['last_name']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="email">E-posta <span class="required">*</span></label>
                <input type="email" id="email" name="email" value="<?php echo e($formData['email']); ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label for="phone">Telefon</label>
                <input type="tel" id="phone" name="phone" value="<?php echo e($formData['phone']); ?>" class="form-control">
            </div>

            <div class="form-group">
                <label for="status">Durum</label>
                <select id="status" name="status" class="form-control">
                    <option value="active" <?php echo $formData['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="inactive" <?php echo $formData['status'] === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                    <option value="banned" <?php echo $formData['status'] === 'banned' ? 'selected' : ''; ?>>Yasaklı</option>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Değişiklikleri Kaydet
            </button>
            <a href="<?php echo url('admin/users'); ?>" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

