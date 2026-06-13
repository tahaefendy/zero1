<?php
require __DIR__ . '/includes/init.php';

// Giriş kontrolü
if (!isLoggedIn()) {
    setFlashMessage('error', 'Bu sayfaya erişmek için giriş yapmalısınız.');
    redirect('login?redirect=account');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$success = '';
$error = '';

// Kullanıcı bilgilerini çek
$user = $db->fetch(
    "SELECT id, email, first_name, last_name, phone, created_at FROM users WHERE id = ?",
    [$userId]
);

if (!$user) {
    setFlashMessage('error', 'Kullanıcı bilgileri bulunamadı.');
    redirect('logout');
}

// Kayıtlı adresleri çek
$savedAddresses = $db->fetchAll(
    "SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
    [$userId]
);

// Form verilerini başlat
$formData = [
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'email' => $user['email'],
    'phone' => $user['phone'] ?? ''
];

// Adres işlemleri (ekleme, düzenleme, silme, varsayılan seçme)
$addressAction = $_GET['address_action'] ?? '';
$addressId = isset($_GET['address_id']) ? (int)$_GET['address_id'] : 0;

if ($addressAction === 'delete' && $addressId > 0) {
    // CSRF token kontrolü
    if (isset($_GET['token']) && verifyCsrfToken($_GET['token'])) {
        $address = $db->fetch("SELECT id FROM addresses WHERE id = ? AND user_id = ?", [$addressId, $userId]);
        if ($address) {
            $db->query("DELETE FROM addresses WHERE id = ? AND user_id = ?", [$addressId, $userId]);
            setFlashMessage('success', 'Adres başarıyla silindi.');
            redirect('account');
        }
    }
    redirect('account');
}

if ($addressAction === 'set_default' && $addressId > 0) {
    // CSRF token kontrolü
    if (isset($_GET['token']) && verifyCsrfToken($_GET['token'])) {
        $address = $db->fetch("SELECT id FROM addresses WHERE id = ? AND user_id = ?", [$addressId, $userId]);
        if ($address) {
            // Tüm adreslerin varsayılan durumunu kaldır
            $db->query("UPDATE addresses SET is_default = 0 WHERE user_id = ?", [$userId]);
            // Seçili adresi varsayılan yap
            $db->query("UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?", [$addressId, $userId]);
            setFlashMessage('success', 'Varsayılan adres güncellendi.');
            redirect('account');
        }
    }
    redirect('account');
}

// POST isteği geldiğinde güncelleme işlemini yap
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Adres ekleme/düzenleme kontrolü
    if (isset($_POST['address_action'])) {
        // CSRF token kontrolü
        checkCsrfToken();
        
        $addressData = [
            'title' => trim($_POST['title'] ?? ''),
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address_line1' => trim($_POST['address_line1'] ?? ''),
            'address_line2' => trim($_POST['address_line2'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'district' => trim($_POST['district'] ?? ''),
            'postal_code' => trim($_POST['postal_code'] ?? ''),
            'country' => trim($_POST['country'] ?? 'Türkiye'),
            'is_default' => isset($_POST['is_default']) ? 1 : 0
        ];
        
        $addressErrors = [];
        
        // Validasyon
        if (empty($addressData['title'])) {
            $addressData['title'] = 'Ev';
        }
        
        if (empty($addressData['first_name'])) {
            $addressErrors[] = 'Ad alanı zorunludur.';
        } elseif (strlen($addressData['first_name']) > 50) {
            $addressErrors[] = 'Ad en fazla 50 karakter olabilir.';
        } elseif (!preg_match('/^[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+$/u', $addressData['first_name'])) {
            $addressErrors[] = 'Ad sadece harf içerebilir.';
        }
        
        if (empty($addressData['last_name'])) {
            $addressErrors[] = 'Soyad alanı zorunludur.';
        } elseif (strlen($addressData['last_name']) > 50) {
            $addressErrors[] = 'Soyad en fazla 50 karakter olabilir.';
        } elseif (!preg_match('/^[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+$/u', $addressData['last_name'])) {
            $addressErrors[] = 'Soyad sadece harf içerebilir.';
        }
        
        if (empty($addressData['phone'])) {
            $addressErrors[] = 'Telefon alanı zorunludur.';
        } elseif (!preg_match('/^[0-9\s\+\-\(\)]+$/', $addressData['phone'])) {
            $addressErrors[] = 'Geçerli bir telefon numarası giriniz.';
        } elseif (strlen($addressData['phone']) > 15) {
            $addressErrors[] = 'Telefon numarası en fazla 15 karakter olabilir.';
        }
        
        if (empty($addressData['address_line1'])) {
            $addressErrors[] = 'Adres satırı 1 zorunludur.';
        } elseif (strlen($addressData['address_line1']) > 255) {
            $addressErrors[] = 'Adres en fazla 255 karakter olabilir.';
        }
        
        if (!empty($addressData['address_line2']) && strlen($addressData['address_line2']) > 255) {
            $addressErrors[] = 'Adres satırı 2 en fazla 255 karakter olabilir.';
        }
        
        if (empty($addressData['city'])) {
            $addressErrors[] = 'Şehir alanı zorunludur.';
        }
        
        if (empty($addressData['district'])) {
            $addressErrors[] = 'İlçe alanı zorunludur.';
        }
        
        if (!empty($addressData['postal_code']) && !preg_match('/^[0-9]{5}$/', $addressData['postal_code'])) {
            $addressErrors[] = 'Posta kodu 5 haneli rakam olmalıdır.';
        }
        
        if (empty($addressErrors)) {
            try {
                if ($_POST['address_action'] === 'edit' && isset($_POST['address_id'])) {
                    $editAddressId = (int)$_POST['address_id'];
                    // Adresin kullanıcıya ait olduğunu kontrol et
                    $existingAddress = $db->fetch("SELECT id FROM addresses WHERE id = ? AND user_id = ?", [$editAddressId, $userId]);
                    if ($existingAddress) {
                        // Eğer varsayılan yapılıyorsa, diğer adreslerin varsayılan durumunu kaldır
                        if ($addressData['is_default']) {
                            $db->query("UPDATE addresses SET is_default = 0 WHERE user_id = ? AND id != ?", [$userId, $editAddressId]);
                        }
                        
                        $db->query(
                            "UPDATE addresses SET title = ?, first_name = ?, last_name = ?, phone = ?, address_line1 = ?, address_line2 = ?, city = ?, district = ?, postal_code = ?, country = ?, is_default = ? WHERE id = ? AND user_id = ?",
                            [
                                $addressData['title'],
                                $addressData['first_name'],
                                $addressData['last_name'],
                                $addressData['phone'],
                                $addressData['address_line1'],
                                !empty($addressData['address_line2']) ? $addressData['address_line2'] : null,
                                $addressData['city'],
                                $addressData['district'],
                                !empty($addressData['postal_code']) ? $addressData['postal_code'] : null,
                                $addressData['country'],
                                $addressData['is_default'],
                                $editAddressId,
                                $userId
                            ]
                        );
                        $success = 'Adres başarıyla güncellendi.';
                    } else {
                        $error = 'Adres bulunamadı.';
                    }
                } else {
                    // Yeni adres ekle
                    // Eğer varsayılan yapılıyorsa veya ilk adres ise, diğer adreslerin varsayılan durumunu kaldır
                    if ($addressData['is_default'] || empty($savedAddresses)) {
                        $db->query("UPDATE addresses SET is_default = 0 WHERE user_id = ?", [$userId]);
                        $addressData['is_default'] = 1;
                    }
                    
                    $db->query(
                        "INSERT INTO addresses (user_id, title, first_name, last_name, phone, address_line1, address_line2, city, district, postal_code, country, is_default) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [
                            $userId,
                            $addressData['title'],
                            $addressData['first_name'],
                            $addressData['last_name'],
                            $addressData['phone'],
                            $addressData['address_line1'],
                            !empty($addressData['address_line2']) ? $addressData['address_line2'] : null,
                            $addressData['city'],
                            $addressData['district'],
                            !empty($addressData['postal_code']) ? $addressData['postal_code'] : null,
                            $addressData['country'],
                            $addressData['is_default']
                        ]
                    );
                    $success = 'Adres başarıyla eklendi.';
                }
                
                // Adresleri yeniden çek
                $savedAddresses = $db->fetchAll(
                    "SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
                    [$userId]
                );
                
            } catch (Exception $e) {
                $error = 'Adres işlemi sırasında bir hata oluştu. Lütfen tekrar deneyin.';
            }
        } else {
            $error = implode('<br>', $addressErrors);
        }
    } else {
    $formData['first_name'] = trim($_POST['first_name'] ?? '');
    $formData['last_name'] = trim($_POST['last_name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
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
        // E-posta kontrolü (başka bir kullanıcı tarafından kullanılıyor mu?)
        $existingUser = $db->fetch(
            "SELECT id FROM users WHERE email = ? AND id != ?",
            [$formData['email'], $userId]
        );
        if ($existingUser) {
            $errors[] = 'Bu e-posta adresi zaten kullanılıyor.';
        }
    }
    
    if (!empty($formData['phone']) && !preg_match('/^[0-9+\-\s()]+$/', $formData['phone'])) {
        $errors[] = 'Geçerli bir telefon numarası giriniz.';
    }
    
    // Şifre değiştirme kontrolü
    $passwordChanged = false;
    if (!empty($currentPassword) || !empty($newPassword) || !empty($confirmPassword)) {
        if (empty($currentPassword)) {
            $errors[] = 'Mevcut şifrenizi girmelisiniz.';
        } elseif (empty($newPassword)) {
            $errors[] = 'Yeni şifre alanı zorunludur.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'Yeni şifre en az 6 karakter olmalıdır.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Yeni şifreler eşleşmiyor.';
        } else {
            // Mevcut şifre kontrolü
            $currentUser = $db->fetch("SELECT password FROM users WHERE id = ?", [$userId]);
            if (!password_verify($currentPassword, $currentUser['password'])) {
                $errors[] = 'Mevcut şifreniz hatalı.';
            } else {
                $passwordChanged = true;
            }
        }
    }
    
    // Hata yoksa güncelleme işlemini yap
    if (empty($errors)) {
        try {
            if ($passwordChanged) {
                // Şifre ile birlikte güncelle
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $db->query(
                    "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, password = ? WHERE id = ?",
                    [
                        $formData['first_name'],
                        $formData['last_name'],
                        $formData['email'],
                        !empty($formData['phone']) ? $formData['phone'] : null,
                        $hashedPassword,
                        $userId
                    ]
                );
                $success = 'Hesap bilgileriniz ve şifreniz başarıyla güncellendi.';
            } else {
                // Sadece bilgileri güncelle
                $db->query(
                    "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?",
                    [
                        $formData['first_name'],
                        $formData['last_name'],
                        $formData['email'],
                        !empty($formData['phone']) ? $formData['phone'] : null,
                        $userId
                    ]
                );
                $success = 'Hesap bilgileriniz başarıyla güncellendi.';
            }
            
            // Session bilgilerini güncelle
            $_SESSION['user_email'] = $formData['email'];
            $_SESSION['user_name'] = $formData['first_name'] . ' ' . $formData['last_name'];
            
            // Form verilerini yeniden çek
            $user = $db->fetch(
                "SELECT id, email, first_name, last_name, phone, created_at FROM users WHERE id = ?",
                [$userId]
            );
            $formData['phone'] = $user['phone'] ?? '';
            
        } catch (Exception $e) {
            $error = 'Güncelleme işlemi sırasında bir hata oluştu. Lütfen tekrar deneyin.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
    }
}

$pageTitle = 'Hesabım';
include __DIR__ . '/views/layouts/header.php';
?>

<div class="account-section">
    <div class="container">
        <div class="account-wrapper">
            <div class="account-header">
                <h1>Hesabım</h1>
                <p>Hesap bilgilerinizi görüntüleyin ve güncelleyin</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="account-content">
                <div class="account-card">
                    <div class="account-card-header">
                        <h2><i class="fas fa-user"></i> Kişisel Bilgiler</h2>
                    </div>
                    <form method="POST" action="<?php echo url('account'); ?>" class="account-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">Ad</label>
                                <input 
                                    type="text" 
                                    id="first_name" 
                                    name="first_name" 
                                    value="<?php echo e($formData['first_name']); ?>" 
                                    required
                                    placeholder="Adınızı giriniz"
                                >
                            </div>

                            <div class="form-group">
                                <label for="last_name">Soyad</label>
                                <input 
                                    type="text" 
                                    id="last_name" 
                                    name="last_name" 
                                    value="<?php echo e($formData['last_name']); ?>" 
                                    required
                                    placeholder="Soyadınızı giriniz"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">E-posta Adresi</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo e($formData['email']); ?>" 
                                required
                                placeholder="ornek@email.com"
                            >
                        </div>

                        <div class="form-group">
                            <label for="phone">Telefon Numarası</label>
                            <input 
                                type="tel" 
                                id="phone" 
                                name="phone" 
                                value="<?php echo e($formData['phone']); ?>" 
                                placeholder="0555 123 45 67"
                            >
                        </div>

                        <div class="form-group">
                            <label>Üyelik Tarihi</label>
                            <div class="info-text">
                                <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <span>Bilgileri Güncelle</span>
                            <i class="fas fa-save"></i>
                        </button>
                    </form>
                </div>

                <div class="account-card">
                    <div class="account-card-header">
                        <h2><i class="fas fa-lock"></i> Şifre Değiştir</h2>
                    </div>
                    <form method="POST" action="<?php echo url('account'); ?>" class="account-form" id="passwordForm">
                        <input type="hidden" name="first_name" value="<?php echo e($formData['first_name']); ?>">
                        <input type="hidden" name="last_name" value="<?php echo e($formData['last_name']); ?>">
                        <input type="hidden" name="email" value="<?php echo e($formData['email']); ?>">
                        <input type="hidden" name="phone" value="<?php echo e($formData['phone']); ?>">

                        <div class="form-group">
                            <label for="current_password">Mevcut Şifre</label>
                            <div class="input-wrapper">
                                <input 
                                    type="password" 
                                    id="current_password" 
                                    name="current_password" 
                                    placeholder="Mevcut şifrenizi giriniz"
                                >
                                <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                                    <i class="fas fa-eye" id="current_password-toggle-icon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_password">Yeni Şifre</label>
                            <div class="input-wrapper">
                                <input 
                                    type="password" 
                                    id="new_password" 
                                    name="new_password" 
                                    placeholder="Yeni şifrenizi giriniz (min. 6 karakter)"
                                    minlength="6"
                                >
                                <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                    <i class="fas fa-eye" id="new_password-toggle-icon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Yeni Şifre (Tekrar)</label>
                            <div class="input-wrapper">
                                <input 
                                    type="password" 
                                    id="confirm_password" 
                                    name="confirm_password" 
                                    placeholder="Yeni şifrenizi tekrar giriniz"
                                    minlength="6"
                                >
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye" id="confirm_password-toggle-icon"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <span>Şifreyi Güncelle</span>
                            <i class="fas fa-key"></i>
                        </button>
                    </form>
                </div>

                <!-- Adresler Bölümü -->
                <div class="account-card">
                    <div class="account-card-header">
                        <h2><i class="fas fa-map-marker-alt"></i> Adreslerim</h2>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleAddressForm()">
                            <i class="fas fa-plus"></i> Yeni Adres Ekle
                        </button>
                    </div>

                    <!-- Adres Ekleme/Düzenleme Formu -->
                    <div class="address-form-container" id="addressFormContainer" style="display: none;">
                        <?php
                        $editingAddress = null;
                        if ($addressAction === 'edit' && $addressId > 0) {
                            $editingAddress = $db->fetch("SELECT * FROM addresses WHERE id = ? AND user_id = ?", [$addressId, $userId]);
                        }
                        ?>
                        <form method="POST" action="<?php echo url('account'); ?>" class="account-form" id="addressForm">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="address_action" value="<?php echo $editingAddress ? 'edit' : 'add'; ?>">
                            <?php if ($editingAddress): ?>
                                <input type="hidden" name="address_id" value="<?php echo $editingAddress['id']; ?>">
                            <?php endif; ?>

                            <div class="form-group">
                                <label for="address_title">Adres Başlığı</label>
                                <input 
                                    type="text" 
                                    id="address_title" 
                                    name="title" 
                                    value="<?php echo e($editingAddress['title'] ?? 'Ev'); ?>"
                                    placeholder="Örn: Ev, İş, vb."
                                    maxlength="50"
                                >
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="address_first_name">Ad <span class="required">*</span></label>
                                    <input 
                                        type="text" 
                                        id="address_first_name" 
                                        name="first_name" 
                                        value="<?php echo e($editingAddress['first_name'] ?? $user['first_name']); ?>"
                                        placeholder="Adınız"
                                        maxlength="50"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label for="address_last_name">Soyad <span class="required">*</span></label>
                                    <input 
                                        type="text" 
                                        id="address_last_name" 
                                        name="last_name" 
                                        value="<?php echo e($editingAddress['last_name'] ?? $user['last_name']); ?>"
                                        placeholder="Soyadınız"
                                        maxlength="50"
                                        required
                                    >
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address_phone">Telefon <span class="required">*</span></label>
                                <input 
                                    type="tel" 
                                    id="address_phone" 
                                    name="phone" 
                                    value="<?php echo e($editingAddress['phone'] ?? $user['phone'] ?? ''); ?>"
                                    placeholder="0555 123 45 67"
                                    maxlength="15"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="address_line1">Adres Satırı 1 <span class="required">*</span></label>
                                <input 
                                    type="text" 
                                    id="address_line1" 
                                    name="address_line1" 
                                    value="<?php echo e($editingAddress['address_line1'] ?? ''); ?>"
                                    placeholder="Mahalle, Sokak, Bina No"
                                    maxlength="255"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="address_line2">Adres Satırı 2</label>
                                <input 
                                    type="text" 
                                    id="address_line2" 
                                    name="address_line2" 
                                    value="<?php echo e($editingAddress['address_line2'] ?? ''); ?>"
                                    placeholder="Daire No, Kat, vb. (Opsiyonel)"
                                    maxlength="255"
                                >
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="address_city">Şehir <span class="required">*</span></label>
                                    <select 
                                        id="address_city" 
                                        name="city" 
                                        class="checkout-form-input" 
                                        required
                                    >
                                        <option value="">İl Seçiniz</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="address_district">İlçe <span class="required">*</span></label>
                                    <select 
                                        id="address_district" 
                                        name="district" 
                                        class="checkout-form-input" 
                                        required
                                        disabled
                                    >
                                        <option value="">Önce bir il seçiniz</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address_postal_code">Posta Kodu</label>
                                <input 
                                    type="text" 
                                    id="address_postal_code" 
                                    name="postal_code" 
                                    value="<?php echo e($editingAddress['postal_code'] ?? ''); ?>"
                                    placeholder="34000"
                                    maxlength="5"
                                    pattern="[0-9]{5}"
                                    inputmode="numeric"
                                >
                            </div>

                            <div class="form-group">
                                <label for="address_country">Ülke</label>
                                <input 
                                    type="text" 
                                    id="address_country" 
                                    name="country" 
                                    value="<?php echo e($editingAddress['country'] ?? 'Türkiye'); ?>"
                                    maxlength="50"
                                    readonly
                                >
                            </div>

                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input 
                                        type="checkbox" 
                                        id="address_is_default" 
                                        name="is_default" 
                                        value="1"
                                        <?php echo ($editingAddress && $editingAddress['is_default']) || empty($savedAddresses) ? 'checked' : ''; ?>
                                    >
                                    <span>Varsayılan adres olarak ayarla</span>
                                </label>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <span><?php echo $editingAddress ? 'Adresi Güncelle' : 'Adresi Kaydet'; ?></span>
                                    <i class="fas fa-save"></i>
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="toggleAddressForm()">
                                    <span>İptal</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Adres Listesi -->
                    <div class="addresses-list">
                        <?php if (empty($savedAddresses)): ?>
                            <div class="empty-state">
                                <i class="fas fa-map-marker-alt"></i>
                                <p>Henüz kayıtlı adresiniz yok.</p>
                                <p>Yukarıdaki "Yeni Adres Ekle" butonuna tıklayarak adres ekleyebilirsiniz.</p>
                            </div>
                        <?php else: ?>
                            <div class="addresses-grid">
                                <?php foreach ($savedAddresses as $address): ?>
                                    <div class="address-card <?php echo $address['is_default'] ? 'default-address' : ''; ?>">
                                        <div class="address-card-header">
                                            <h3>
                                                <?php echo e($address['title']); ?>
                                                <?php if ($address['is_default']): ?>
                                                    <span class="default-badge">Varsayılan</span>
                                                <?php endif; ?>
                                            </h3>
                                            <div class="address-actions">
                                                <?php if (!$address['is_default']): ?>
                                                    <a href="<?php echo url('account?address_action=set_default&address_id=' . $address['id'] . '&token=' . generateCsrfToken()); ?>" 
                                                       class="btn-icon" 
                                                       title="Varsayılan Yap"
                                                       onclick="return confirm('Bu adresi varsayılan adres olarak ayarlamak istediğinize emin misiniz?');">
                                                        <i class="fas fa-star"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?php echo url('account?address_action=edit&address_id=' . $address['id']); ?>" 
                                                   class="btn-icon" 
                                                   title="Düzenle">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="<?php echo url('account?address_action=delete&address_id=' . $address['id'] . '&token=' . generateCsrfToken()); ?>" 
                                                   class="btn-icon btn-danger" 
                                                   title="Sil"
                                                   onclick="return confirm('Bu adresi silmek istediğinize emin misiniz?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="address-card-body">
                                            <p><strong><?php echo e($address['first_name'] . ' ' . $address['last_name']); ?></strong></p>
                                            <p><?php echo e($address['phone']); ?></p>
                                            <p>
                                                <?php echo e($address['address_line1']); ?>
                                                <?php if (!empty($address['address_line2'])): ?>
                                                    <br><?php echo e($address['address_line2']); ?>
                                                <?php endif; ?>
                                            </p>
                                            <p>
                                                <?php echo e($address['district'] . ' / ' . $address['city']); ?>
                                                <?php if (!empty($address['postal_code'])): ?>
                                                    <br><?php echo e($address['postal_code']); ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
// JSON dosyası URL'i (API Yedeği ile)
const turkiyeIllerIlcelerUrl = '<?php echo url("public/data/turkiye-iller-ilceler.json"); ?>';

function fetchCitiesAndDistricts() {
    return fetch('https://turkiyeapi.dev/api/v1/provinces')
        .then(response => {
            if (!response.ok) {
                throw new Error('API HTTP Error: ' + response.status);
            }
            return response.json();
        })
        .then(res => {
            if (res.status === 'OK' && res.data) {
                const iller = res.data.map(il => ({
                    id: il.id,
                    il_adi: il.name,
                    ilceler: Array.isArray(il.districts)
                        ? il.districts.map(d => d.name)
                        : []
                }));
                // Türkçe harflere duyarlı alfabetik sıralama (Ç, Ğ, İ, Ö, Ş, Ü dahil)
                iller.sort((a, b) => a.il_adi.localeCompare(b.il_adi, 'tr', { sensitivity: 'base' }));
                return { iller };
            }
            throw new Error('API status is not OK');
        })
        .catch(err => {
            console.warn('Turkey API connection failed, falling back to local JSON:', err);
            return fetch(turkiyeIllerIlcelerUrl)
                .then(response => response.json())
                .then(localData => {
                    // Veriyi normalize et (hem doğrudan dizi hem de iller key'li obje yapısını destekler)
                    let rawList = [];
                    if (Array.isArray(localData)) {
                        rawList = localData;
                    } else if (localData && Array.isArray(localData.iller)) {
                        rawList = localData.iller;
                    }
                    
                    const iller = rawList.map(il => {
                        let normalisedDistricts = [];
                        if (Array.isArray(il.ilceler)) {
                            normalisedDistricts = il.ilceler.map(d => {
                                if (typeof d === 'string') return d;
                                if (d && typeof d === 'object') {
                                    return d.ilce_adi || d.name || String(d);
                                }
                                return String(d);
                            });
                        }
                        return {
                            id: il.id,
                            il_adi: il.il_adi || il.name || '',
                            ilceler: normalisedDistricts
                        };
                    });
                    
                    // Türkçe harflere duyarlı alfabetik sıralama (Ç, Ğ, İ, Ö, Ş, Ü dahil)
                    iller.sort((a, b) => a.il_adi.localeCompare(b.il_adi, 'tr', { sensitivity: 'base' }));
                    return { iller };
                });
        });
}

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

function toggleAddressForm() {
    const container = document.getElementById('addressFormContainer');
    if (container) {
        container.style.display = container.style.display === 'none' ? 'block' : 'none';
        if (container.style.display === 'block') {
            loadCitiesAndDistricts();
        }
    }
}

// İl ve İlçe Yükleme Fonksiyonu
function loadCitiesAndDistricts() {
    const citySelect = document.getElementById('address_city');
    const districtSelect = document.getElementById('address_district');
    
    if (!citySelect || !districtSelect) return;
    
    const savedCity = '<?php echo e($editingAddress["city"] ?? ""); ?>';
    const savedDistrict = '<?php echo e($editingAddress["district"] ?? ""); ?>';
    
    // JSON dosyasını yükle
    fetchCitiesAndDistricts()
        .then(data => {
            // İlleri dropdown'a ekle
            data.iller.forEach(il => {
                const option = document.createElement('option');
                option.value = il.il_adi;
                option.setAttribute('data-il-id', il.id);
                option.textContent = il.il_adi;
                if (savedCity && il.il_adi === savedCity) {
                    option.selected = true;
                }
                citySelect.appendChild(option);
            });
            
            // Eğer kaydedilmiş şehir varsa, ilçeleri yükle
            if (savedCity) {
                loadDistrictsForCity(savedCity, savedDistrict);
            }
            
            // İl değiştiğinde ilçeleri güncelle
            citySelect.addEventListener('change', function() {
                const selectedCity = this.value;
                if (selectedCity) {
                    loadDistrictsForCity(selectedCity);
                } else {
                    districtSelect.innerHTML = '<option value="">Önce bir il seçiniz</option>';
                    districtSelect.disabled = true;
                }
            });
        })
        .catch(error => {
            console.error('İl ve ilçe verileri yüklenirken hata oluştu:', error);
        });
}

// Seçilen ile göre ilçeleri yükle
function loadDistrictsForCity(cityName, selectedDistrict = '') {
    const citySelect = document.getElementById('address_city');
    const districtSelect = document.getElementById('address_district');
    
    if (!citySelect || !districtSelect) return;
    
    fetchCitiesAndDistricts()
        .then(data => {
            const selectedCity = data.iller.find(il => il.il_adi === cityName);
            
            if (selectedCity) {
                districtSelect.innerHTML = '<option value="">İlçe Seçiniz</option>';
                districtSelect.disabled = false;
                
                selectedCity.ilceler.forEach(ilce => {
                    const option = document.createElement('option');
                    option.value = ilce;
                    option.textContent = ilce;
                    if (selectedDistrict && ilce === selectedDistrict) {
                        option.selected = true;
                    }
                    districtSelect.appendChild(option);
                });
            }
        })
        .catch(error => {
            console.error('İlçe verileri yüklenirken hata oluştu:', error);
        });
}

// Sayfa yüklendiğinde eğer düzenleme modundaysa formu aç
<?php if ($addressAction === 'edit' && $addressId > 0): ?>
document.addEventListener('DOMContentLoaded', function() {
    toggleAddressForm();
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

