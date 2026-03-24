<?php
/**
 * Admin Profil Sayfası
 */
require __DIR__ . '/includes/auth.php';

$pageTitle = 'Profil';
$currentPage = 'profile';

$db = Database::getInstance();
$error = '';
$success = '';

// Kullanıcı bilgilerini getir
$user = $db->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);

$formData = [
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'email' => $user['email'],
    'phone' => $user['phone'] ?? ''
];

// Şifre değiştirme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Profil güncelleme
        $formData = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? '')
        ];

        if (empty($formData['first_name']) || empty($formData['last_name'])) {
            $error = 'Ad ve soyad zorunludur.';
        } elseif (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Geçerli bir e-posta adresi giriniz.';
        } else {
            // E-posta benzersizlik kontrolü
            $existing = $db->fetch("SELECT id FROM users WHERE email = ? AND id != ?", [$formData['email'], $user['id']]);
            if ($existing) {
                $error = 'Bu e-posta adresi zaten kullanılıyor.';
            } else {
                try {
                    $db->query("
                        UPDATE users SET
                            first_name = ?, last_name = ?, email = ?, phone = ?
                        WHERE id = ?
                    ", [
                        $formData['first_name'],
                        $formData['last_name'],
                        $formData['email'],
                        $formData['phone'] ?: null,
                        $user['id']
                    ]);

                    // Session'ı güncelle
                    $_SESSION['user_name'] = $formData['first_name'] . ' ' . $formData['last_name'];
                    $_SESSION['user_email'] = $formData['email'];

                    $success = 'Profil bilgileri başarıyla güncellendi.';
                    $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
                } catch (Exception $e) {
                    $error = 'Profil güncellenirken bir hata oluştu: ' . $e->getMessage();
                }
            }
        }
    } elseif (isset($_POST['change_password'])) {
        // Şifre değiştirme
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'Tüm şifre alanları zorunludur.';
        } elseif (!password_verify($current_password, $user['password'])) {
            $error = 'Mevcut şifre hatalı.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Yeni şifre en az 6 karakter olmalıdır.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Yeni şifreler eşleşmiyor.';
        } else {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $db->query("UPDATE users SET password = ? WHERE id = ?", [$hashed_password, $user['id']]);
                $success = 'Şifre başarıyla değiştirildi.';
            } catch (Exception $e) {
                $error = 'Şifre değiştirilirken bir hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

// İstatistikler
$stats = [
    'total_orders' => $db->fetch("SELECT COUNT(*) as count FROM orders WHERE user_id = ?", [$user['id']])['count'] ?? 0,
    'total_products' => $db->fetch("SELECT COUNT(*) as count FROM products")['count'] ?? 0,
    'total_users' => $db->fetch("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")['count'] ?? 0,
];

include __DIR__ . '/includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Profil</h1>
            <p class="page-description">Hesap bilgilerinizi yönetin</p>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo e($error); ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php echo e($success); ?>
    </div>
    <?php endif; ?>

    <div class="profile-grid">
        <!-- Sol Kolon -->
        <div class="profile-column">
            <!-- Profil Kartı -->
            <div class="card">
                <div class="card-body">
                    <div class="profile-header">
                        <div class="profile-avatar-large">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="profile-info">
                            <h2><?php echo e($user['first_name'] . ' ' . $user['last_name']); ?></h2>
                            <p class="profile-email"><?php echo e($user['email']); ?></p>
                            <span class="badge badge-info"><?php echo e(ucfirst($user['role'])); ?></span>
                        </div>
                    </div>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($stats['total_orders']); ?></div>
                            <div class="stat-label">Sipariş</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
                            <div class="stat-label">Ürün</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                            <div class="stat-label">Kullanıcı</div>
                        </div>
                    </div>

                    <div class="profile-meta">
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <span>Kayıt Tarihi: <?php echo date('d.m.Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <?php if ($user['phone']): ?>
                        <div class="meta-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo e($user['phone']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sağ Kolon -->
        <div class="profile-column">
            <!-- Profil Bilgileri -->
            <div class="card">
                <div class="card-header">
                    <h2>Profil Bilgileri</h2>
                </div>
                <div class="card-body">
                    <form method="POST" class="form-section">
                        <input type="hidden" name="update_profile" value="1">
                        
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

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Bilgileri Güncelle
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Şifre Değiştirme -->
            <div class="card">
                <div class="card-header">
                    <h2>Şifre Değiştir</h2>
                </div>
                <div class="card-body">
                    <form method="POST" class="form-section">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="form-group">
                            <label for="current_password">Mevcut Şifre <span class="required">*</span></label>
                            <input type="password" id="current_password" name="current_password" required class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="new_password">Yeni Şifre <span class="required">*</span></label>
                            <input type="password" id="new_password" name="new_password" required minlength="6" class="form-control">
                            <small class="form-help">En az 6 karakter olmalıdır</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Yeni Şifre (Tekrar) <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" class="form-control">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i> Şifreyi Değiştir
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

