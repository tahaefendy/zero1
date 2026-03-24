<?php
require __DIR__ . '/includes/init.php';

// Eğer kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    redirect('');
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

$db = Database::getInstance();

// Token kontrolü
$tokenValid = false;
$userId = null;

if (!empty($token)) {
    $tokenData = $db->fetch(
        "SELECT prt.*, u.email, u.first_name, u.last_name 
         FROM password_reset_tokens prt
         JOIN users u ON prt.user_id = u.id
         WHERE prt.token = ? AND prt.used_at IS NULL AND prt.expires_at > NOW()",
        [$token]
    );
    
    if ($tokenData) {
        $tokenValid = true;
        $userId = $tokenData['user_id'];
    } else {
        $error = 'Geçersiz veya süresi dolmuş şifre sıfırlama linki.';
    }
} else {
    $error = 'Şifre sıfırlama linki bulunamadı.';
}

// POST isteği geldiğinde şifreyi sıfırla
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {
    // CSRF token kontrolü
    checkCsrfToken();
    
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    
    // Validasyon
    if (empty($password)) {
        $error = 'Şifre alanı zorunludur.';
    } else {
        // Güçlü şifre kontrolü
        $passwordErrors = validatePasswordStrength($password);
        if (!empty($passwordErrors)) {
            $error = implode(' ', $passwordErrors);
    } elseif ($password !== $passwordConfirm) {
        $error = 'Şifreler eşleşmiyor.';
    } else {
        try {
            // Şifreyi güncelle
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $db->query("UPDATE users SET password = ? WHERE id = ?", [$hashedPassword, $userId]);
            
            // Token'ı kullanıldı olarak işaretle
            $db->query("UPDATE password_reset_tokens SET used_at = NOW() WHERE token = ?", [$token]);
            
            $success = 'Şifreniz başarıyla sıfırlandı. Giriş yapabilirsiniz.';
            $tokenValid = false; // Formu gizle
            
        } catch (Exception $e) {
            $error = 'Şifre sıfırlanırken bir hata oluştu. Lütfen tekrar deneyin.';
        }
    }
}

$pageTitle = 'Şifre Sıfırla';
$isAuthPage = true;
include __DIR__ . '/views/layouts/header.php';
?>

<div class="auth-container">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-header">
                    <h1>Şifre Sıfırla</h1>
                    <p>Yeni şifrenizi belirleyin</p>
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
                    <div class="auth-footer" style="margin-top: 20px;">
                        <a href="<?php echo url('login'); ?>" class="btn btn-primary btn-block">
                            <span>Giriş Yap</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                <?php elseif ($tokenValid): ?>
                <form method="POST" action="<?php echo url('reset-password?token=' . urlencode($token)); ?>" class="auth-form">
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <label for="password">Yeni Şifre</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Yeni şifrenizi giriniz (min 8 karakter)"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye" id="password-toggle-icon"></i>
                            </button>
                        </div>
                        <small class="form-help">Şifre en az 6 karakter olmalıdır.</small>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">Yeni Şifre (Tekrar)</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input 
                                type="password" 
                                id="password_confirm" 
                                name="password_confirm" 
                                placeholder="Yeni şifrenizi tekrar giriniz"
                                required
                                minlength="6"
                                autocomplete="new-password"
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password_confirm')">
                                <i class="fas fa-eye" id="password_confirm-toggle-icon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <span>Şifreyi Sıfırla</span>
                        <i class="fas fa-check"></i>
                    </button>
                </form>
                <?php else: ?>
                    <div class="auth-footer">
                        <a href="<?php echo url('forgot-password'); ?>" class="btn btn-outline btn-block">
                            <span>Yeni Şifre Sıfırlama Linki İste</span>
                        </a>
                    </div>
                <?php endif; ?>

                <div class="auth-divider">
                    <span>veya</span>
                </div>

                <div class="auth-footer">
                    <p>Şifrenizi hatırladınız mı? <a href="<?php echo url('login'); ?>">Giriş Yap</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(inputId + '-toggle-icon');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

