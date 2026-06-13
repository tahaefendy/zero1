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

// Sipariş numarasını önden oluştur (havale açıklamasında gösterebilmek için)
if (!isset($_SESSION['checkout_order_number'])) {
    $_SESSION['checkout_order_number'] = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
}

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
unset($item);

$freeShippingThreshold = (float)getSetting('free_shipping_threshold', 2000);
$shippingCost = $subtotal >= $freeShippingThreshold ? 0 : (float)getSetting('shipping_cost', 99.99);
$total = $subtotal + $shippingCost;

// Kullanıcı bilgilerini al (giriş yapmışsa)
$user = null;
$savedAddresses = [];
$defaultAddress = null;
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
        
        $selectedAddressId = $_POST['selected_address_id'] ?? '';
        
        if ($userId && !empty($selectedAddressId) && $selectedAddressId !== 'new') {
            // Kayıtlı bir adres seçilmiş
            $selectedAddressId = (int)$selectedAddressId;
            $addr = $db->fetch("SELECT * FROM addresses WHERE id = ? AND user_id = ?", [$selectedAddressId, $userId]);
            if ($addr) {
                $addressData = [
                    'title' => $addr['title'],
                    'first_name' => $addr['first_name'],
                    'last_name' => $addr['last_name'],
                    'phone' => $addr['phone'],
                    'email' => $user['email'] ?? '', // Giriş yapmış kullanıcının email'i
                    'address_line1' => $addr['address_line1'],
                    'address_line2' => $addr['address_line2'],
                    'city' => $addr['city'],
                    'district' => $addr['district'],
                    'postal_code' => $addr['postal_code'],
                    'country' => $addr['country'],
                ];
                $_SESSION['checkout_address'] = $addressData;
                $step = 2;
            } else {
                $errors['general'] = 'Seçilen adres bulunamadı veya size ait değil.';
            }
        } else {
            // Yeni adres ekleniyor veya misafir kullanıcı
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
                // Adresi kaydet (sadece yeni adres ekleniyorsa ve giriş yapmışsa)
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
            $orderNumber = $_SESSION['checkout_order_number'] ?? ('ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8)));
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
                unset($_SESSION['checkout_order_number']);
                
                // Sipariş başarı bayraklarını kaydet
                $_SESSION['show_confetti'] = true;
                $_SESSION['last_order_number'] = $orderNumber;

                // Başarı mesajı
                setFlashMessage('success', 'Siparişiniz başarıyla oluşturuldu! Sipariş numaranız: ' . $orderNumber);
                
                // Sipariş başarıyla tamamlandığında anasayfaya yönlendir
                redirect('');
                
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

// Varsayılan değerler ve Adres Seçimi Takibi
$selectedAddressId = '';
$defaultAddress = null;
if ($userId && !empty($savedAddresses)) {
    foreach ($savedAddresses as $addr) {
        if ($addr['is_default']) {
            $defaultAddress = $addr;
            break;
        }
    }
    if (!$defaultAddress && !empty($savedAddresses)) {
        $defaultAddress = $savedAddresses[0];
    }
    $selectedAddressId = $defaultAddress['id'] ?? '';
    
    // Eğer post atıldıysa post'taki seçimi koru
    if (isset($_POST['selected_address_id'])) {
        $selectedAddressId = $_POST['selected_address_id'];
    }
}

// Form giriş alanlarının varsayılan görünürlük durumu
$showFormFields = empty($savedAddresses) || $selectedAddressId === 'new' || !empty($errors);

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

<style>
/* Critical inline styles for card preview and bank transfer */
.payment-method-details {
    margin-top: 20px;
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 25px;
    background-color: rgba(27, 33, 26, 0.5);
    backdrop-filter: blur(10px);
    animation: fadeIn 0.4s ease-out;
}
.card-preview-container {
    perspective: 1200px;
    width: 100%;
    max-width: 380px;
    height: 220px;
    margin: 0 auto 30px auto;
}
.credit-card {
    width: 100%;
    height: 100%;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}
.credit-card.flipped {
    transform: rotateY(180deg);
}
.card-side {
    position: absolute;
    width: 100%;
    height: 100%;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    border-radius: 16px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 40%, #0f3460 100%);
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.05), inset 0 1px 0 rgba(255, 255, 255, 0.08);
    color: #f2f2f2;
    overflow: hidden;
    box-sizing: border-box;
}
.card-side::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.03) 40%, rgba(255,255,255,0.06) 50%, rgba(255,255,255,0.03) 60%, transparent 70%);
    animation: cardShine 6s ease-in-out infinite;
    pointer-events: none;
}
@keyframes cardShine {
    0%, 100% { transform: translateX(-100%) rotate(25deg); }
    50% { transform: translateX(100%) rotate(25deg); }
}
.card-side::after {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    border-radius: 16px;
    background: radial-gradient(ellipse at 80% 20%, rgba(204,54,54,0.08) 0%, transparent 50%), radial-gradient(ellipse at 20% 80%, rgba(59,130,246,0.05) 0%, transparent 50%);
    pointer-events: none;
}
.card-front-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 1;
}
.card-contactless {
    display: flex;
    align-items: center;
    gap: 12px;
}
.card-chip {
    width: 45px;
    height: 34px;
    background: linear-gradient(145deg, #e8c547 0%, #c7a42f 30%, #e8c547 50%, #c7a42f 70%, #e8c547 100%);
    border-radius: 6px;
    position: relative;
    box-shadow: inset 0 1px 1px rgba(255,255,255,0.6), inset 0 -1px 1px rgba(0,0,0,0.2), 0 2px 4px rgba(0,0,0,0.3);
}
.card-chip::before {
    content: '';
    position: absolute;
    top: 6px; left: 6px; right: 6px; bottom: 6px;
    border: 1.5px solid rgba(0,0,0,0.15);
    border-radius: 3px;
}
.card-chip::after {
    content: '';
    position: absolute;
    top: 50%; left: 0; right: 0;
    height: 1.5px;
    background: rgba(0,0,0,0.12);
    transform: translateY(-50%);
}
.card-nfc {
    width: 20px;
    height: 20px;
    position: relative;
    transform: rotate(90deg);
    opacity: 0.6;
}
.card-nfc::before, .card-nfc::after, .card-nfc span {
    content: '';
    position: absolute;
    border: 1.5px solid rgba(255,255,255,0.7);
    border-radius: 50%;
    border-left-color: transparent;
    border-bottom-color: transparent;
}
.card-nfc::before { width: 8px; height: 8px; bottom: 0; left: 0; }
.card-nfc::after { width: 14px; height: 14px; bottom: 0; left: 0; }
.card-nfc span { width: 20px; height: 20px; bottom: 0; left: 0; }
.card-logo {
    font-size: 36px;
    color: rgba(255,255,255,0.95);
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
    position: relative;
    z-index: 1;
}
.card-number-display {
    font-size: 22px;
    letter-spacing: 3px;
    font-family: 'Courier New', Courier, monospace;
    font-weight: 700;
    text-align: center;
    color: #fff;
    text-shadow: 0 2px 4px rgba(0,0,0,0.5);
    position: relative;
    z-index: 1;
}
.card-front-bottom {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    position: relative;
    z-index: 1;
}
.card-label {
    font-size: 7px;
    text-transform: uppercase;
    color: rgba(255,255,255,0.4);
    letter-spacing: 2px;
    display: block;
    margin-bottom: 3px;
}
.card-holder-display {
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    text-shadow: 0 1px 2px rgba(0,0,0,0.4);
}
.card-expiry-display {
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-shadow: 0 1px 2px rgba(0,0,0,0.4);
}
.card-back {
    transform: rotateY(180deg);
    padding: 0;
    justify-content: flex-start;
    gap: 0;
}
.card-magnetic-strip {
    width: 100%;
    height: 48px;
    background: linear-gradient(180deg, #1a1a1a 0%, #0a0a0a 50%, #1a1a1a 100%);
    margin-top: 20px;
}
.card-back-content {
    padding: 15px 24px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
}
.card-signature-strip {
    width: 65%;
    height: 36px;
    background: linear-gradient(135deg, #e8e8e8 0%, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%, #e8e8e8 100%);
    border-radius: 4px 0 0 4px;
}
.card-cvv-box {
    background-color: #fff;
    color: #1a1a2e;
    width: 35%;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    font-weight: 800;
    border-radius: 0 4px 4px 0;
    font-family: 'Courier New', Courier, monospace;
    letter-spacing: 3px;
}
.card-back-bottom {
    padding: 0 24px 20px 24px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex: 1;
}
.card-back-info {
    font-size: 6px;
    color: rgba(255,255,255,0.3);
    letter-spacing: 0.5px;
    line-height: 1.6;
    max-width: 60%;
}
.card-logo-back {
    font-size: 28px;
    color: rgba(255,255,255,0.5);
}

/* Bank Transfer Card */
.bank-accounts-container {
    margin-bottom: 20px;
}
.bank-account-card {
    background: linear-gradient(145deg, rgba(22, 33, 62, 0.6) 0%, rgba(15, 52, 96, 0.4) 100%);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    overflow: hidden;
    position: relative;
    transition: all 0.3s ease;
}
.bank-account-card::before {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 180px; height: 180px;
    background: radial-gradient(circle, rgba(204,54,54,0.08) 0%, transparent 70%);
    pointer-events: none;
}
.bank-account-card:hover {
    border-color: rgba(204,54,54,0.3);
    box-shadow: 0 8px 32px rgba(0,0,0,0.25);
    transform: translateY(-2px);
}
.bank-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px 16px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}
.bank-name {
    font-size: 18px;
    font-weight: 700;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 10px;
}
.bank-name i {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #CC3636, #e74c3c);
    border-radius: 10px;
    color: #fff;
    font-size: 16px;
}
.bank-badge {
    font-size: 11px;
    background: rgba(255,255,255,0.06);
    padding: 5px 12px;
    border-radius: 20px;
    color: rgba(255,255,255,0.6);
    border: 1px solid rgba(255,255,255,0.08);
}
.bank-details-body {
    padding: 16px 24px 20px 24px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.bank-details-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13.5px;
    padding: 6px 0;
}
.bank-details-body .bank-details-row:not(:last-child) {
    border-bottom: 1px solid rgba(255,255,255,0.04);
}
.detail-label {
    color: rgba(255,255,255,0.45);
    font-weight: 500;
    font-size: 12.5px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.detail-value {
    font-weight: 600;
    color: rgba(255,255,255,0.9);
}
.iban-section {
    background: rgba(0,0,0,0.25);
    padding: 16px 24px;
    border-top: 1px solid rgba(255,255,255,0.06);
}
.iban-section-label {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: rgba(255,255,255,0.35);
    margin-bottom: 8px;
    font-weight: 600;
}
.iban-copy-wrapper {
    display: flex;
    align-items: center;
    gap: 12px;
    background: rgba(255,255,255,0.04);
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.06);
}
.iban-value {
    font-family: 'Courier New', Courier, monospace;
    font-size: 14px;
    letter-spacing: 1.5px;
    font-weight: 600;
    color: #fff;
    flex: 1;
}
.btn-copy-iban {
    background: rgba(204,54,54,0.15);
    border: 1px solid rgba(204,54,54,0.3);
    color: #e87171;
    cursor: pointer;
    font-size: 13px;
    padding: 6px 12px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
}
.btn-copy-iban:hover {
    background: rgba(204,54,54,0.25);
    border-color: #CC3636;
}
.btn-copy-iban .copy-text {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.bank-transfer-instructions {
    background: linear-gradient(135deg, rgba(245,158,11,0.06) 0%, rgba(245,158,11,0.02) 100%);
    border: 1px solid rgba(245,158,11,0.12);
    border-left: 4px solid #f59e0b;
    padding: 14px 18px;
    border-radius: 12px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: 13px;
    line-height: 1.6;
    color: rgba(255,255,255,0.7);
}
.bank-transfer-instructions i {
    color: #f59e0b;
    font-size: 16px;
    margin-top: 2px;
    flex-shrink: 0;
}
</style>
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

                    <?php if ($userId && empty($savedAddresses)): ?>
                        <div class="alert alert-info" style="margin-bottom: 20px;">
                            <i class="fas fa-info-circle"></i>
                            Henüz kayıtlı bir adresiniz bulunmamaktadır. Siparişinizi tamamlamak için lütfen bir adres tanımlayınız. Bu adres varsayılan teslimat adresiniz olarak kaydedilecektir.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($savedAddresses) && $userId): ?>
                        <div class="saved-addresses-section" style="margin-bottom: 20px;">
                            <label class="checkout-form-label">Kayıtlı Adreslerim</label>
                            <div class="saved-addresses-list">
                                <?php foreach ($savedAddresses as $addr): ?>
                                    <div class="saved-address-item <?php echo $addr['is_default'] ? 'default' : ''; ?> <?php echo $addr['id'] == $selectedAddressId ? 'selected' : ''; ?>" 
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
                                <div class="saved-address-item add-new-address-btn <?php echo $selectedAddressId === 'new' ? 'selected' : ''; ?>" 
                                     id="addNewAddressCard"
                                     onclick="addNewAddressClick()">
                                    <div class="add-address-icon">
                                        <i class="fas fa-plus"></i>
                                    </div>
                                    <div class="add-address-text">Yeni Adres Ekle</div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo url('checkout'); ?>" id="addressFormElement">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="step" value="1">
                        <input type="hidden" name="selected_address_id" id="selectedAddressId" value="<?php echo htmlspecialchars($selectedAddressId, ENT_QUOTES, 'UTF-8'); ?>">
                        
                        <div id="addressFormFields" style="display: <?php echo $showFormFields ? 'block' : 'none'; ?>;">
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
                                           id="addressFirstName"
                                           class="checkout-form-input <?php echo isset($errors['first_name']) ? 'error' : ''; ?>" 
                                           value="<?php echo e($addressData['first_name'] ?? ''); ?>"
                                           placeholder="Adınız"
                                           maxlength="50"
                                           pattern="[a-zA-ZçğıöşüÇĞIİÖŞÜ\s]+"
                                           <?php echo $showFormFields ? 'required' : ''; ?>>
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
                                           <?php echo $showFormFields ? 'required' : ''; ?>>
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
                                       <?php echo $showFormFields ? 'required' : ''; ?>>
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
                                       <?php echo $showFormFields ? 'required' : ''; ?>>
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
                                       <?php echo $showFormFields ? 'required' : ''; ?>>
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
                                            <?php echo $showFormFields ? 'required' : ''; ?>>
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
                                            <?php echo $showFormFields ? 'required' : ''; ?>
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

                        <!-- Kredi Kartı Bilgileri Arayüzü -->
                        <div class="payment-method-details" id="creditCardDetails" style="display: none;">
                            <!-- 3D Kart Önizlemesi -->
                            <div class="card-preview-container">
                                <div class="credit-card" id="creditCardPreview">
                                    <!-- Kartın Ön Yüzü -->
                                    <div class="card-side card-front">
                                        <div class="card-front-top">
                                            <div class="card-contactless">
                                                <div class="card-chip"></div>
                                                <div class="card-nfc"><span></span></div>
                                            </div>
                                            <div class="card-logo" id="cardLogoFront"><i class="far fa-credit-card"></i></div>
                                        </div>
                                        <div class="card-number-display" id="cardNumberDisplay">•••• •••• •••• ••••</div>
                                        <div class="card-front-bottom">
                                            <div class="card-holder-group">
                                                <span class="card-label">Kart Sahibi</span>
                                                <div class="card-holder-display" id="cardHolderDisplay">AD SOYAD</div>
                                            </div>
                                            <div class="card-expiry-group">
                                                <span class="card-label">Son Kullanma</span>
                                                <div class="card-expiry-display" id="cardExpiryDisplay">AA/YY</div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Kartın Arka Yüzü -->
                                    <div class="card-side card-back">
                                        <div class="card-magnetic-strip"></div>
                                        <div class="card-back-content">
                                            <div class="card-signature-strip"></div>
                                            <div class="card-cvv-box" id="cardCvvDisplay">•••</div>
                                        </div>
                                        <div class="card-back-bottom">
                                            <div class="card-back-info">
                                                Bu kart, kart sahibine özeldir.<br>
                                                Yetkisiz kullanım yasaktır.
                                            </div>
                                            <div class="card-logo-back" id="cardLogoBack"><i class="far fa-credit-card"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kart Bilgileri Giriş Alanları -->
                            <div class="card-form-fields">
                                <div class="checkout-form-group">
                                    <label class="checkout-form-label">Kart Numarası <span class="required">*</span></label>
                                    <input type="text" id="cardNumberInput" class="checkout-form-input" placeholder="0000 0000 0000 0000" maxlength="19" autocomplete="cc-number">
                                </div>
                                <div class="checkout-form-group">
                                    <label class="checkout-form-label">Kart Sahibi <span class="required">*</span></label>
                                    <input type="text" id="cardHolderInput" class="checkout-form-input" placeholder="Kart Üzerindeki İsim" maxlength="50" style="text-transform: uppercase;" autocomplete="cc-name">
                                </div>
                                <div class="checkout-form-row">
                                    <div class="checkout-form-group">
                                        <label class="checkout-form-label">Son Kullanma Tarihi <span class="required">*</span></label>
                                        <input type="text" id="cardExpiryInput" class="checkout-form-input" placeholder="AA/YY" maxlength="5" autocomplete="cc-exp">
                                    </div>
                                    <div class="checkout-form-group">
                                        <label class="checkout-form-label">CVC / CVV <span class="required">*</span></label>
                                        <input type="text" id="cardCvvInput" class="checkout-form-input" placeholder="000" maxlength="3" autocomplete="cc-csc">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Havale/EFT Hesap Bilgileri Arayüzü -->
                        <div class="payment-method-details" id="bankTransferDetails" style="display: none;">
                            <div class="bank-accounts-container">
                                <div class="bank-account-card">
                                    <div class="bank-header">
                                        <span class="bank-name">Ziraat Bankası</span>
                                        <span class="bank-badge">ZERO1 Tekstil A.Ş.</span>
                                    </div>
                                    <div class="bank-details-body">
                                        <div class="bank-details-row">
                                            <span class="detail-label">Şube</span>
                                            <span class="detail-value">Merkez Şube — 1234</span>
                                        </div>
                                        <div class="bank-details-row">
                                            <span class="detail-label">Hesap No</span>
                                            <span class="detail-value">98 7654 321</span>
                                        </div>
                                        <div class="bank-details-row">
                                            <span class="detail-label">Para Birimi</span>
                                            <span class="detail-value">TRY — Türk Lirası</span>
                                        </div>
                                    </div>
                                    <div class="iban-section">
                                        <div class="iban-section-label">IBAN Numarası</div>
                                        <div class="iban-copy-wrapper">
                                            <span class="detail-value iban-value" id="ibanZiraat">TR45 0001 0012 3456 7890 1234 56</span>
                                            <button type="button" class="btn-copy-iban" onclick="copyIban('ibanZiraat')" title="IBAN Kopyala">
                                                <i class="far fa-copy"></i>
                                                <span class="copy-text">Kopyala</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="bank-transfer-instructions">
                                <i class="fas fa-info-circle"></i>
                                <span>Lütfen transfer açıklama kısmına <strong>sipariş numaranızı (<span id="transferOrderNumber" style="font-family: monospace; letter-spacing: 0.5px; background: rgba(255,255,255,0.07); padding: 2px 6px; border-radius: 4px; color: #fff; font-weight: 700; font-size: 14px;"><?php echo e($_SESSION['checkout_order_number']); ?></span>)</strong> eklemeyi unutmayınız.
                                <button type="button" class="btn-copy-order-number" onclick="copyOrderNumber()" style="background: none; border: none; color: #cc3636; cursor: pointer; font-size: 13px; margin-left: 8px; font-weight: 600; padding: 0; display: inline-flex; align-items: center; gap: 4px; vertical-align: middle;">
                                    <i class="far fa-copy"></i> <span id="copyOrderNumberText">Kopyala</span>
                                </button>
                                </span>
                            </div>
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

// Kayıtlı adresi seç ve formu doldur
function selectSavedAddress(address) {
    // Hidden selectedAddressId input'u seçilen ID ile doldur
    const selectedAddressInput = document.getElementById('selectedAddressId');
    if (selectedAddressInput) {
        selectedAddressInput.value = address.id;
    }
    
    // addressFormFields div'ini gizle
    const addressFormFields = document.getElementById('addressFormFields');
    if (addressFormFields) {
        addressFormFields.style.display = 'none';
    }
    
    // required attribute'larını kaldır
    const requiredInputs = [
        document.getElementById('addressFirstName'),
        document.getElementById('addressLastName'),
        document.getElementById('phoneInput'),
        document.getElementById('addressLine1Input'),
        document.getElementById('citySelect'),
        document.getElementById('districtSelect')
    ];
    requiredInputs.forEach(input => {
        if (input) {
            input.removeAttribute('required');
        }
    });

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
    const addNewAddressCard = document.getElementById('addNewAddressCard');
    if (addNewAddressCard) {
        addNewAddressCard.classList.remove('selected');
    }
}

// Yeni adres formunu göster ve alanları temizle/hazırla
function addNewAddressClick() {
    // Hidden selectedAddressId input'u 'new' yap
    const selectedAddressInput = document.getElementById('selectedAddressId');
    if (selectedAddressInput) {
        selectedAddressInput.value = 'new';
    }
    
    // addressFormFields div'ini göster
    const addressFormFields = document.getElementById('addressFormFields');
    if (addressFormFields) {
        addressFormFields.style.display = 'block';
    }
    
    // required attribute'larını geri ekle
    const requiredInputs = [
        document.getElementById('addressFirstName'),
        document.getElementById('addressLastName'),
        document.getElementById('phoneInput'),
        document.getElementById('addressLine1Input'),
        document.getElementById('citySelect'),
        document.getElementById('districtSelect')
    ];
    requiredInputs.forEach(input => {
        if (input) {
            input.setAttribute('required', 'required');
        }
    });
    
    // Form alanlarını temizle veya varsayılan kullanıcı bilgileriyle doldur
    const titleInput = document.getElementById('addressTitle');
    const firstNameInput = document.getElementById('addressFirstName');
    const lastNameInput = document.getElementById('addressLastName');
    const phoneInput = document.getElementById('phoneInput');
    const addressLine1Input = document.getElementById('addressLine1Input');
    const addressLine2Input = document.getElementById('addressLine2Input');
    const postalCodeInput = document.getElementById('postalCodeInput');
    const citySelect = document.getElementById('citySelect');
    const districtSelect = document.getElementById('districtSelect');
    
    if (titleInput) titleInput.value = 'Yeni Adres';
    if (firstNameInput) firstNameInput.value = '<?php echo htmlspecialchars($user["first_name"] ?? "", ENT_QUOTES, "UTF-8"); ?>';
    if (lastNameInput) lastNameInput.value = '<?php echo htmlspecialchars($user["last_name"] ?? "", ENT_QUOTES, "UTF-8"); ?>';
    if (phoneInput) phoneInput.value = '<?php echo htmlspecialchars($user["phone"] ?? "", ENT_QUOTES, "UTF-8"); ?>';
    if (addressLine1Input) addressLine1Input.value = '';
    if (addressLine2Input) addressLine2Input.value = '';
    if (postalCodeInput) postalCodeInput.value = '';
    if (citySelect) citySelect.value = '';
    if (districtSelect) {
        districtSelect.value = '';
        districtSelect.disabled = true;
        districtSelect.innerHTML = '<option value="">Önce bir il seçiniz</option>';
    }
    
    // Seçili adres vurgularını kaldır ve "Yeni Ekle" kartını vurgula
    document.querySelectorAll('.saved-address-item').forEach(item => {
        item.classList.remove('selected');
    });
    const addNewAddressCard = document.getElementById('addNewAddressCard');
    if (addNewAddressCard) {
        addNewAddressCard.classList.add('selected');
    }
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
            fetchCitiesAndDistricts()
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

// Ödeme detaylarının görünürlüğünü güncelle
function updatePaymentDetailsVisibility() {
    const selectedCard = document.querySelector('input[name="payment_method"]:checked');
    if (!selectedCard) return;
    
    const method = selectedCard.value;
    const ccDetails = document.getElementById('creditCardDetails');
    const bankDetails = document.getElementById('bankTransferDetails');
    
    const ccInputs = [
        document.getElementById('cardNumberInput'),
        document.getElementById('cardHolderInput'),
        document.getElementById('cardExpiryInput'),
        document.getElementById('cardCvvInput')
    ];
    
    if (method === 'credit_card') {
        if (ccDetails) ccDetails.style.display = 'block';
        if (bankDetails) bankDetails.style.display = 'none';
        ccInputs.forEach(input => {
            if (input) input.setAttribute('required', 'required');
        });
    } else if (method === 'bank_transfer') {
        if (ccDetails) ccDetails.style.display = 'none';
        if (bankDetails) bankDetails.style.display = 'block';
        ccInputs.forEach(input => {
            if (input) input.removeAttribute('required');
        });
    } else {
        if (ccDetails) ccDetails.style.display = 'none';
        if (bankDetails) bankDetails.style.display = 'none';
        ccInputs.forEach(input => {
            if (input) input.removeAttribute('required');
        });
    }
}

// Ödeme yöntemi seçimi
document.querySelectorAll('input[name="payment_method"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        // Tüm seçimleri kaldır
        document.querySelectorAll('.payment-method').forEach(function(m) {
            m.classList.remove('selected');
        });
        // Seçili olanı işaretle
        const parentLabel = this.closest('.payment-method');
        if (parentLabel) {
            parentLabel.classList.add('selected');
        }
        // Detay görünümünü güncelle
        updatePaymentDetailsVisibility();
    });
});

// İlk ödeme yöntemini varsayılan olarak seç ve kart dinleyicilerini tanımla
document.addEventListener('DOMContentLoaded', function() {
    let checkedRadio = document.querySelector('input[name="payment_method"]:checked');
    if (!checkedRadio) {
        const firstRadio = document.querySelector('input[name="payment_method"]');
        if (firstRadio) {
            firstRadio.checked = true;
            checkedRadio = firstRadio;
        }
    }
    
    if (checkedRadio) {
        document.querySelectorAll('.payment-method').forEach(function(m) {
            m.classList.remove('selected');
        });
        const label = checkedRadio.closest('.payment-method');
        if (label) {
            label.classList.add('selected');
        }
        updatePaymentDetailsVisibility();
    }

    // Kart Önizleme Güncellemeleri
    const cardNumInput = document.getElementById('cardNumberInput');
    const cardHolderInput = document.getElementById('cardHolderInput');
    const cardExpiryInput = document.getElementById('cardExpiryInput');
    const cardCvvInput = document.getElementById('cardCvvInput');
    const creditCardPreview = document.getElementById('creditCardPreview');

    const cardNumDisplay = document.getElementById('cardNumberDisplay');
    const cardHolderDisplay = document.getElementById('cardHolderDisplay');
    const cardExpiryDisplay = document.getElementById('cardExpiryDisplay');
    const cardCvvDisplay = document.getElementById('cardCvvDisplay');

    const logoFront = document.getElementById('cardLogoFront');
    const logoBack = document.getElementById('cardLogoBack');

    if (cardNumInput) {
        cardNumInput.addEventListener('input', function(e) {
            let val = this.value.replace(/\D/g, '');
            if (val.length > 16) {
                val = val.substring(0, 16);
            }
            
            // Logo tespiti
            let logoHtml = '<i class="far fa-credit-card"></i>';
            if (val.startsWith('4')) {
                logoHtml = '<i class="fab fa-cc-visa" style="color: #3b82f6;"></i>';
            } else if (val.startsWith('5')) {
                logoHtml = '<i class="fab fa-cc-mastercard" style="color: #ea4335;"></i>';
            } else if (val.startsWith('3')) {
                logoHtml = '<i class="fab fa-cc-amex" style="color: #10b981;"></i>';
            }
            if (logoFront) logoFront.innerHTML = logoHtml;
            if (logoBack) logoBack.innerHTML = logoHtml;
            
            // Boşluklu biçimlendirme
            let formatted = '';
            for (let i = 0; i < val.length; i++) {
                if (i > 0 && i % 4 === 0) {
                    formatted += ' ';
                }
                formatted += val[i];
            }
            this.value = formatted;
            
            // Önizleme güncelle
            let displayVal = formatted;
            const remaining = 16 - val.length;
            if (remaining > 0) {
                if (formatted.length > 0) displayVal += ' ';
                for (let i = 0; i < remaining; i++) {
                    if (i > 0 && i % 4 === 0) displayVal += ' ';
                    displayVal += '•';
                }
            }
            if (cardNumDisplay) cardNumDisplay.textContent = displayVal;
        });
    }

    if (cardHolderInput) {
        cardHolderInput.addEventListener('input', function() {
            let val = this.value.toUpperCase();
            // Türkçe karakterler ve harf/boşluk izni
            val = val.replace(/[^A-ZÇĞİÖŞÜ\s]/g, '');
            this.value = val;
            if (cardHolderDisplay) {
                cardHolderDisplay.textContent = val.trim() || 'AD SOYAD';
            }
        });
    }

    if (cardExpiryInput) {
        cardExpiryInput.addEventListener('input', function() {
            let val = this.value.replace(/\D/g, '');
            if (val.length > 4) val = val.substring(0, 4);
            
            if (val.length >= 2) {
                val = val.substring(0, 2) + '/' + val.substring(2);
            }
            this.value = val;
            if (cardExpiryDisplay) {
                cardExpiryDisplay.textContent = val || 'AA/YY';
            }
        });
    }

    if (cardCvvInput) {
        cardCvvInput.addEventListener('input', function() {
            let val = this.value.replace(/\D/g, '');
            if (val.length > 3) val = val.substring(0, 3);
            this.value = val;
            if (cardCvvDisplay) {
                cardCvvDisplay.textContent = val || '•••';
            }
        });
        
        // CVC Odaklanma - 3D Kart Döndürme
        cardCvvInput.addEventListener('focus', function() {
            if (creditCardPreview) creditCardPreview.classList.add('flipped');
        });
        
        cardCvvInput.addEventListener('blur', function() {
            if (creditCardPreview) creditCardPreview.classList.remove('flipped');
        });
    }

    // Adım 2 Form Validation Kontrolü
    const paymentFormElement = document.getElementById('paymentFormElement');
    if (paymentFormElement) {
        paymentFormElement.addEventListener('submit', function(e) {
            const selectedCard = document.querySelector('input[name="payment_method"]:checked');
            if (!selectedCard) {
                e.preventDefault();
                alert('Lütfen bir ödeme yöntemi seçiniz.');
                return false;
            }
            if (selectedCard.value === 'credit_card') {
                const number = (document.getElementById('cardNumberInput').value || '').replace(/\s/g, '');
                const holder = (document.getElementById('cardHolderInput').value || '').trim();
                const expiry = (document.getElementById('cardExpiryInput').value || '').trim();
                const cvv = (document.getElementById('cardCvvInput').value || '').trim();
                
                if (number.length !== 16 || holder === '' || expiry.length !== 5 || cvv.length !== 3) {
                    e.preventDefault();
                    alert('Lütfen kart bilgilerinizi eksiksiz ve doğru giriniz.');
                    return false;
                }
            }
        });
    }
});

// IBAN kopyalama fonksiyonu
function copyIban(elementId) {
    const ibanEl = document.getElementById(elementId);
    if (!ibanEl) return;
    const ibanText = ibanEl.textContent.trim();
    navigator.clipboard.writeText(ibanText).then(() => {
        const wrapper = ibanEl.closest('.iban-copy-wrapper');
        const btn = wrapper ? wrapper.querySelector('.btn-copy-iban') : null;
        if (btn) {
            const icon = btn.querySelector('i');
            const copyText = btn.querySelector('.copy-text');
            icon.className = 'fas fa-check';
            icon.style.color = '#10b981';
            if (copyText) copyText.textContent = 'Kopyalandı!';
            setTimeout(() => {
                icon.className = 'far fa-copy';
                icon.style.color = '';
                if (copyText) copyText.textContent = 'Kopyala';
            }, 2000);
        }
    }).catch(err => {
        console.error('Kopyalama başarısız:', err);
    });
}

// Sipariş numarası kopyalama fonksiyonu
function copyOrderNumber() {
    const orderNumEl = document.getElementById('transferOrderNumber');
    if (!orderNumEl) return;
    const orderNumText = orderNumEl.textContent.trim();
    navigator.clipboard.writeText(orderNumText).then(() => {
        const btn = document.querySelector('.btn-copy-order-number');
        if (btn) {
            const icon = btn.querySelector('i');
            const copyText = btn.querySelector('#copyOrderNumberText');
            icon.className = 'fas fa-check';
            icon.style.color = '#10b981';
            if (copyText) copyText.textContent = 'Kopyalandı!';
            setTimeout(() => {
                icon.className = 'far fa-copy';
                icon.style.color = '';
                if (copyText) copyText.textContent = 'Kopyala';
            }, 2000);
        }
    }).catch(err => {
        console.error('Sipariş no kopyalama başarısız:', err);
    });
}
    
document.addEventListener('DOMContentLoaded', function() {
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
    fetchCitiesAndDistricts()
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
            const defaultAddress = <?php echo json_encode($defaultAddress, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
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
    
    fetchCitiesAndDistricts()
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

