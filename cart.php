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

// Sepet içeriğini çek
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
            (SELECT image_path FROM product_images 
             WHERE product_id = p.id 
             ORDER BY 
               is_primary DESC, 
               sort_order ASC, 
               id ASC 
             LIMIT 1) as image,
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
            (SELECT image_path FROM product_images 
             WHERE product_id = p.id 
             ORDER BY 
               is_primary DESC, 
               sort_order ASC, 
               id ASC 
             LIMIT 1) as image,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('renk', 'color') LIMIT 1) as color,
            (SELECT attribute_value FROM product_attributes WHERE id = c.attribute_id AND attribute_name IN ('beden', 'size') LIMIT 1) as size
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ? AND c.user_id IS NULL
        ORDER BY c.created_at DESC",
        [$sessionId]
    );
}

// Toplam hesapla
$subtotal = 0; // İndirimli fiyat toplamı
$originalSubtotal = 0; // İndirimsiz fiyat toplamı
$cartCount = count($cartItems);
foreach ($cartItems as &$item) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $subtotal += $item['subtotal'];
    
    // İndirimsiz fiyat toplamı (compare_price varsa onu kullan, yoksa price'ı kullan)
    $originalPrice = $item['compare_price'] && $item['compare_price'] > $item['price'] 
        ? $item['compare_price'] 
        : $item['price'];
    $originalSubtotal += $originalPrice * $item['quantity'];
    
    $item['image_url'] = imageUrl($item['image'] ?? '');
}
unset($item);

$freeShippingThreshold = (float)getSetting('free_shipping_threshold', 2000); // Ücretsiz kargo eşiği
$remainingForFreeShipping = max(0, $freeShippingThreshold - $subtotal);

// Kargo ücreti hesapla
$shippingCost = (float)getSetting('shipping_cost', 99.99);
if ($subtotal >= $freeShippingThreshold) {
    $shippingCost = 0;
}

// Kupon indirimi hesapla
$couponDiscount = 0;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;

if ($appliedCoupon) {
    if ($subtotal >= $appliedCoupon['min_purchase']) {
        if ($appliedCoupon['type'] === 'percentage') {
            $couponDiscount = ($subtotal * $appliedCoupon['value']) / 100;
        } else {
            $couponDiscount = $appliedCoupon['value'];
        }
        // İndirim subtotal'dan fazla olamaz
        $couponDiscount = min($couponDiscount, $subtotal);
    } else {
        // Alt limit sağlanmıyorsa kuponu kaldır
        unset($_SESSION['applied_coupon']);
        $appliedCoupon = null;
    }
}

// Toplam: İndirimli fiyat - Kupon İndirimi + Kargo
$total = ($subtotal - $couponDiscount) + $shippingCost;

$pageTitle = 'Sepetim';
include __DIR__ . '/views/layouts/header.php';
?>

<section class="cart-page-section">
    <div class="container">
        <div class="cart-page-wrapper">
            <!-- Sol Taraf: Sepet İçeriği -->
            <div class="cart-content">
                <div class="cart-content-header">
                    <h1 class="cart-page-title">Sepetim (<?php echo $cartCount; ?>)</h1>
                </div>
                <div class="free-shipping-banner" style="<?php echo $remainingForFreeShipping > 0 ? '' : 'display: none;'; ?>">
                    <i class="fas fa-truck"></i>
                    <span>Ücretsiz kargo için sepetine <strong class="remaining-free-shipping">₺<?php echo number_format($remainingForFreeShipping, 2, ',', '.'); ?></strong> daha ürün ekle.</span>
                </div>
                <?php if (empty($cartItems)): ?>
                <div class="cart-empty-state">
                    <i class="fas fa-shopping-bag"></i>
                    <h2>Sepetiniz boş</h2>
                    <p>Alışverişe devam etmek için ürünleri keşfedin.</p>
                    <a href="<?php echo url(); ?>" class="btn-continue-shopping">Alışverişe Devam Et</a>
                </div>
                <?php else: ?>
                <div class="cart-items-list">
                    <?php foreach ($cartItems as $item): ?>
                    <div class="cart-item-page" data-cart-id="<?php echo $item['cart_id']; ?>">
                        <div class="cart-item-image-wrapper">
                            <a href="<?php echo url('product/' . $item['slug']); ?>">
                                <img src="<?php echo $item['image_url']; ?>" alt="<?php echo e($item['name']); ?>" class="cart-item-page-image" onerror="this.src='<?php echo url('public/images/no-image.svg'); ?>'">
                            </a>
                        </div>
                        <div class="cart-item-info">
                            <h3 class="cart-item-page-name">
                                <a href="<?php echo url('product/' . $item['slug']); ?>"><?php echo e($item['name']); ?></a>
                            </h3>
                            <div class="cart-item-page-price">
                                <?php if ($item['compare_price'] && $item['compare_price'] > $item['price']): ?>
                                <span class="cart-item-old-price">₺<?php echo number_format($item['compare_price'], 2, ',', '.'); ?></span>
                                <?php endif; ?>
                                <span class="cart-item-current-price">₺<?php echo number_format($item['price'], 2, ',', '.'); ?></span>
                            </div>
                            <div class="cart-item-page-details">
                                <div class="cart-item-detail-row">
                                    <span class="cart-item-detail-label">Ürün Kodu:</span>
                                    <span class="cart-item-detail-value"><?php echo e($item['sku'] ?? '-'); ?></span>
                                </div>
                                <?php if ($item['size']): ?>
                                <div class="cart-item-detail-row">
                                    <span class="cart-item-detail-label">Beden:</span>
                                    <span class="cart-item-detail-value"><?php echo e($item['size']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-page-quantity">
                                <label class="quantity-label-page">Adet</label>
                                <div class="quantity-control-page">
                                    <button type="button" class="quantity-btn" onclick="stepCartQuantity(<?php echo $item['cart_id']; ?>, -1)">-</button>
                                    <input type="number" class="quantity-input-page" value="<?php echo $item['quantity']; ?>" min="1" 
                                           onchange="updateCartQuantity(<?php echo $item['cart_id']; ?>, this.value)"
                                           onblur="if(this.value < 1) { this.value = 1; updateCartQuantity(<?php echo $item['cart_id']; ?>, 1); }">
                                    <button type="button" class="quantity-btn" onclick="stepCartQuantity(<?php echo $item['cart_id']; ?>, 1)">+</button>
                                </div>
                            </div>
                            <div class="cart-item-page-total">
                                <span class="cart-item-total-label">Toplam:</span>
                                <span class="cart-item-total-price">₺<?php echo number_format($item['subtotal'], 2, ',', '.'); ?></span>
                            </div>
                        </div>
                        <div class="cart-item-actions-page">
                            <button type="button" class="cart-item-remove-page" onclick="removeCartItemPage(<?php echo $item['cart_id']; ?>)" aria-label="Ürünü Kaldır">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sağ Taraf: Sipariş Özeti -->
            <div class="cart-summary">
                <div class="cart-summary-content">
                    <h2 class="cart-summary-title">Sipariş Özeti</h2>
                    
                    <div class="cart-summary-row">
                        <span class="cart-summary-label">İndirimsiz Fiyat</span>
                        <span class="cart-summary-value cart-summary-original">₺<?php echo number_format($originalSubtotal, 2, ',', '.'); ?></span>
                    </div>
                    
                    <div class="cart-summary-row">
                        <span class="cart-summary-label">İndirimli Fiyat</span>
                        <span class="cart-summary-value cart-summary-discounted">₺<?php echo number_format($subtotal, 2, ',', '.'); ?></span>
                    </div>

                    <div class="cart-summary-row coupon-discount-row" style="<?php echo $couponDiscount > 0 ? '' : 'display: none;'; ?>">
                        <span class="cart-summary-label coupon-label">Kupon İndirimi (<?php echo $appliedCoupon ? e($appliedCoupon['code']) : ''; ?>)</span>
                        <span class="cart-summary-value text-success coupon-value">-₺<?php echo number_format($couponDiscount, 2, ',', '.'); ?></span>
                    </div>
                    
                    <div class="cart-summary-row">
                        <span class="cart-summary-label">Kargo</span>
                        <span class="cart-summary-value cart-summary-shipping"><?php echo $shippingCost > 0 ? '₺' . number_format($shippingCost, 2, ',', '.') : 'Ücretsiz'; ?></span>
                    </div>
                    
                    <div class="cart-summary-row cart-summary-total">
                        <span class="cart-summary-label">Toplam</span>
                        <span class="cart-summary-value cart-summary-total-val">₺<?php echo number_format($total, 2, ',', '.'); ?></span>
                    </div>

                    <!-- Coupon Code Input -->
                    <div class="coupon-section mt-4">
                        <div class="coupon-input-wrapper">
                            <input type="text" id="couponCode" placeholder="İndirim Kuponu" class="form-control" value="<?php echo $appliedCoupon ? e($appliedCoupon['code']) : ''; ?>">
                            <button type="button" class="btn btn-dark" onclick="applyCoupon()">Uygula</button>
                        </div>
                        <?php if ($appliedCoupon): ?>
                        <div class="applied-coupon-info mt-2">
                            <span class="text-success small">Kupon uygulandı!</span>
                            <a href="javascript:void(0)" onclick="removeCoupon()" class="text-danger small ml-2">Kaldır</a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <a href="<?php echo url('checkout'); ?>" class="btn-complete-shopping" id="btnCompleteShopping">
                        ALIŞVERİŞİ TAMAMLA
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    
                    <div class="cart-security-badges">
                        <div class="security-badge">
                            <i class="fas fa-shield-alt"></i>
                            <span>256 Bit SSL ile güvende alışveriş</span>
                        </div>
                        <div class="security-badge">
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
// Alışverişi tamamla butonuna tıklanınca giriş kontrolü
document.addEventListener('DOMContentLoaded', function() {
    const btnCompleteShopping = document.getElementById('btnCompleteShopping');
    if (btnCompleteShopping) {
        btnCompleteShopping.addEventListener('click', function(e) {
            // Giriş yapılmamışsa
            if (!window.isLoggedIn) {
                e.preventDefault();
                // Giriş sayfasına yönlendir (sepet sayfasına geri dönmek için redirect parametresi ekle)
                window.location.href = '<?php echo url('login'); ?>?redirect=<?php echo urlencode(url('cart')); ?>';
            }
        });
    }
});


function stepCartQuantity(cartId, change) {
    const itemRow = document.querySelector(`.cart-item-page[data-cart-id="${cartId}"]`);
    if (itemRow) {
        const qtyInput = itemRow.querySelector('.quantity-input-page');
        if (qtyInput) {
            let currentQty = parseInt(qtyInput.value) || 1;
            let newQty = currentQty + change;
            if (newQty < 1) newQty = 1;
            updateCartQuantity(cartId, newQty);
        }
    }
}

function updateCartQuantity(cartId, quantity) {
    quantity = parseInt(quantity);
    if (quantity < 1) quantity = 1;
    
    fetch('<?php echo url('api/cart/update.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            cart_id: cartId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.totals) {
            const totals = data.totals;
            
            // 1. Miktar input değerini güncelle
            const itemRow = document.querySelector(`.cart-item-page[data-cart-id="${cartId}"]`);
            if (itemRow) {
                const qtyInput = itemRow.querySelector('.quantity-input-page');
                if (qtyInput) qtyInput.value = quantity;
                
                // 2. Ürünün satırdaki toplam tutarını güncelle
                const itemTotalVal = itemRow.querySelector('.cart-item-total-price');
                if (itemTotalVal) itemTotalVal.textContent = totals.item_subtotal;
            }
            
            // 3. Sepet sayacı ve başlığı güncelle
            const cartBadge = document.querySelector('.cart-badge');
            if (cartBadge) {
                cartBadge.textContent = totals.cart_count;
                if (totals.cart_count === 0) {
                    cartBadge.style.display = 'none';
                } else {
                    cartBadge.style.display = 'flex';
                }
            }
            const cartPageTitle = document.querySelector('.cart-page-title');
            if (cartPageTitle) {
                cartPageTitle.textContent = `Sepetim (${totals.cart_count})`;
            }
            
            // 4. Sipariş özeti değerlerini güncelle
            const originalVal = document.querySelector('.cart-summary-original');
            if (originalVal) originalVal.textContent = totals.original_subtotal;
            
            const discountedVal = document.querySelector('.cart-summary-discounted');
            if (discountedVal) discountedVal.textContent = totals.subtotal;
            
            const shippingVal = document.querySelector('.cart-summary-shipping');
            if (shippingVal) shippingVal.textContent = totals.shipping_cost;
            
            const totalVal = document.querySelector('.cart-summary-total-val');
            if (totalVal) totalVal.textContent = totals.total;
            
            // 5. Kupon satırını güncelle
            const couponRow = document.querySelector('.coupon-discount-row');
            if (couponRow) {
                if (totals.has_coupon) {
                    couponRow.style.display = '';
                    const couponLabel = couponRow.querySelector('.coupon-label');
                    if (couponLabel) couponLabel.textContent = `Kupon İndirimi (${totals.coupon_code})`;
                    const couponVal = couponRow.querySelector('.coupon-value');
                    if (couponVal) couponVal.textContent = '-' + totals.coupon_discount;
                } else {
                    couponRow.style.display = 'none';
                }
            }
            
            // 6. Ücretsiz kargo bannerını güncelle
            const freeShippingBanner = document.querySelector('.free-shipping-banner');
            if (freeShippingBanner) {
                if (totals.has_free_shipping) {
                    freeShippingBanner.style.display = 'none';
                } else {
                    freeShippingBanner.style.display = '';
                    const remainingVal = freeShippingBanner.querySelector('.remaining-free-shipping');
                    if (remainingVal) remainingVal.textContent = totals.remaining_free_shipping;
                }
            }
        } else {
            alert(data.message || 'Bir hata oluştu');
        }
    })
    .catch(error => {
        console.error('Miktar güncelleme hatası:', error);
        alert('Bir hata oluştu');
    });
}

function removeCartItemPage(cartId) {
    if (!confirm('Bu ürünü sepetten çıkarmak istediğinize emin misiniz?')) {
        return;
    }
    
    fetch('<?php echo url('api/cart/remove.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            cart_id: cartId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Bir hata oluştu');
        }
    })
    .catch(error => {
        console.error('Ürün silme hatası:', error);
        alert('Bir hata oluştu');
    });
}
function applyCoupon() {
    const code = document.getElementById('couponCode').value;
    if (!code) return;
    
    fetch('<?php echo url('api/cart/apply-coupon.php'); ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code: code })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    });
}

function removeCoupon() {
    fetch('<?php echo url('api/cart/remove-coupon.php'); ?>', { method: 'POST' })
    .then(() => location.reload());
}
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

