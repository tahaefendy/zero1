<?php
require __DIR__ . '/includes/init.php';

$db = Database::getInstance();

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session ID oluştur veya al
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}
$sessionId = $_SESSION['session_id'];

// Kullanıcı ID'si (giriş yapmışsa)
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$isGuest = !isLoggedIn();

// Sepet kontrolü
if ($userId) {
    $cartItems = $db->fetchAll(
        "SELECT 
            c.id as cart_id,
            c.product_id,
            c.quantity,
            c.attribute_id,
            p.name,
            p.slug,
            p.price,
            p.compare_price,
            p.sku,
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('renk', 'color') LIMIT 1) as color,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('beden', 'size') LIMIT 1) as size
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC",
        [$userId]
    );
} else {
    $cartItems = $db->fetchAll(
        "SELECT 
            c.id as cart_id,
            c.product_id,
            c.quantity,
            c.attribute_id,
            p.name,
            p.slug,
            p.price,
            p.compare_price,
            p.sku,
            (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('renk', 'color') LIMIT 1) as color,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('beden', 'size') LIMIT 1) as size
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ? AND c.user_id IS NULL
        ORDER BY c.created_at DESC",
        [$sessionId]
    );
}

if (empty($cartItems)) {
    setFlashMessage('error', 'Sepetiniz boş. Lütfen önce ürün ekleyin.');
    redirect('cart');
}

// Toplam hesapla
$subtotal = 0;
$originalSubtotal = 0;
foreach ($cartItems as &$item) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $subtotal += $item['subtotal'];
    
    $originalPrice = $item['compare_price'] && $item['compare_price'] > $item['price'] 
        ? $item['compare_price'] 
        : $item['price'];
    $originalSubtotal += $originalPrice * $item['quantity'];
    
    $item['image_url'] = imageUrl($item['image'] ?? '');
}

$freeShippingThreshold = 2000;
$shippingCost = $subtotal >= $freeShippingThreshold ? 0 : 99.99;
$total = $subtotal + $shippingCost;

// Kullanıcı bilgilerini al (giriş yapmışsa)
$user = null;
$savedAddresses = [];
if ($userId) {
    $user = $db->fetch(
        "SELECT first_name, last_name, email, phone FROM users WHERE id = ?",
        [$userId]
    );
    
    // Kayıtlı adresleri al
    $savedAddresses = $db->fetchAll(
        "SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
        [$userId]
    );
}

// Form işleme
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$errors = [];
$addressData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['step']) && $_POST['step'] == 1) {
        // CSRF token kontrolü
        checkCsrfToken();
        // Adres bilgileri doğrulama
        $addressData = [
            'title' => trim($_POST['title'] ?? ''),
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'address_line1' => trim($_POST['address_line1'] ?? ''),
            'address_line2' => trim($_POST['address_line2'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'district' => trim($_POST['district'] ?? ''),
            'postal_code' => trim($_POST['postal_code'] ?? ''),
            'country' => trim($_POST['country'] ?? 'Türkiye'),
        ];
        
        // Validasyon
        if (empty($addressData['first_name'])) {
            $errors['first_name'] = 'Ad alanı zorunludur.';
        } elseif (strlen($addressData['first_name']) > 50) {
            $errors['first_name'] = 'Ad en fazla 50 karakter olabilir.';
        } elseif (!preg_match('/^[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+$/u', $addressData['first_name'])) {
            $errors['first_name'] = 'Ad sadece harf içerebilir.';
        }
        
        if (empty($addressData['last_name'])) {
            $errors['last_name'] = 'Soyad alanı zorunludur.';
        } elseif (strlen($addressData['last_name']) > 50) {
            $errors['last_name'] = 'Soyad en fazla 50 karakter olabilir.';
        } elseif (!preg_match('/^[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+$/u', $addressData['last_name'])) {
            $errors['last_name'] = 'Soyad sadece harf içerebilir.';
        }
        
        if ($isGuest && empty($addressData['email'])) {
            $errors['email'] = 'E-posta alanı zorunludur.';
        } elseif ($isGuest && !filter_var($addressData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Geçerli bir e-posta adresi giriniz.';
        } elseif ($isGuest && strlen($addressData['email']) > 100) {
            $errors['email'] = 'E-posta en fazla 100 karakter olabilir.';
        }
        
        if (empty($addressData['phone'])) {
            $errors['phone'] = 'Telefon alanı zorunludur.';
        } elseif (!preg_match('/^[0-9\s\+\-\(\)]+$/', $addressData['phone'])) {
            $errors['phone'] = 'Geçerli bir telefon numarası giriniz.';
        } elseif (strlen($addressData['phone']) > 15) {
            $errors['phone'] = 'Telefon numarası en fazla 15 karakter olabilir.';
        }
        
        if (empty($addressData['address_line1'])) {
            $errors['address_line1'] = 'Adres satırı 1 zorunludur.';
        } elseif (strlen($addressData['address_line1']) > 255) {
            $errors['address_line1'] = 'Adres en fazla 255 karakter olabilir.';
        }
        
        if (!empty($addressData['address_line2']) && strlen($addressData['address_line2']) > 255) {
            $errors['address_line2'] = 'Adres satırı 2 en fazla 255 karakter olabilir.';
        }
        
        if (!empty($addressData['title']) && strlen($addressData['title']) > 50) {
            $errors['title'] = 'Adres başlığı en fazla 50 karakter olabilir.';
        }
        
        if (!empty($addressData['postal_code']) && !preg_match('/^[0-9]{5}$/', $addressData['postal_code'])) {
            $errors['postal_code'] = 'Posta kodu 5 haneli rakam olmalıdır.';
        }
        
        if (empty($addressData['city'])) {
            $errors['city'] = 'Şehir alanı zorunludur.';
        }
        
        if (empty($addressData['district'])) {
            $errors['district'] = 'İlçe alanı zorunludur.';
        }
        
        if (empty($errors)) {
            // Adresi kaydet (sadece giriş yapmış kullanıcılar için)
            if ($userId) {
                $isDefault = empty($savedAddresses) ? 1 : 0;
                
                $db->query(
                    "INSERT INTO addresses (user_id, title, first_name, last_name, phone, address_line1, address_line2, city, district, postal_code, country, is_default) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $userId,
                        $addressData['title'] ?: 'Ev',
                        $addressData['first_name'],
                        $addressData['last_name'],
                        $addressData['phone'],
                        $addressData['address_line1'],
                        $addressData['address_line2'],
                        $addressData['city'],
                        $addressData['district'],
                        $addressData['postal_code'],
                        $addressData['country'],
                        $isDefault
                    ]
                );
            }
            
            // Session'a adres bilgilerini kaydet
            $_SESSION['checkout_address'] = $addressData;
            $step = 2;
        }
    } elseif (isset($_POST['step']) && $_POST['step'] == 2) {
        // Ödeme işlemi
        if (!isset($_SESSION['checkout_address'])) {
            setFlashMessage('error', 'Lütfen önce adres bilgilerinizi giriniz.');
            redirect('checkout');
        }
        
        $paymentMethod = $_POST['payment_method'] ?? '';
        
        if (empty($paymentMethod)) {
            $errors['payment_method'] = 'Lütfen bir ödeme yöntemi seçiniz.';
        } else {
            // Sipariş oluştur
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
            $addressData = $_SESSION['checkout_address'];
            $shippingAddress = json_encode($addressData, JSON_UNESCAPED_UNICODE);
            
            // Misafir kullanıcı için e-posta al
            $guestEmail = null;
            if ($isGuest && isset($addressData['email'])) {
                $guestEmail = $addressData['email'];
            } elseif ($isGuest && isset($_POST['guest_email'])) {
                $guestEmail = trim($_POST['guest_email']);
            }
            
            try {
                $db->beginTransaction();
                
                // Sipariş oluştur
                $db->query(
                    "INSERT INTO orders (order_number, user_id, guest_email, status, subtotal, shipping_cost, total_amount, shipping_address, payment_method, payment_status) 
                     VALUES (?, ?, ?, 'pending', ?, ?, ?, ?, ?, 'pending')",
                    [
                        $orderNumber,
                        $userId,
                        $guestEmail,
                        $subtotal,
                        $shippingCost,
                        $total,
                        $shippingAddress,
                        $paymentMethod,
                    ]
                );
                
                $orderId = $db->lastInsertId();
                
                // Sipariş detaylarını ekle ve stok güncelle
                foreach ($cartItems as $item) {
                    $attributeInfo = [];
                    if ($item['color']) $attributeInfo['color'] = $item['color'];
                    if ($item['size']) $attributeInfo['size'] = $item['size'];
                    
                    $db->query(
                        "INSERT INTO order_items (order_id, product_id, product_name, product_sku, quantity, unit_price, total_price, attribute_info) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                        [
                            $orderId,
                            $item['product_id'],
                            $item['name'],
                            $item['sku'],
                            $item['quantity'],
                            $item['price'],
                            $item['subtotal'],
                            json_encode($attributeInfo, JSON_UNESCAPED_UNICODE)
                        ]
                    );
                    
                    // Beden stokunu düşür
                    if (!empty($item['size'])) {
                        $size = trim($item['size']);
                        // Beden stokunu güncelle
                        $db->query(
                            "UPDATE product_attributes 
                             SET stock_quantity = GREATEST(0, stock_quantity - ?) 
                             WHERE product_id = ? 
                             AND attribute_name IN ('beden', 'size') 
                             AND attribute_value = ?",
                            [$item['quantity'], $item['product_id'], $size]
                        );
                    }
                }
                
                // Sepeti temizle
                if ($userId) {
                    $db->query("DELETE FROM cart WHERE user_id = ?", [$userId]);
                } else {
                    $db->query("DELETE FROM cart WHERE session_id = ? AND user_id IS NULL", [$sessionId]);
                }
                
                $db->commit();
                
                // Session'dan adres bilgisini temizle
                unset($_SESSION['checkout_address']);
                
                // Başarı mesajı
                setFlashMessage('success', 'Siparişiniz başarıyla oluşturuldu! Sipariş numaranız: ' . $orderNumber);
                
                if ($userId) {
                    redirect('account');
                } else {
                    redirect('');
                }
                
            } catch (Exception $e) {
                $db->rollback();
                $errors['general'] = 'Sipariş oluşturulurken bir hata oluştu. Lütfen tekrar deneyiniz.';
            }
        }
    }
}

// Eğer adres bilgisi session'da varsa, 2. adıma geç
if (isset($_SESSION['checkout_address']) && $step == 1) {
    $step = 2;
    $addressData = $_SESSION['checkout_address'];
}

// Varsayılan değerler
if (empty($addressData) && $user) {
    $addressData = [
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'phone' => $user['phone'] ?? '',
    ];
}

$pageTitle = 'Ödeme';
$isAuthPage = true; // Header için flag (login sayfasındaki gibi)
include __DIR__ . '/views/layouts/header.php';
?>

<!-- Guest Checkout Modal -->
<?php if ($isGuest): ?>
<div class="guest-checkout-modal" id="guestCheckoutModal">
    <div class="guest-checkout-modal-overlay"></div>
    <div class="guest-checkout-modal-content">
        <div class="guest-checkout-modal-header">
            <h2>Giriş Yap veya Devam Et</h2>
            <p>Hesabınızla giriş yaparak siparişlerinizi takip edebilir veya üye olmadan devam edebilirsiniz.</p>
        </div>
        <div class="guest-checkout-modal-actions">
            <a href="<?php echo url('login?redirect=' . urlencode('checkout')); ?>" class="btn-guest-login">
                <i class="fas fa-sign-in-alt"></i>
                Giriş Yap
            </a>
            <button type="button" class="btn-guest-continue" onclick="closeGuestModal()">
                <i class="fas fa-arrow-right"></i>
                Üye Olmadan Devam Et
            </button>
        </div>
        <div class="guest-checkout-modal-benefits">
            <div class="guest-benefit-item">
                <i class="fas fa-check-circle"></i>
                <span>Hızlı sipariş verme</span>
            </div>
            <div class="guest-benefit-item">
                <i class="fas fa-check-circle"></i>
                <span>Sipariş takibi</span>
            </div>
            <div class="guest-benefit-item">
                <i class="fas fa-check-circle"></i>
                <span>Özel indirimler</span>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<section class="checkout-page-section">
    <div class="container">
        <!-- Checkout Steps -->
        <div class="checkout-steps">
            <div class="checkout-step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                <div class="checkout-step-number">1</div>
                <div class="checkout-step-label">Adres Bilgileri</div>
            </div>
            <div class="checkout-step-connector"></div>
            <div class="checkout-step <?php echo $step >= 2 ? 'active' : ''; ?>">
                <div class="checkout-step-number">2</div>
                <div class="checkout-step-label">Ödeme</div>
            </div>
        </div>

        <div class="checkout-page-wrapper">
            <!-- Sol Taraf: Form -->
            <div class="checkout-form-wrapper">
                <!-- Adres Bilgileri Formu -->
                <div class="checkout-form-section <?php echo $step != 1 ? 'hidden' : ''; ?>" id="addressForm">
                    <div class="checkout-section-header">
                        <h2 class="checkout-section-title">
                            <i class="fas fa-map-marker-alt"></i>
                            Teslimat Adresi
                        </h2>
                        <p class="checkout-section-subtitle">Siparişinizin teslim edileceği adresi giriniz</p>
                    </div>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-error" style="margin-bottom: 20px;">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo e($errors['general']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($savedAddresses) && $userId): ?>
                        <div class="saved-addresses-section" style="margin-bottom: 20px;">
                            <label class="checkout-form-label">Kayıtlı Adreslerim</label>
                            <div class="saved-addresses-list">
                                <?php 
                                $defaultAddress = null;
                                foreach ($savedAddresses as $addr) {
                                    if ($addr['is_default']) {
                                        $defaultAddress = $addr;
                                        break;
                                    }
                                }
                                if (!$defaultAddress && !empty($savedAddresses)) {
                                    $defaultAddress = $savedAddresses[0];
                                }
                                ?>
                                <?php foreach ($savedAddresses as $addr): ?>
                                    <div class="saved-address-item <?php echo $addr['is_default'] ? 'default' : ''; ?>" 
                                         data-address-id="<?php echo $addr['id']; ?>"
                                         onclick="selectSavedAddress(<?php echo htmlspecialchars(json_encode($addr), ENT_QUOTES, 'UTF-8'); ?>)">
                                        <div class="saved-address-header">
                                            <strong><?php echo e($addr['title']); ?></strong>
                                            <?php if ($addr['is_default']): ?>
                                                <span class="default-badge">Varsayılan</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="saved-address-body">
                                            <p><?php echo e($addr['first_name'] . ' ' . $addr['last_name']); ?></p>
                                            <p><?php echo e($addr['address_line1']); ?></p>
                                            <p><?php echo e($addr['district'] . ' / ' . $addr['city']); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo url('checkout'); ?>" id="addressFormElement">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="step" value="1">
                        
                        <div class="checkout-form-group">
                            <label class="checkout-form-label">
                                Adres Başlığı <span class="required">*</span>
                            </label>
                            <input type="text" 
                                   name="title" 
                                   id="addressTitle"
                                   class="checkout-form-input" 
                                   value="<?php echo e($addressData['title'] ?? ($defaultAddress['title'] ?? 'Ev')); ?>"
                                   placeholder="Örn: Ev, İş, vb."
                                   maxlength="50">
                        </div>

                        <div class="checkout-form-row">
                            <div class="checkout-form-group">
                                <label class="checkout-form-label">
                                    Ad <span class="required">*</span>
                                </label>
                                <input type="text" 
                                       name="first_name" 
                                       class="checkout-form-input <?php echo isset($errors['first_name']) ? 'error' : ''; ?>" 
                                       value="<?php echo e($addressData['first_name'] ?? ''); ?>"
                                       placeholder="Adınız"
                                       maxlength="50"
                                       pattern="[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+"
                                       required>
                                <?php if (isset($errors['first_name'])): ?>
                                    <div class="checkout-form-error">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?php echo e($errors['first_name']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="checkout-form-group">
                                <label class="checkout-form-label">
                                    Soyad <span class="required">*</span>
                                </label>
                                <input type="text" 
                                       name="last_name" 
                                       id="addressLastName"
                                       class="checkout-form-input <?php echo isset($errors['last_name']) ? 'error' : ''; ?>" 
                                       value="<?php echo e($addressData['last_name'] ?? ($defaultAddress['last_name'] ?? ($user['last_name'] ?? ''))); ?>"
                                       placeholder="Soyadınız"
                                       maxlength="50"
                                       pattern="[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+"
                                       required>
                                <?php if (isset($errors['last_name'])): ?>
                                    <div class="checkout-form-error">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?php echo e($errors['last_name']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($isGuest): ?>
                        <div class="checkout-form-group">
                            <label class="checkout-form-label">
                                E-posta <span class="required">*</span>
                            </label>
                            <input type="email" 
                                   name="email" 
                                   class="checkout-form-input <?php echo isset($errors['email']) ? 'error' : ''; ?>" 
                                   value="<?php echo e($addressData['email'] ?? ''); ?>"
                                   placeholder="ornek@email.com"
                                   maxlength="100"
                                   required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="checkout-form-error">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo e($errors['email']); ?>
                                </div>
                            <?php endif; ?>
                            <small style="color: var(--text-light); font-size: 12px; margin-top: 5px; display: block;">
                                Sipariş durumunuz hakkında bilgilendirme için e-posta adresinize ihtiyacımız var.
                            </small>
                        </div>
                        <?php endif; ?>

                        <div class="checkout-form-group">
                            <label class="checkout-form-label">
                                Telefon <span class="required">*</span>
                            </label>
                            <input type="tel" 
                                   name="phone" 
                                   id="phoneInput"
                                   class="checkout-form-input <?php echo isset($errors['phone']) ? 'error' : ''; ?>" 
                                   value="<?php echo e($addressData['phone'] ?? ($defaultAddress['phone'] ?? ($user['phone'] ?? ''))); ?>"
                                   placeholder="05XX XXX XX XX"
                                   maxlength="15"
                                   pattern="[0-9\s\+\-\(\)]+"
                                   inputmode="tel"
                                   required>
                            <?php if (isset($errors['phone'])): ?>
                                <div class="checkout-form-error">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo e($errors['phone']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-form-label">
                                Adres Satırı 1 <span class="required">*</span>
                            </label>
                            <input type="text" 
                                   name="address_line1" 
                                       id="addressLine1Input"
                                   class="checkout-form-input <?php echo isset($errors['address_line1']) ? 'error' : ''; ?>" 
                                       value="<?php echo e($addressData['address_line1'] ?? ($defaultAddress['address_line1'] ?? '')); ?>"
                                   placeholder="Mahalle, Sokak, Bina No"
                                   maxlength="255"
                                   required>
                            <?php if (isset($errors['address_line1'])): ?>
                                <div class="checkout-form-error">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo e($errors['address_line1']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-form-label">
                                Adres Satırı 2
                            </label>
                            <input type="text" 
                                   name="address_line2" 
                                       id="addressLine2Input"
                                   class="checkout-form-input" 
                                       value="<?php echo e($addressData['address_line2'] ?? ($defaultAddress['address_line2'] ?? '')); ?>"
                                   placeholder="Daire No, Kat, vb. (Opsiyonel)"
                                   maxlength="255">
                        </div>

                        <div class="checkout-form-row">
                            <div class="checkout-form-group">
                                <label class="checkout-form-label">
                                    Şehir <span class="required">*</span>
                                </label>
                                <select name="city" 
                                        id="citySelect"
                                        class="checkout-form-input <?php echo isset($errors['city']) ? 'error' : ''; ?>" 
                                        required>
                                    <option value="">İl Seçiniz</option>
                                </select>
                                <?php if (isset($errors['city'])): ?>
                                    <div class="checkout-form-error">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?php echo e($errors['city']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="checkout-form-group">
                                <label class="checkout-form-label">
                                    İlçe <span class="required">*</span>
                                </label>
                                <select name="district" 
                                        id="districtSelect"
                                        class="checkout-form-input <?php echo isset($errors['district']) ? 'error' : ''; ?>" 
                                        required
                                        disabled>
                                    <option value="">Önce bir il seçiniz</option>
                                </select>
                                <?php if (isset($errors['district'])): ?>
                                    <div class="checkout-form-error">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?php echo e($errors['district']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="checkout-form-row">
                            <div class="checkout-form-group">
                                <label class="checkout-form-label">
                                    Posta Kodu
                                </label>
                                <input type="text" 
                                       name="postal_code" 
                                       id="postalCodeInput"
                                       class="checkout-form-input" 
                                       value="<?php echo e($addressData['postal_code'] ?? ($defaultAddress['postal_code'] ?? '')); ?>"
                                       placeholder="34000"
                                       maxlength="5"
                                       pattern="[0-9]{5}"
                                       inputmode="numeric">
                            </div>

                            <div class="checkout-form-group">
                                <label class="checkout-form-label">
                                    Ülke
                                </label>
                                <input type="text" 
                                       name="country" 
                                       class="checkout-form-input" 
                                       value="<?php echo e($addressData['country'] ?? 'Türkiye'); ?>"
                                       maxlength="50"
                                       readonly>
                            </div>
                        </div>

                        <div class="checkout-actions">
                            <a href="<?php echo url('cart'); ?>" class="btn-checkout-back">
                                <i class="fas fa-arrow-left"></i>
                                Sepete Dön
                            </a>
                            <button type="submit" class="btn-checkout-continue">
                                Devam Et
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Ödeme Seçenekleri -->
                <div class="checkout-form-section <?php echo $step != 2 ? 'hidden' : ''; ?>" id="paymentForm">
                    <div class="checkout-section-header">
                        <h2 class="checkout-section-title">
                            <i class="fas fa-credit-card"></i>
                            Ödeme Yöntemi
                        </h2>
                        <p class="checkout-section-subtitle">Siparişiniz için ödeme yöntemi seçiniz</p>
                    </div>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-error" style="margin-bottom: 20px;">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo e($errors['general']); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo url('checkout'); ?>" id="paymentFormElement">
                        <input type="hidden" name="step" value="2">
                        
                        <div class="payment-methods">
                            <label class="payment-method" id="paymentMethod1">
                                <input type="radio" name="payment_method" value="credit_card" required>
                                <div class="payment-method-content">
                                    <div class="payment-method-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="payment-method-info">
                                        <div class="payment-method-name">Kredi Kartı / Banka Kartı</div>
                                        <div class="payment-method-description">Visa, Mastercard ve diğer kartlar ile güvenli ödeme</div>
                                    </div>
                                    <div class="payment-method-radio"></div>
                                </div>
                            </label>

                            <label class="payment-method" id="paymentMethod2">
                                <input type="radio" name="payment_method" value="bank_transfer">
                                <div class="payment-method-content">
                                    <div class="payment-method-icon">
                                        <i class="fas fa-university"></i>
                                    </div>
                                    <div class="payment-method-info">
                                        <div class="payment-method-name">Havale / EFT</div>
                                        <div class="payment-method-description">Banka hesabımıza havale veya EFT ile ödeme yapabilirsiniz</div>
                                    </div>
                                    <div class="payment-method-radio"></div>
                                </div>
                            </label>

                            <label class="payment-method" id="paymentMethod3">
                                <input type="radio" name="payment_method" value="cash_on_delivery">
                                <div class="payment-method-content">
                                    <div class="payment-method-icon">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div class="payment-method-info">
                                        <div class="payment-method-name">Kapıda Ödeme</div>
                                        <div class="payment-method-description">Teslimat sırasında nakit veya kredi kartı ile ödeme</div>
                                    </div>
                                    <div class="payment-method-radio"></div>
                                </div>
                            </label>
                        </div>

                        <?php if (isset($errors['payment_method'])): ?>
                            <div class="checkout-form-error" style="margin-top: 15px;">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo e($errors['payment_method']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="checkout-actions">
                            <button type="button" class="btn-checkout-back" onclick="goToStep(1)">
                                <i class="fas fa-arrow-left"></i>
                                Geri Dön
                            </button>
                            <button type="submit" class="btn-checkout-complete">
                                Siparişi Tamamla
                                <i class="fas fa-check"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Sağ Taraf: Sipariş Özeti -->
            <div class="checkout-summary">
                <div class="checkout-summary-card">
                    <h3 class="checkout-summary-title">Sipariş Özeti</h3>
                    
                    <div class="checkout-summary-items">
                        <?php foreach ($cartItems as $item): ?>
                        <div class="checkout-summary-item">
                            <img src="<?php echo $item['image_url']; ?>" 
                                 alt="<?php echo e($item['name']); ?>" 
                                 class="checkout-summary-item-image"
                                 onerror="this.src='<?php echo url('public/images/no-image.svg'); ?>'">
                            <div class="checkout-summary-item-info">
                                <div class="checkout-summary-item-name"><?php echo e($item['name']); ?></div>
                                <div class="checkout-summary-item-details">
                                    <?php if ($item['size']): ?>
                                        Beden: <?php echo e($item['size']); ?>
                                    <?php endif; ?>
                                    <?php if ($item['color']): ?>
                                        <?php echo $item['size'] ? ' | ' : ''; ?>
                                        Renk: <?php echo e($item['color']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="checkout-summary-item-details">
                                    Adet: <?php echo $item['quantity']; ?>
                                </div>
                                <div class="checkout-summary-item-price">
                                    ₺<?php echo number_format($item['subtotal'], 2, ',', '.'); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="checkout-summary-totals">
                        <div class="checkout-summary-row">
                            <span class="checkout-summary-row-label">Ara Toplam</span>
                            <span class="checkout-summary-row-value">₺<?php echo number_format($subtotal, 2, ',', '.'); ?></span>
                        </div>
                        <div class="checkout-summary-row">
                            <span class="checkout-summary-row-label">Kargo</span>
                            <span class="checkout-summary-row-value">
                                <?php echo $shippingCost > 0 ? '₺' . number_format($shippingCost, 2, ',', '.') : 'Ücretsiz'; ?>
                            </span>
                        </div>
                        <div class="checkout-summary-row total">
                            <span class="checkout-summary-row-label">Toplam</span>
                            <span class="checkout-summary-row-value">₺<?php echo number_format($total, 2, ',', '.'); ?></span>
                        </div>
                    </div>
                    
                    <div class="checkout-security-badges">
                        <div class="checkout-security-badge">
                            <i class="fas fa-shield-alt"></i>
                            <span>256 Bit SSL ile güvenli alışveriş</span>
                        </div>
                        <div class="checkout-security-badge">
                            <i class="fas fa-truck"></i>
                            <span>2000 TL üzeri ücretsiz kargo</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// JSON dosyası URL'i
const turkiyeIllerIlcelerUrl = '<?php echo url("public/data/turkiye-iller-ilceler.json"); ?>';

// Kayıtlı adresi seç ve formu doldur
function selectSavedAddress(address) {
    // Form alanlarını doldur
    const titleInput = document.getElementById('addressTitle');
    const firstNameInput = document.getElementById('addressFirstName');
    const lastNameInput = document.getElementById('addressLastName');
    const phoneInput = document.getElementById('phoneInput');
    const addressLine1Input = document.getElementById('addressLine1Input');
    const addressLine2Input = document.getElementById('addressLine2Input');
    const postalCodeInput = document.getElementById('postalCodeInput');
    
    if (titleInput) titleInput.value = address.title || 'Ev';
    if (firstNameInput) firstNameInput.value = address.first_name || '';
    if (lastNameInput) lastNameInput.value = address.last_name || '';
    if (phoneInput) phoneInput.value = address.phone || '';
    if (addressLine1Input) addressLine1Input.value = address.address_line1 || '';
    if (addressLine2Input) addressLine2Input.value = address.address_line2 || '';
    if (postalCodeInput) postalCodeInput.value = address.postal_code || '';
    
    // Şehir ve ilçe seçimi - önce şehir dropdown'ının yüklendiğinden emin ol
    const citySelect = document.getElementById('citySelect');
    const districtSelect = document.getElementById('districtSelect');
    
    if (citySelect && address.city) {
        // Şehir dropdown'ı henüz yüklenmemişse, önce yükle
        if (citySelect.options.length <= 1) {
            // Şehirler yüklenene kadar bekle
            const checkCityLoaded = setInterval(() => {
                if (citySelect.options.length > 1) {
                    clearInterval(checkCityLoaded);
                    setCityAndDistrict(address.city, address.district);
                }
            }, 100);
            
            // Maksimum 5 saniye bekle
            setTimeout(() => {
                clearInterval(checkCityLoaded);
                if (citySelect.options.length > 1) {
                    setCityAndDistrict(address.city, address.district);
                }
            }, 5000);
        } else {
            // Şehirler zaten yüklenmiş, direkt seç
            setCityAndDistrict(address.city, address.district);
        }
    }
    
    // Seçili adresi vurgula
    document.querySelectorAll('.saved-address-item').forEach(item => {
        item.classList.remove('selected');
        if (item.getAttribute('data-address-id') == address.id) {
            item.classList.add('selected');
        }
    });
}

// Şehir ve ilçe seçimini yap
function setCityAndDistrict(cityName, districtName) {
    const citySelect = document.getElementById('citySelect');
    const districtSelect = document.getElementById('districtSelect');
    
    if (citySelect && cityName) {
        citySelect.value = cityName;
        
        // İlçeleri yükle ve seç
        if (typeof loadDistrictsForCity === 'function') {
            loadDistrictsForCity(cityName, districtName);
        } else {
            // loadDistrictsForCity henüz tanımlanmamışsa, JSON'dan direkt yükle
            fetch(turkiyeIllerIlcelerUrl)
                .then(response => response.json())
                .then(data => {
                    const selectedCity = data.iller.find(il => il.il_adi === cityName);
                    
                    if (selectedCity && districtSelect) {
                        districtSelect.innerHTML = '<option value="">İlçe Seçiniz</option>';
                        districtSelect.disabled = false;
                        
                        selectedCity.ilceler.forEach(ilce => {
                            const option = document.createElement('option');
                            option.value = ilce;
                            option.textContent = ilce;
                            if (districtName && ilce === districtName) {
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
    }
}

// Guest Checkout Modal
function closeGuestModal() {
    const modal = document.getElementById('guestCheckoutModal');
    if (modal) {
        modal.style.display = 'none';
        // Modal'ı bir daha gösterme
        sessionStorage.setItem('guestCheckoutModalShown', 'true');
    }
}

// Sayfa yüklendiğinde modal'ı göster (eğer daha önce gösterilmediyse)
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('guestCheckoutModal');
    const modalShown = sessionStorage.getItem('guestCheckoutModalShown');
    
    if (modal && !modalShown) {
        modal.style.display = 'flex';
    } else if (modal && modalShown) {
        modal.style.display = 'none';
    }
    
    // Overlay'e tıklanınca modal'ı kapat
    const overlay = document.querySelector('.guest-checkout-modal-overlay');
    if (overlay) {
        overlay.addEventListener('click', closeGuestModal);
    }
});

function goToStep(step) {
    if (step === 1) {
        document.getElementById('addressForm').classList.remove('hidden');
        document.getElementById('paymentForm').classList.add('hidden');
        // Step indicator'ı güncelle
        document.querySelectorAll('.checkout-step')[0].classList.add('active');
        document.querySelectorAll('.checkout-step')[0].classList.remove('completed');
        document.querySelectorAll('.checkout-step')[1].classList.remove('active');
    } else if (step === 2) {
        // Adres formu doldurulmuş olmalı
        if (document.getElementById('addressFormElement').checkValidity()) {
            document.getElementById('addressForm').classList.add('hidden');
            document.getElementById('paymentForm').classList.remove('hidden');
            // Step indicator'ı güncelle
            document.querySelectorAll('.checkout-step')[0].classList.add('completed');
            document.querySelectorAll('.checkout-step')[1].classList.add('active');
        }
    }
}

// Ödeme yöntemi seçimi
document.querySelectorAll('.payment-method').forEach(function(method) {
    method.addEventListener('click', function() {
        // Tüm seçimleri kaldır
        document.querySelectorAll('.payment-method').forEach(function(m) {
            m.classList.remove('selected');
        });
        // Seçili olanı işaretle
        this.classList.add('selected');
        // Radio button'ı seç
        this.querySelector('input[type="radio"]').checked = true;
    });
});

// İlk ödeme yöntemini varsayılan olarak seç
document.addEventListener('DOMContentLoaded', function() {
    const firstPaymentMethod = document.querySelector('.payment-method');
    if (firstPaymentMethod) {
        firstPaymentMethod.classList.add('selected');
        firstPaymentMethod.querySelector('input[type="radio"]').checked = true;
    }
    
    // İl ve İlçe Dropdown Yükleme
    loadCitiesAndDistricts();
    
    // Posta kodu alanına sadece rakam girişi
    const postalCodeInput = document.getElementById('postalCodeInput');
    if (postalCodeInput) {
        postalCodeInput.addEventListener('input', function(e) {
            // Sadece rakamları kabul et
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        // İlk iki haneyi koruma (il seçildiğinde yazılan)
        postalCodeInput.addEventListener('keydown', function(e) {
            const cursorPosition = this.selectionStart;
            // Eğer kursor ilk iki hanenin içindeyse ve silme tuşu basılıyorsa, engelle
            if (cursorPosition < 2 && (e.key === 'Backspace' || e.key === 'Delete')) {
                e.preventDefault();
            }
        });
    }
    
    // Telefon numarası formatlaması ve kontrolü
    const phoneInput = document.getElementById('phoneInput');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            // Sadece rakam, boşluk, +, -, ( ve ) karakterlerini kabul et
            this.value = this.value.replace(/[^0-9\s\+\-\(\)]/g, '');
        });
        
        // Telefon numarası formatlaması (opsiyonel - kullanıcı deneyimi için)
        phoneInput.addEventListener('blur', function(e) {
            let phone = this.value.replace(/\s/g, ''); // Boşlukları temizle
            // Eğer 11 haneli ve 0 ile başlıyorsa formatla
            if (phone.length === 11 && phone.startsWith('0')) {
                // 05XX XXX XX XX formatına çevir
                phone = phone.replace(/(\d{4})(\d{3})(\d{2})(\d{2})/, '$1 $2 $3 $4');
                this.value = phone;
            }
        });
    }
    
    // Ad ve Soyad alanlarına sadece harf girişi
    const firstNameInput = document.querySelector('input[name="first_name"]');
    const lastNameInput = document.querySelector('input[name="last_name"]');
    
    if (firstNameInput) {
        firstNameInput.addEventListener('input', function(e) {
            // Türkçe karakterler dahil sadece harf ve boşluk kabul et
            this.value = this.value.replace(/[^a-zA-ZçğıöşüÇĞIİÖŞÜ\s]/g, '');
        });
    }
    
    if (lastNameInput) {
        lastNameInput.addEventListener('input', function(e) {
            // Türkçe karakterler dahil sadece harf ve boşluk kabul et
            this.value = this.value.replace(/[^a-zA-ZçğıöşüÇĞIİÖŞÜ\s]/g, '');
        });
    }
    
    // Adres başlığı kontrolü
    const titleInput = document.querySelector('input[name="title"]');
    if (titleInput) {
        titleInput.addEventListener('input', function(e) {
            // Maksimum 50 karakter
            if (this.value.length > 50) {
                this.value = this.value.substring(0, 50);
            }
        });
    }
    
    // Adres satırları kontrolü
    const addressLine1Input = document.querySelector('input[name="address_line1"]');
    const addressLine2Input = document.querySelector('input[name="address_line2"]');
    
    if (addressLine1Input) {
        addressLine1Input.addEventListener('input', function(e) {
            // Maksimum 255 karakter
            if (this.value.length > 255) {
                this.value = this.value.substring(0, 255);
            }
        });
    }
    
    if (addressLine2Input) {
        addressLine2Input.addEventListener('input', function(e) {
            // Maksimum 255 karakter
            if (this.value.length > 255) {
                this.value = this.value.substring(0, 255);
            }
        });
    }
    
    // E-posta kontrolü
    const emailInput = document.querySelector('input[name="email"]');
    if (emailInput) {
        emailInput.addEventListener('input', function(e) {
            // Maksimum 100 karakter
            if (this.value.length > 100) {
                this.value = this.value.substring(0, 100);
            }
        });
    }
});

// İl ve İlçe Yükleme Fonksiyonu
function loadCitiesAndDistricts() {
    const citySelect = document.getElementById('citySelect');
    const districtSelect = document.getElementById('districtSelect');
    
    if (!citySelect || !districtSelect) return;
    
    // JSON dosyasını yükle
    fetch(turkiyeIllerIlcelerUrl)
        .then(response => response.json())
        .then(data => {
            // İlleri dropdown'a ekle
            data.iller.forEach(il => {
                const option = document.createElement('option');
                option.value = il.il_adi;
                option.setAttribute('data-il-id', il.id); // İl ID'sini data attribute olarak ekle
                option.textContent = il.il_adi;
                citySelect.appendChild(option);
            });
            
            // Varsayılan adres varsa ve form hatası yoksa, varsayılan adresi yükle
            <?php if ($defaultAddress && empty($addressData)): ?>
            const defaultAddress = <?php echo htmlspecialchars(json_encode($defaultAddress), ENT_QUOTES, 'UTF-8'); ?>;
            if (defaultAddress && defaultAddress.city) {
                citySelect.value = defaultAddress.city;
                loadDistrictsForCity(defaultAddress.city, defaultAddress.district);
                // Posta kodu
                if (defaultAddress.postal_code) {
                    const postalCodeInput = document.getElementById('postalCodeInput');
                    if (postalCodeInput) {
                        postalCodeInput.value = defaultAddress.postal_code;
                    }
                }
            }
            <?php else: ?>
            // Eğer form hatası ile geri dönmüşse, seçili şehir ve ilçeyi geri yükle
            const savedCity = '<?php echo e($addressData["city"] ?? ""); ?>';
            const savedDistrict = '<?php echo e($addressData["district"] ?? ""); ?>';
            const savedPostalCode = '<?php echo e($addressData["postal_code"] ?? ""); ?>';
            
            if (savedCity) {
                citySelect.value = savedCity;
                loadDistrictsForCity(savedCity, savedDistrict);
                // Eğer posta kodu kaydedilmişse, onu kullan
                if (savedPostalCode) {
                    const postalCodeInput = document.getElementById('postalCodeInput');
                    if (postalCodeInput) {
                        postalCodeInput.value = savedPostalCode;
                    }
                } else {
                    // Posta kodunun ilk iki hanesini doldur
                    updatePostalCodePrefix(savedCity);
                }
            }
            <?php endif; ?>
            
            // İl değiştiğinde ilçeleri güncelle ve posta kodunu güncelle
            citySelect.addEventListener('change', function() {
                const selectedCity = this.value;
                if (selectedCity) {
                    loadDistrictsForCity(selectedCity);
                    updatePostalCodePrefix(selectedCity);
                } else {
                    districtSelect.innerHTML = '<option value="">Önce bir il seçiniz</option>';
                    districtSelect.disabled = true;
                    // Posta kodunu temizle
                    const postalCodeInput = document.getElementById('postalCodeInput');
                    if (postalCodeInput) {
                        postalCodeInput.value = '';
                    }
                }
            });
        })
        .catch(error => {
            console.error('İl ve ilçe verileri yüklenirken hata oluştu:', error);
        });
}

// Seçilen ile göre ilçeleri yükle
function loadDistrictsForCity(cityName, selectedDistrict = '') {
    const citySelect = document.getElementById('citySelect');
    const districtSelect = document.getElementById('districtSelect');
    
    if (!citySelect || !districtSelect) return;
    
    fetch(turkiyeIllerIlcelerUrl)
        .then(response => response.json())
        .then(data => {
            const selectedCity = data.iller.find(il => il.il_adi === cityName);
            
            if (selectedCity) {
                // İlçe dropdown'ını temizle ve yeni ilçeleri ekle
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

// Posta kodunun ilk iki hanesini güncelle
function updatePostalCodePrefix(cityName) {
    const citySelect = document.getElementById('citySelect');
    const postalCodeInput = document.getElementById('postalCodeInput');
    
    if (!citySelect || !postalCodeInput) return;
    
    // Seçili ilin option'ını bul
    const selectedOption = citySelect.querySelector(`option[value="${cityName}"]`);
    if (!selectedOption) return;
    
    // İl ID'sini al
    const ilId = selectedOption.getAttribute('data-il-id');
    if (!ilId) return;
    
    // Posta kodunun ilk iki hanesini hesapla (01, 02, ..., 81 formatında)
    const postalCodePrefix = String(ilId).padStart(2, '0');
    
    // İlk iki haneyi yaz, kalan 3 hane kullanıcı tarafından doldurulacak
    postalCodeInput.value = postalCodePrefix;
    
    // Kursor'u 3. karaktere (kullanıcının yazmaya başlayacağı yere) taşı
    postalCodeInput.focus();
    postalCodeInput.setSelectionRange(2, 2);
}
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

