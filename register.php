<?php
require __DIR__ . '/includes/init.php';

// Eğer kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    redirect('');
}

$errors = [];
$formData = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'password' => '',
    'password_confirm' => '',
    'email_notifications' => 0,
    'whatsapp_notifications' => 0,
    'terms_accepted' => 0
];

// POST isteği geldiğinde kayıt işlemini yap
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    checkCsrfToken();
    
    // Rate limiting kontrolü
    $rateLimit = checkRateLimit('register_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 3600); // 1 saatte 5 kayıt
    if (!$rateLimit['allowed']) {
        $errors[] = $rateLimit['message'];
    } else {
    $formData['first_name'] = trim($_POST['first_name'] ?? '');
    $formData['last_name'] = trim($_POST['last_name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $formData['password'] = $_POST['password'] ?? '';
    $formData['password_confirm'] = $_POST['password_confirm'] ?? '';
        $formData['email_notifications'] = isset($_POST['email_notifications']) ? 1 : 0;
        $formData['whatsapp_notifications'] = isset($_POST['whatsapp_notifications']) ? 1 : 0;
        $formData['terms_accepted'] = isset($_POST['terms_accepted']) ? 1 : 0;
    
    // Validasyon
    if (empty($formData['first_name'])) {
        $errors[] = 'Ad alanı zorunludur.';
    } elseif (strlen($formData['first_name']) < 2) {
        $errors[] = 'Ad en az 2 karakter olmalıdır.';
    }
    
    if (empty($formData['last_name'])) {
        $errors[] = 'Soyad alanı zorunludur.';
    } elseif (strlen($formData['last_name']) < 2) {
        $errors[] = 'Soyad en az 2 karakter olmalıdır.';
    }
    
    if (empty($formData['email'])) {
        $errors[] = 'E-posta alanı zorunludur.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi giriniz.';
    } else {
        // E-posta kontrolü
        $db = Database::getInstance();
        $existingUser = $db->fetch("SELECT id FROM users WHERE email = ?", [$formData['email']]);
        if ($existingUser) {
            $errors[] = 'Bu e-posta adresi zaten kullanılıyor.';
        }
    }
    
    if (!empty($formData['phone']) && !preg_match('/^[0-9+\-\s()]+$/', $formData['phone'])) {
        $errors[] = 'Geçerli bir telefon numarası giriniz.';
    }
    
    if (empty($formData['password'])) {
        $errors[] = 'Şifre alanı zorunludur.';
    } else {
        // Güçlü şifre kontrolü
        $passwordErrors = validatePasswordStrength($formData['password']);
        if (!empty($passwordErrors)) {
            $errors = array_merge($errors, $passwordErrors);
        }
    }
    
    if ($formData['password'] !== $formData['password_confirm']) {
        $errors[] = 'Şifreler eşleşmiyor.';
    }
    
    // Üyelik koşulları kontrolü
    if (!$formData['terms_accepted']) {
        $errors[] = 'Üyelik koşullarını ve kişisel verilerin korunmasını kabul etmelisiniz.';
    }
    
    // Hata yoksa kayıt işlemini yap
    if (empty($errors)) {
        $db = Database::getInstance();
        
        try {
            $hashedPassword = password_hash($formData['password'], PASSWORD_DEFAULT);
            
            $db->query(
                "INSERT INTO users (email, password, first_name, last_name, phone, role, status, email_notifications, whatsapp_notifications, terms_accepted) 
                 VALUES (?, ?, ?, ?, ?, 'customer', 'active', ?, ?, ?)",
                [
                    $formData['email'],
                    $hashedPassword,
                    $formData['first_name'],
                    $formData['last_name'],
                    !empty($formData['phone']) ? $formData['phone'] : null,
                    $formData['email_notifications'],
                    $formData['whatsapp_notifications'],
                    $formData['terms_accepted']
                ]
            );
            
            // Başarı mesajı
            setFlashMessage('success', 'Kayıt işlemi başarılı! Giriş yapabilirsiniz.');
            
            // Giriş sayfasına yönlendir
            redirect('login');
            
        } catch (Exception $e) {
            $errors[] = 'Kayıt işlemi sırasında bir hata oluştu. Lütfen tekrar deneyin.';
        }
        }
    }
}

$pageTitle = 'Kayıt Ol';
$isAuthPage = true; // Header için flag
include __DIR__ . '/views/layouts/header.php';
?>

<style>
/* Dynamic Password Strength Indicator Fallback */
.password-strength-container {
    margin-top: 6px !important;
    display: none;
    flex-direction: column !important;
    gap: 6px !important;
}

.password-strength-bar-bg {
    width: 100% !important;
    height: 5px !important;
    background-color: #121612 !important; /* Dark track background */
    border-radius: 3px !important;
    overflow: hidden !important;
}

.password-strength-bar {
    height: 100% !important;
    width: 0%;
    border-radius: 3px !important;
    transition: width 0.3s ease, background-color 0.3s ease !important;
}

/* Strength Colors - Progress bar highlights */
.password-strength-bar.very-weak {
    width: 20% !important;
    background-color: #CC3636 !important;
}

.password-strength-bar.weak {
    width: 40% !important;
    background-color: #E87171 !important;
}

.password-strength-bar.medium {
    width: 60% !important;
    background-color: #f59e0b !important;
}

.password-strength-bar.strong {
    width: 80% !important;
    background-color: #10b981 !important;
}

.password-strength-bar.very-strong {
    width: 100% !important;
    background-color: #10b981 !important;
}

.password-strength-text {
    font-size: 13px !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    transition: color 0.3s ease !important;
    margin-top: 2px !important;
}

.password-strength-text.very-weak { color: #CC3636 !important; }
.password-strength-text.weak { color: #E87171 !important; }
.password-strength-text.medium { color: #f59e0b !important; }
.password-strength-text.strong { color: #10b981 !important; }

/* Password Matching Indicator Fallback */
.password-match-container {
    margin-top: 8px !important;
    display: none;
    align-items: center !important;
    gap: 6px !important;
    font-size: 13px !important;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
}

.password-match-container.match {
    color: #10b981 !important;
}

.password-match-container.mismatch {
    color: #CC3636 !important;
}

.password-match-container span {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    font-size: 13px !important;
}

.password-match-container i {
    font-size: 14px !important;
}
</style>

<div class="auth-container">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-header">
                    <h1>Kayıt Ol</h1>
                    <p>Yeni hesap oluşturarak alışverişe başlayın</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <div><?php echo e($error); ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo url('register'); ?>" class="auth-form">
                    <?php echo csrfField(); ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">Ad</label>
                            <div class="input-wrapper">
                                <i class="fas fa-user input-icon"></i>
                                <input 
                                    type="text" 
                                    id="first_name" 
                                    name="first_name" 
                                    value="<?php echo e($formData['first_name']); ?>" 
                                    placeholder="Adınız"
                                    maxlength="50"
                                    required
                                    autocomplete="given-name"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="last_name">Soyad</label>
                            <div class="input-wrapper">
                                <i class="fas fa-user input-icon"></i>
                                <input 
                                    type="text" 
                                    id="last_name" 
                                    name="last_name" 
                                    value="<?php echo e($formData['last_name']); ?>" 
                                    placeholder="Soyadınız"
                                    maxlength="50"
                                    required
                                    autocomplete="family-name"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">E-posta Adresi</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo e($formData['email']); ?>" 
                                placeholder="ornek@email.com"
                                maxlength="100"
                                required
                                autocomplete="email"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="phone">Telefon (Opsiyonel)</label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone input-icon"></i>
                            <input 
                                type="tel" 
                                id="phone" 
                                name="phone" 
                                value="<?php echo e($formData['phone']); ?>" 
                                placeholder="0555 123 45 67"
                                maxlength="15"
                                autocomplete="tel"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Şifre Oluşturun</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Şifrenizi giriniz"
                                maxlength="128"
                                required
                                autocomplete="new-password"
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye" id="password-toggle-icon"></i>
                            </button>
                        </div>
                        <!-- Şifre Uygunluk Barı -->
                        <div class="password-strength-container" id="password-strength-container">
                            <div class="password-strength-bar-bg">
                                <div id="password-strength-bar" class="password-strength-bar"></div>
                            </div>
                            <div class="password-strength-text" id="password-strength-text">-</div>
                        </div>
                        <small class="form-help">Şifre en az 8 karakter olmalı ve büyük harf, küçük harf, rakam ve özel karakter içermelidir.</small>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">Şifre Tekrar</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input 
                                type="password" 
                                id="password_confirm" 
                                name="password_confirm" 
                                placeholder="Şifrenizi tekrar giriniz"
                                maxlength="128"
                                required
                                autocomplete="new-password"
                            >
                            <button type="button" class="password-toggle" onclick="togglePassword('password_confirm')">
                                <i class="fas fa-eye" id="password_confirm-toggle-icon"></i>
                            </button>
                        </div>
                        <!-- Şifre Eşleşme Bildirimi -->
                        <div class="password-match-container" id="password-match-container">
                            <i id="password-match-icon" class="fas"></i>
                            <span id="password-match-text"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input 
                                type="checkbox" 
                                id="email_notifications" 
                                name="email_notifications" 
                                value="1"
                                <?php echo $formData['email_notifications'] ? 'checked' : ''; ?>
                            >
                            <span>Kampanya, duyuru, bilgilendirmelerden e-posta ile haberdar olmak istiyorum.</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input 
                                type="checkbox" 
                                id="whatsapp_notifications" 
                                name="whatsapp_notifications" 
                                value="1"
                                <?php echo $formData['whatsapp_notifications'] ? 'checked' : ''; ?>
                            >
                            <span>Kampanya, sipariş, duyuru bilgilendirmelerden WhatsApp ile haberdar olmak istiyorum.</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input 
                                type="checkbox" 
                                id="terms_accepted" 
                                name="terms_accepted" 
                                value="1"
                                required
                                <?php echo $formData['terms_accepted'] ? 'checked' : ''; ?>
                            >
                            <span>
                                <a href="<?php echo url('membership-terms'); ?>" target="_blank" class="terms-link">Üyelik koşullarını</a> ve 
                                <a href="<?php echo url('terms'); ?>" target="_blank" class="terms-link">kişisel verilerimin korunmasını</a> kabul ediyorum.
                            </span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <span>Kayıt Ol</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-divider">
                    <span>veya</span>
                </div>

                <div class="auth-footer">
                    <p>Zaten hesabınız var mı? <a href="<?php echo url('login'); ?>">Giriş Yap</a></p>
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

// Checkbox içindeki linklerin tıklanmasında checkbox'ın işaretlenmemesi için
document.addEventListener('DOMContentLoaded', function() {
    const termsLinks = document.querySelectorAll('.terms-link');
    termsLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.stopPropagation(); // Checkbox'a tıklama event'ini engelle
        });
    });

    // Şifre gücü ve eşleşme kontrolü öğeleri
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirm');
    
    const strengthContainer = document.getElementById('password-strength-container');
    const strengthText = document.getElementById('password-strength-text');
    const strengthBar = document.getElementById('password-strength-bar');
    
    const matchContainer = document.getElementById('password-match-container');
    const matchText = document.getElementById('password-match-text');
    const matchIcon = document.getElementById('password-match-icon');
    
    const registerForm = document.querySelector('.auth-form');

    // Şifre gücünü hesapla
    function evaluatePasswordStrength(password) {
        let score = 0;
        if (password.length >= 8) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^A-Za-z0-9]/.test(password)) score++;
        return score;
    }

    // Şifre gücü barını güncelle
    function updateStrengthIndicator() {
        const password = passwordInput.value;
        
        // Temizle
        strengthBar.className = 'password-strength-bar';
        strengthText.className = 'password-strength-text';
        
        if (password.length === 0) {
            strengthContainer.style.display = 'none';
            return;
        }
        
        strengthContainer.style.display = 'flex';
        const score = evaluatePasswordStrength(password);
        
        if (score <= 1) {
            strengthText.textContent = 'Çok Zayıf';
            strengthText.classList.add('very-weak');
            strengthBar.classList.add('very-weak');
        } else if (score === 2) {
            strengthText.textContent = 'Zayıf';
            strengthText.classList.add('weak');
            strengthBar.classList.add('weak');
        } else if (score === 3) {
            strengthText.textContent = 'Orta';
            strengthText.classList.add('medium');
            strengthBar.classList.add('medium');
        } else if (score === 4) {
            strengthText.textContent = 'Güçlü';
            strengthText.classList.add('strong');
            strengthBar.classList.add('strong');
        } else if (score === 5) {
            strengthText.textContent = 'Çok Güçlü';
            strengthText.classList.add('strong');
            strengthBar.classList.add('very-strong');
        }
    }

    // Şifre eşleşmesini kontrol et
    let hasAttemptedSubmit = false;

    function checkPasswordMatch() {
        const password = passwordInput.value;
        const confirm = passwordConfirmInput.value;
        
        if (confirm.length === 0) {
            matchContainer.style.display = 'none';
            if (!hasAttemptedSubmit) {
                passwordInput.classList.remove('input-error', 'input-success');
                passwordConfirmInput.classList.remove('input-error', 'input-success');
            }
            return;
        }
        
        matchContainer.style.display = 'flex';
        
        if (password === confirm) {
            matchContainer.className = 'password-match-container match';
            matchText.textContent = 'Şifreler eşleşti.';
            matchIcon.className = 'fas fa-check-circle';
            
            passwordInput.classList.remove('input-error');
            passwordConfirmInput.classList.remove('input-error');
            passwordInput.classList.add('input-success');
            passwordConfirmInput.classList.add('input-success');
        } else {
            matchContainer.className = 'password-match-container mismatch';
            matchText.textContent = 'Şifreler eşleşmiyor!';
            matchIcon.className = 'fas fa-times-circle';
            
            passwordInput.classList.remove('input-success');
            passwordConfirmInput.classList.remove('input-success');
            
            // Eğer kullanıcı şifre tekrarını yazmayı bitirdiyse veya daha önce göndermeyi denediyse kırmızı yap
            if (hasAttemptedSubmit || confirm.length >= password.length) {
                passwordInput.classList.add('input-error');
                passwordConfirmInput.classList.add('input-error');
            }
        }
    }

    // Olay dinleyicileri
    passwordInput.addEventListener('input', function() {
        updateStrengthIndicator();
        checkPasswordMatch();
    });
    
    passwordConfirmInput.addEventListener('input', checkPasswordMatch);
    
    // Blur durumunda da hata kenarlığını kontrol et
    passwordConfirmInput.addEventListener('blur', function() {
        const password = passwordInput.value;
        const confirm = passwordConfirmInput.value;
        if (confirm.length > 0 && password !== confirm) {
            passwordInput.classList.add('input-error');
            passwordConfirmInput.classList.add('input-error');
        }
    });

    // Form gönderme kontrolü
    registerForm.addEventListener('submit', function(e) {
        const password = passwordInput.value;
        const confirm = passwordConfirmInput.value;
        
        if (password !== confirm) {
            e.preventDefault(); // Formun gönderilmesini engelle
            
            hasAttemptedSubmit = true;
            
            // Kırmızı hata durumlarını tetikle
            passwordInput.classList.remove('input-success');
            passwordConfirmInput.classList.remove('input-success');
            passwordInput.classList.add('input-error');
            passwordConfirmInput.classList.add('input-error');
            
            matchContainer.style.display = 'flex';
            matchContainer.className = 'password-match-container mismatch';
            matchText.textContent = 'Şifreler eşleşmiyor!';
            matchIcon.className = 'fas fa-times-circle';
            
            // Hatalı alana odaklan ve sayfayı oraya kaydır
            passwordConfirmInput.focus();
            passwordConfirmInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

