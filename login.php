<?php
require __DIR__ . '/includes/init.php';

// Eğer kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    redirect('');
}

$error = '';
$email = '';

// POST isteği geldiğinde giriş işlemini yap
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    checkCsrfToken();
    
    // Rate limiting kontrolü
    $rateLimit = checkRateLimit('login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 900); // 15 dakikada 5 deneme
    if (!$rateLimit['allowed']) {
        $error = $rateLimit['message'];
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validasyon
        if (empty($email) || empty($password)) {
            $error = 'E-posta ve şifre alanları zorunludur.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Geçerli bir e-posta adresi giriniz.';
        } else {
        // Veritabanından kullanıcıyı bul
        $db = Database::getInstance();
        $user = $db->fetch(
            "SELECT id, email, password, first_name, last_name, role, status FROM users WHERE email = ?",
            [$email]
        );
        
        if ($user && password_verify($password, $user['password'])) {
            // Kullanıcı durumu kontrolü
            if ($user['status'] !== 'active') {
                $error = 'Hesabınız aktif değil. Lütfen yönetici ile iletişime geçin.';
            } else {
                // Oturum başlat
                startSession();
                
                // Session fixation koruması - başarılı login'de session ID'yi yenile
                session_regenerate_id(true);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['created'] = time();
                
                // Rate limit'i temizle (başarılı login)
                $rateLimitKey = 'rate_limit_login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                unset($_SESSION[$rateLimitKey]);
                
                // Başarı mesajı
                setFlashMessage('success', 'Başarıyla giriş yaptınız!');
                
                // Yönlendirme (admin ise admin paneline, değilse ana sayfaya)
                if ($user['role'] === 'admin') {
                    redirect('admin');
                } else {
                    // Önceki sayfaya veya ana sayfaya yönlendir
                    $redirect = $_GET['redirect'] ?? '';
                    redirect($redirect ?: '');
                }
            }
        } else {
            $error = 'E-posta veya şifre hatalı.';
        }
        }
    }
}

$pageTitle = 'Giriş Yap';
$isAuthPage = true; // Header için flag
include __DIR__ . '/views/layouts/header.php';
?>

<div class="auth-container">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-header">
                    <h1>Giriş Yap</h1>
                    <p>Hesabınıza giriş yaparak alışverişe devam edebilirsiniz</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo e($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo url('login'); ?>" class="auth-form">
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <label for="email">E-posta Adresi</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo e($email); ?>" 
                                placeholder="ornek@email.com"
                                maxlength="100"
                                required
                                autocomplete="email"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Şifre</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Şifrenizi giriniz"
                                maxlength="128"
                                required
                                autocomplete="current-password"
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye" id="password-toggle-icon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember" id="remember">
                            <span>Beni hatırla</span>
                        </label>
                        <a href="<?php echo url('forgot-password'); ?>" class="forgot-link">Şifremi Unuttum</a>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <span>Giriş Yap</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-divider">
                    <span>veya</span>
                </div>

                <div class="auth-footer">
                    <p>Hesabınız yok mu? <a href="<?php echo url('register'); ?>">Hemen Kayıt Ol</a></p>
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

