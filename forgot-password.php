<?php
require __DIR__ . '/includes/init.php';

// Eğer kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    redirect('');
}

$error = '';
$success = '';
$email = '';
$resetLink = null;

// POST isteği geldiğinde şifre sıfırlama token'ı oluştur
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    checkCsrfToken();
    
    // Rate limiting kontrolü
    $rateLimit = checkRateLimit('forgot_password_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 3, 3600); // 1 saatte 3 istek
    if (!$rateLimit['allowed']) {
        $error = $rateLimit['message'];
    } else {
    $email = trim($_POST['email'] ?? '');
    
    // Validasyon
    if (empty($email)) {
        $error = 'E-posta adresi alanı zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Geçerli bir e-posta adresi giriniz.';
    } else {
        $db = Database::getInstance();
        
        // Kullanıcıyı bul
        $user = $db->fetch("SELECT id, email, first_name, last_name FROM users WHERE email = ?", [$email]);
        
        if ($user) {
            // Eski token'ları temizle (kullanılmamış ve süresi dolmamış olanlar hariç)
            $db->query("DELETE FROM password_reset_tokens WHERE user_id = ? AND (used_at IS NOT NULL OR expires_at < NOW())", [$user['id']]);
            
            // Yeni token oluştur
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour')); // 1 saat geçerli
            
            try {
                $db->query(
                    "INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)",
                    [$user['id'], $token, $expiresAt]
                );
                
                // Şifre sıfırlama linki oluştur
                $resetLink = url('reset-password?token=' . $token);
                
                // E-posta içeriği
                $emailSubject = 'Şifre Sıfırlama Talebi - ZERO1 WEAR';
                $emailMessage = '
                    <h2>Merhaba ' . e($user['first_name']) . ',</h2>
                    <p>Şifre sıfırlama talebiniz alınmıştır. Aşağıdaki linke tıklayarak yeni şifrenizi belirleyebilirsiniz.</p>
                    <p style="text-align: center;">
                        <a href="' . $resetLink . '" class="button">Şifremi Sıfırla</a>
                    </p>
                    <p>Veya aşağıdaki linki tarayıcınıza kopyalayıp yapıştırabilirsiniz:</p>
                    <p style="word-break: break-all; color: #667eea;">' . $resetLink . '</p>
                    <p><strong>Not:</strong> Bu link 1 saat süreyle geçerlidir. Eğer bu talebi siz yapmadıysanız, bu e-postayı görmezden gelebilirsiniz.</p>
                    <p>Güvenliğiniz için bu linki kimseyle paylaşmayın.</p>
                ';
                
                // E-posta gönder
                $emailSent = sendEmail($user['email'], $emailSubject, $emailMessage);
                
                // Güvenlik: Linki sayfada gösterme, sadece e-posta ile gönder
                if ($emailSent) {
                    $success = 'Şifre sıfırlama linki e-posta adresinize gönderildi. Lütfen e-postanızı kontrol edin.';
                    $resetLink = null; // Linki gösterme
                } else {
                    // E-posta gönderilemediyse genel mesaj göster (linki gösterme)
                    $success = 'Şifre sıfırlama talebiniz alındı. Eğer bu e-posta adresi sistemimizde kayıtlıysa, şifre sıfırlama linki e-posta adresinize gönderilmiştir. Lütfen e-postanızı kontrol edin.';
                    $resetLink = null; // Güvenlik: Linki asla sayfada gösterme
                }
                
            } catch (Exception $e) {
                $error = 'Token oluşturulurken bir hata oluştu. Lütfen tekrar deneyin.';
            }
        } else {
            // Güvenlik için: Kullanıcı bulunamadığında da başarı mesajı göster
            $success = 'Eğer bu e-posta adresi sistemimizde kayıtlıysa, şifre sıfırlama linki e-posta adresinize gönderilmiştir.';
        }
    }
}

$pageTitle = 'Şifremi Unuttum';
$isAuthPage = true;
include __DIR__ . '/views/layouts/header.php';
?>

<div class="auth-container">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-header">
                    <h1>Şifremi Unuttum</h1>
                    <p>E-posta adresinizi girerek şifre sıfırlama linki alabilirsiniz</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <?php echo $success; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($success)): ?>
                <form method="POST" action="<?php echo url('forgot-password'); ?>" class="auth-form">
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
                                required
                                autocomplete="email"
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <span>Şifre Sıfırlama Linki Gönder</span>
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
                <?php endif; ?>

                <div class="auth-divider">
                    <span>veya</span>
                </div>

                <div class="auth-footer">
                    <p>Şifrenizi hatırladınız mı? <a href="<?php echo url('login'); ?>">Giriş Yap</a></p>
                    <p>Hesabınız yok mu? <a href="<?php echo url('register'); ?>">Hemen Kayıt Ol</a></p>
                </div>
            </div>
        </div>
    </div>
</div>


<?php include __DIR__ . '/views/layouts/footer.php'; ?>

