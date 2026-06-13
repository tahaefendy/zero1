<?php
require __DIR__ . '/includes/init.php';

// Giriş kontrolü
if (!isLoggedIn()) {
    setFlashMessage('error', 'Bu sayfaya erişmek için giriş yapmalısınız.');
    redirect('login?redirect=orders');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// Kullanıcının siparişlerini çek
$orders = $db->fetchAll(
    "SELECT 
        id,
        order_number,
        status,
        subtotal,
        shipping_cost,
        total_amount,
        shipping_address,
        payment_method,
        payment_status,
        created_at
    FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC",
    [$userId]
);

// Her sipariş için detayları çek
foreach ($orders as &$order) {
    // Sipariş detaylarını çek
    $orderItems = $db->fetchAll(
        "SELECT 
            oi.id,
            oi.product_id,
            oi.product_name,
            oi.product_sku,
            oi.quantity,
            oi.unit_price,
            oi.total_price,
            oi.attribute_info,
            (SELECT image_path FROM product_images WHERE product_id = oi.product_id AND is_primary = 1 LIMIT 1) as image
        FROM order_items oi
        WHERE oi.order_id = ?
        ORDER BY oi.id ASC",
        [$order['id']]
    );
    
    // Görselleri ekle ve yorum durumunu kontrol et
    foreach ($orderItems as &$item) {
        $item['image_url'] = imageUrl($item['image'] ?? '');
        // Attribute bilgisini decode et
        if ($item['attribute_info']) {
            $item['attributes'] = json_decode($item['attribute_info'], true);
        } else {
            $item['attributes'] = [];
        }
        
        // Bu ürün için yorum yapılmış mı kontrol et
        $existingReview = $db->fetch(
            "SELECT id, rating, comment, is_anonymous FROM reviews WHERE user_id = ? AND product_id = ? AND order_id = ?",
            [$userId, $item['product_id'], $order['id']]
        );
        $item['has_review'] = $existingReview ? true : false;
        $item['review'] = $existingReview;
    }
    unset($item);
    
    $order['items'] = $orderItems;
    
    // Adres bilgisini decode et
    if ($order['shipping_address']) {
        $order['address'] = json_decode($order['shipping_address'], true);
    } else {
        $order['address'] = [];
    }
    
    // Durum Türkçe çevirisi
    $statusLabels = [
        'pending' => 'Beklemede',
        'processing' => 'Hazırlanıyor',
        'shipped' => 'Kargoya Verildi',
        'delivered' => 'Teslim Edildi',
        'cancelled' => 'İptal Edildi',
        'refunded' => 'İade Edildi'
    ];
    $order['status_label'] = $statusLabels[$order['status']] ?? $order['status'];
    
    // Ödeme durumu Türkçe çevirisi
    $paymentStatusLabels = [
        'pending' => 'Beklemede',
        'paid' => 'Ödendi',
        'failed' => 'Başarısız',
        'refunded' => 'İade Edildi'
    ];
    $order['payment_status_label'] = $paymentStatusLabels[$order['payment_status']] ?? $order['payment_status'];
    
    // Ödeme yöntemi Türkçe çevirisi
    $paymentMethodLabels = [
        'credit_card' => 'Kredi Kartı / Banka Kartı',
        'bank_transfer' => 'Havale / EFT',
        'cash_on_delivery' => 'Kapıda Ödeme'
    ];
    $order['payment_method_label'] = $paymentMethodLabels[$order['payment_method']] ?? $order['payment_method'];
}

$pageTitle = 'Siparişlerim';
include __DIR__ . '/views/layouts/header.php';
?>

<style>
/* Modern, Zero1 Dark theme aligned review button design */
.btn-review-add {
    background: linear-gradient(135deg, #cc3636 0%, #8b1f1f 100%) !important;
    border: none !important;
    color: #ffffff !important;
    padding: 8px 18px !important;
    border-radius: 8px !important;
    cursor: pointer !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    box-shadow: 0 4px 15px rgba(204, 54, 54, 0.25) !important;
    outline: none !important;
    text-transform: none !important;
}
.btn-review-add:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 20px rgba(204, 54, 54, 0.45) !important;
    filter: brightness(1.1) !important;
}
.btn-review-add i {
    font-size: 12px !important;
    color: #ffffff !important;
}
.btn-review-edit {
    background: rgba(255, 255, 255, 0.05) !important;
    border: 1px solid rgba(255, 255, 255, 0.1) !important;
    color: #e5e7eb !important;
    padding: 8px 18px !important;
    border-radius: 8px !important;
    cursor: pointer !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    outline: none !important;
}
.btn-review-edit:hover {
    background: rgba(255, 255, 255, 0.1) !important;
    border-color: rgba(255, 255, 255, 0.2) !important;
    color: #ffffff !important;
    transform: translateY(-2px) !important;
}
.order-item-review {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    margin-top: 12px !important;
}

/* Modal styles fallback */
.review-modal {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    background: rgba(0, 0, 0, 0.8) !important;
    backdrop-filter: blur(10px) !important;
    display: none;
    align-items: center !important;
    justify-content: center !important;
    z-index: 999999 !important;
    opacity: 0 !important;
    transition: opacity 0.3s ease !important;
}
.review-modal.active {
    display: flex !important;
    opacity: 1 !important;
}
.review-modal-content {
    background: #111625 !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 24px !important;
    padding: 35px !important;
    width: 90% !important;
    max-width: 500px !important;
    position: relative !important;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5) !important;
    transform: scale(0.9) !important;
    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
}
.review-modal.active .review-modal-content {
    transform: scale(1) !important;
}

/* Modal Header styling */
.review-modal-header {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    margin-bottom: 25px !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    padding-bottom: 15px !important;
}
.review-modal-header h3 {
    font-size: 20px !important;
    font-weight: 700 !important;
    color: #ffffff !important;
    margin: 0 !important;
}
.review-modal-close {
    background: rgba(255, 255, 255, 0.05) !important;
    border: 1px solid rgba(255, 255, 255, 0.1) !important;
    color: #9ca3af !important;
    font-size: 22px !important;
    cursor: pointer !important;
    width: 34px !important;
    height: 34px !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    transition: all 0.2s ease !important;
    line-height: 1 !important;
}
.review-modal-close:hover {
    background: rgba(255, 255, 255, 0.1) !important;
    color: #ffffff !important;
    transform: rotate(90deg) !important;
}

/* Form groups and labels */
.review-form-group {
    margin-bottom: 22px !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-start !important;
}
.review-form-group label {
    display: block !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    color: #e5e7eb !important;
    margin-bottom: 8px !important;
    text-align: left !important;
}

/* Star rating styling */
.star-rating {
    display: flex !important;
    gap: 8px !important;
    font-size: 32px !important;
    line-height: 1 !important;
    margin-bottom: 5px !important;
}
.star-rating .star {
    color: #4b5563 !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
    user-select: none !important;
}
.star-rating .star:hover {
    transform: scale(1.2) !important;
}
.star-rating .star.active {
    color: #fbbf24 !important;
    text-shadow: 0 0 10px rgba(251, 191, 36, 0.3) !important;
}

/* Inputs and textareas styling */
.review-form-group input[type="text"],
.review-form-group textarea {
    width: 100% !important;
    background: rgba(255, 255, 255, 0.03) !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 10px !important;
    padding: 12px 16px !important;
    color: #ffffff !important;
    font-family: inherit !important;
    font-size: 14.5px !important;
    transition: all 0.2s ease !important;
    box-sizing: border-box !important;
}
.review-form-group input[type="text"]:focus,
.review-form-group textarea:focus {
    border-color: #cc3636 !important;
    background: rgba(255, 255, 255, 0.05) !important;
    outline: none !important;
    box-shadow: 0 0 0 3px rgba(204, 54, 54, 0.15) !important;
}
.review-form-group textarea {
    resize: vertical !important;
    min-height: 100px !important;
}

/* Checkbox styling */
.review-checkbox-label {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    cursor: pointer !important;
    font-size: 14px !important;
    color: #d1d5db !important;
    user-select: none !important;
    text-align: left !important;
}
.review-checkbox-label input[type="checkbox"] {
    accent-color: #cc3636 !important;
    width: 16px !important;
    height: 16px !important;
    cursor: pointer !important;
    margin: 0 !important;
}
.review-checkbox-hint {
    display: block !important;
    font-size: 12px !important;
    color: #9ca3af !important;
    margin-top: 6px !important;
    padding-left: 26px !important;
    text-align: left !important;
    line-height: 1.4 !important;
}

/* Actions styling */
.review-form-actions {
    display: flex !important;
    gap: 15px !important;
    margin-top: 30px !important;
    width: 100% !important;
}
.btn-review-cancel,
.btn-review-submit {
    flex: 1 !important;
    padding: 13px !important;
    border-radius: 10px !important;
    font-size: 14.5px !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
    border: none !important;
    text-align: center !important;
    outline: none !important;
    display: block !important;
}
.btn-review-cancel {
    background: rgba(255, 255, 255, 0.05) !important;
    color: #d1d5db !important;
}
.btn-review-cancel:hover {
    background: rgba(255, 255, 255, 0.1) !important;
    color: #ffffff !important;
}
.btn-review-submit {
    background: linear-gradient(135deg, #cc3636 0%, #8b1f1f 100%) !important;
    color: #ffffff !important;
    box-shadow: 0 4px 15px rgba(204, 54, 54, 0.2) !important;
}
.btn-review-submit:hover {
    transform: translateY(-1px) !important;
    box-shadow: 0 6px 20px rgba(204, 54, 54, 0.35) !important;
    filter: brightness(1.1) !important;
}
.btn-review-submit:disabled {
    opacity: 0.6 !important;
    cursor: not-allowed !important;
    transform: none !important;
}
</style>

<section class="orders-section">
    <div class="container">
        <div class="orders-wrapper">
            <div class="orders-header">
                <h1>Siparişlerim</h1>
                <p>Tüm siparişlerinizi buradan görüntüleyebilirsiniz</p>
            </div>

            <?php if (empty($orders)): ?>
                <div class="orders-empty-state">
                    <div class="orders-empty-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <h2>Henüz Sipariş Vermediniz</h2>
                    <p>Daha önce sipariş vermediniz. Alışverişe başlamak için ürünlerimizi keşfedin.</p>
                    <a href="<?php echo url('products'); ?>" class="btn-orders-shopping">
                        <i class="fas fa-shopping-cart"></i>
                        Alışverişe Başla
                    </a>
                </div>
            <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($orders as $index => $order): ?>
                    <div class="order-card" data-order-id="<?php echo $order['id']; ?>">
                        <div class="order-card-header" onclick="toggleOrderDetails(<?php echo $order['id']; ?>)">
                            <div class="order-header-left">
                                <div class="order-number">
                                    <i class="fas fa-receipt"></i>
                                    <span>Sipariş No: <strong><?php echo e($order['order_number']); ?></strong></span>
                                </div>
                                <div class="order-date">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="order-header-right">
                                <div class="order-status-badge order-status-<?php echo $order['status']; ?>">
                                    <?php echo e($order['status_label']); ?>
                                </div>
                                <div class="order-toggle-icon">
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Sipariş Özeti (Her Zaman Görünür) -->
                        <div class="order-summary-preview" onclick="toggleOrderDetails(<?php echo $order['id']; ?>)">
                            <div class="order-products-preview">
                                <?php foreach (array_slice($order['items'], 0, 4) as $item): ?>
                                <div class="order-product-preview-image">
                                    <img src="<?php echo $item['image_url']; ?>" 
                                         alt="<?php echo e($item['product_name']); ?>"
                                         onerror="this.src='<?php echo url('public/images/no-image.svg'); ?>'">
                                    <?php if ($item['quantity'] > 1): ?>
                                        <span class="product-quantity-badge"><?php echo $item['quantity']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                <?php if (count($order['items']) > 4): ?>
                                <div class="order-product-preview-more">
                                    <span>+<?php echo count($order['items']) - 4; ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="order-products-summary-text" style="flex: 1; margin: 0 30px; font-size: 13px; color: #a0a0a0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; text-align: left;">
                                <?php 
                                $summary = [];
                                foreach ($order['items'] as $item) {
                                    $summary[] = e($item['product_name']) . ' (' . $item['quantity'] . ' Adet)';
                                }
                                echo implode(', ', $summary);
                                ?>
                            </div>
                            <div class="order-total-preview">
                                <span class="order-total-label">Toplam:</span>
                                <span class="order-total-amount">₺<?php echo number_format($order['total_amount'], 2, ',', '.'); ?></span>
                            </div>
                        </div>

                        <div class="order-card-body order-details" id="orderDetails<?php echo $order['id']; ?>" style="display: none;">
                            <!-- Sipariş Ürünleri -->
                            <div class="order-items">
                                <h3 class="order-section-title">
                                    <i class="fas fa-box"></i>
                                    Sipariş Detayları
                                </h3>
                                <div class="order-items-list">
                                    <?php foreach ($order['items'] as $item): ?>
                                    <div class="order-item">
                                        <div class="order-item-image">
                                            <img src="<?php echo $item['image_url']; ?>" 
                                                 alt="<?php echo e($item['product_name']); ?>"
                                                 onerror="this.src='<?php echo url('public/images/no-image.svg'); ?>'">
                                        </div>
                                        <div class="order-item-info">
                                            <h4 class="order-item-name">
                                                <?php 
                                                // Ürün slug'ını çek
                                                $productSlug = $db->fetch("SELECT slug FROM products WHERE id = ?", [$item['product_id']]);
                                                if ($productSlug):
                                                ?>
                                                    <a href="<?php echo url('product/' . $productSlug['slug']); ?>">
                                                        <?php echo e($item['product_name']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <?php echo e($item['product_name']); ?>
                                                <?php endif; ?>
                                            </h4>
                                            <?php if (!empty($item['attributes'])): ?>
                                            <div class="order-item-attributes">
                                                <?php if (isset($item['attributes']['size'])): ?>
                                                    <span class="order-item-attr">Beden: <?php echo e($item['attributes']['size']); ?></span>
                                                <?php endif; ?>
                                                <?php if (isset($item['attributes']['color'])): ?>
                                                    <span class="order-item-attr">Renk: <?php echo e($item['attributes']['color']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                            <div class="order-item-details">
                                                <span class="order-item-quantity">Adet: <?php echo $item['quantity']; ?></span>
                                                <?php if ($item['product_sku']): ?>
                                                    <span class="order-item-sku">SKU: <?php echo e($item['product_sku']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($order['status'] === 'delivered'): ?>
                                                <div class="order-item-review">
                                                    <?php if ($item['has_review']): ?>
                                                        <span class="review-status-badge">
                                                            <i class="fas fa-check-circle"></i> Yorumunuz Yapıldı
                                                        </span>
                                                        <button class="btn-review-edit" 
                                                                data-product-id="<?php echo $item['product_id']; ?>" 
                                                                data-order-id="<?php echo $order['id']; ?>" 
                                                                data-rating="<?php echo $item['review']['rating']; ?>" 
                                                                data-comment="<?php echo e($item['review']['comment']); ?>" 
                                                                data-anonymous="<?php echo $item['review']['is_anonymous'] ?? 0; ?>">
                                                            <span><i class="fas fa-edit"></i> Yorumu Düzenle</span>
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn-review-add" 
                                                                data-product-id="<?php echo $item['product_id']; ?>" 
                                                                data-order-id="<?php echo $order['id']; ?>">
                                                            <span><i class="fas fa-star"></i> Yorum Yap</span>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="order-item-price">
                                            <span class="order-item-unit-price">₺<?php echo number_format($item['unit_price'], 2, ',', '.'); ?></span>
                                            <span class="order-item-total-price">₺<?php echo number_format($item['total_price'], 2, ',', '.'); ?></span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Sipariş Bilgileri -->
                            <div class="order-info-grid">
                                <div class="order-info-card">
                                    <h3 class="order-section-title">
                                        <i class="fas fa-map-marker-alt"></i>
                                        Teslimat Adresi
                                    </h3>
                                    <div class="order-info-content">
                                        <?php if (!empty($order['address'])): ?>
                                            <p class="order-address-name">
                                                <strong><?php echo e($order['address']['first_name'] ?? ''); ?> <?php echo e($order['address']['last_name'] ?? ''); ?></strong>
                                            </p>
                                            <p class="order-address-phone">
                                                <i class="fas fa-phone"></i>
                                                <?php echo e($order['address']['phone'] ?? ''); ?>
                                            </p>
                                            <p class="order-address-text">
                                                <?php echo e($order['address']['address_line1'] ?? ''); ?><br>
                                                <?php if (!empty($order['address']['address_line2'])): ?>
                                                    <?php echo e($order['address']['address_line2']); ?><br>
                                                <?php endif; ?>
                                                <?php echo e($order['address']['district'] ?? ''); ?> / <?php echo e($order['address']['city'] ?? ''); ?><br>
                                                <?php if (!empty($order['address']['postal_code'])): ?>
                                                    <?php echo e($order['address']['postal_code']); ?><br>
                                                <?php endif; ?>
                                                <?php echo e($order['address']['country'] ?? 'Türkiye'); ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="order-info-empty">Adres bilgisi bulunamadı.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="order-info-card">
                                    <h3 class="order-section-title">
                                        <i class="fas fa-credit-card"></i>
                                        Ödeme Bilgileri
                                    </h3>
                                    <div class="order-info-content">
                                        <div class="order-info-row">
                                            <span class="order-info-label">Ödeme Yöntemi:</span>
                                            <span class="order-info-value"><?php echo e($order['payment_method_label']); ?></span>
                                        </div>
                                        <div class="order-info-row">
                                            <span class="order-info-label">Ödeme Durumu:</span>
                                            <span class="order-info-value order-payment-status-<?php echo $order['payment_status']; ?>">
                                                <?php echo e($order['payment_status_label']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Sipariş Özeti -->
                            <div class="order-summary">
                                <h3 class="order-section-title">
                                    <i class="fas fa-calculator"></i>
                                    Sipariş Özeti
                                </h3>
                                <div class="order-summary-content">
                                    <div class="order-summary-row">
                                        <span class="order-summary-label">Ara Toplam:</span>
                                        <span class="order-summary-value">₺<?php echo number_format($order['subtotal'], 2, ',', '.'); ?></span>
                                    </div>
                                    <div class="order-summary-row">
                                        <span class="order-summary-label">Kargo:</span>
                                        <span class="order-summary-value">
                                            <?php echo $order['shipping_cost'] > 0 ? '₺' . number_format($order['shipping_cost'], 2, ',', '.') : 'Ücretsiz'; ?>
                                        </span>
                                    </div>
                                    <div class="order-summary-row order-summary-total">
                                        <span class="order-summary-label">Toplam:</span>
                                        <span class="order-summary-value">₺<?php echo number_format($order['total_amount'], 2, ',', '.'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Yorum Yapma Modal -->
<div id="reviewModal" class="review-modal" style="display: none;">
    <div class="review-modal-content">
        <div class="review-modal-header">
            <h3>Ürün Yorumu</h3>
            <button class="review-modal-close" onclick="closeReviewModal()">&times;</button>
        </div>
        <form id="reviewForm" onsubmit="submitReview(event)">
            <input type="hidden" id="review_product_id" name="product_id">
            <input type="hidden" id="review_order_id" name="order_id">
            
            <div class="review-form-group">
                <label>Yıldız Puanı *</label>
                <div class="star-rating" id="starRating">
                    <span class="star" data-rating="1">★</span>
                    <span class="star" data-rating="2">★</span>
                    <span class="star" data-rating="3">★</span>
                    <span class="star" data-rating="4">★</span>
                    <span class="star" data-rating="5">★</span>
                </div>
                <input type="hidden" id="review_rating" name="rating" required>
            </div>
            
            <div class="review-form-group">
                <label for="review_title">Yorum Başlığı</label>
                <input type="text" id="review_title" name="title" placeholder="Yorum başlığı (opsiyonel)">
            </div>
            
            <div class="review-form-group">
                <label for="review_comment">Yorumunuz *</label>
                <textarea id="review_comment" name="comment" rows="5" placeholder="Ürün hakkındaki görüşlerinizi paylaşın..." required></textarea>
            </div>
            
            <div class="review-form-group">
                <label class="review-checkbox-label">
                    <input type="checkbox" id="review_anonymous" name="is_anonymous" value="1">
                    <span>İsmimin gizli olmasını istiyorum</span>
                </label>
                <small class="review-checkbox-hint">Seçerseniz yorumlarda sadece isim ve soy isminizin baş harfleri görünecektir.</small>
            </div>
            
            <div class="review-form-actions">
                <button type="button" class="btn-review-cancel" onclick="closeReviewModal()">
                    <span>İptal</span>
                </button>
                <button type="submit" class="btn-review-submit">
                    <span>Yorumu Gönder</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentRating = 0;

function toggleOrderDetails(orderId) {
    const orderCard = document.querySelector(`[data-order-id="${orderId}"]`);
    const details = document.getElementById(`orderDetails${orderId}`);
    const icon = orderCard.querySelector('.order-toggle-icon i');
    const header = orderCard.querySelector('.order-card-header');
    
    if (!details || !icon || !header) {
        console.error('Order details elements not found');
        return;
    }
    
    if (details.style.display === 'none' || details.style.display === '') {
        details.style.display = 'block';
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-up');
        header.classList.add('active');
        
        // Smooth scroll to details
        setTimeout(() => {
            details.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);
    } else {
        details.style.display = 'none';
        icon.classList.remove('fa-chevron-up');
        icon.classList.add('fa-chevron-down');
        header.classList.remove('active');
    }
}

function openReviewModal(productId, orderId, rating = 0, comment = '', isAnonymous = 0) {
    document.getElementById('review_product_id').value = productId;
    document.getElementById('review_order_id').value = orderId;
    document.getElementById('review_rating').value = rating;
    document.getElementById('review_comment').value = comment;
    document.getElementById('review_title').value = '';
    document.getElementById('review_anonymous').checked = isAnonymous == 1;
    
    currentRating = rating;
    updateStarDisplay(rating);
    
    const modal = document.getElementById('reviewModal');
    modal.style.display = 'flex';
    setTimeout(() => {
        modal.classList.add('active');
    }, 10);
    document.body.style.overflow = 'hidden';
}

function closeReviewModal() {
    const modal = document.getElementById('reviewModal');
    modal.classList.remove('active');
    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
    document.body.style.overflow = '';
    document.getElementById('reviewForm').reset();
    currentRating = 0;
    updateStarDisplay(0);
}

// Yıldız seçimi ve Buton Tıklamaları
document.addEventListener('click', function(e) {
    const btnAdd = e.target.closest('.btn-review-add');
    const btnEdit = e.target.closest('.btn-review-edit');
    
    if (btnAdd) {
        e.preventDefault();
        const productId = btnAdd.dataset.productId;
        const orderId = btnAdd.dataset.orderId;
        openReviewModal(productId, orderId);
    } else if (btnEdit) {
        e.preventDefault();
        const productId = btnEdit.dataset.productId;
        const orderId = btnEdit.dataset.orderId;
        const rating = parseInt(btnEdit.dataset.rating) || 0;
        const comment = btnEdit.dataset.comment || '';
        const anonymous = parseInt(btnEdit.dataset.anonymous) || 0;
        openReviewModal(productId, orderId, rating, comment, anonymous);
    }
});

const stars = document.querySelectorAll('.star');
stars.forEach(star => {
    star.addEventListener('click', function() {
        currentRating = parseInt(this.dataset.rating);
        document.getElementById('review_rating').value = currentRating;
        updateStarDisplay(currentRating);
    });
    
    star.addEventListener('mouseenter', function() {
        const hoverRating = parseInt(this.dataset.rating);
        updateStarDisplay(hoverRating);
    });
});

const starRating = document.getElementById('starRating');
if (starRating) {
    starRating.addEventListener('mouseleave', function() {
        updateStarDisplay(currentRating);
    });
}

function updateStarDisplay(rating) {
    const stars = document.querySelectorAll('.star');
    stars.forEach((star, index) => {
        if (index < rating) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

function submitReview(event) {
    event.preventDefault();
    
    const formData = new FormData(document.getElementById('reviewForm'));
    const rating = parseInt(formData.get('rating'));
    
    if (rating < 1 || rating > 5) {
        showToast('warning', 'Uyarı', 'Lütfen yıldız puanı seçin.');
        return;
    }
    
    // Submit butonunu devre dışı bırak
    const submitBtn = document.querySelector('.btn-review-submit');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span>Gönderiliyor...</span>';
    
    // AJAX ile gönder
    fetch('<?php echo url('api/reviews/add'); ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', 'Başarılı', data.message);
            setTimeout(() => {
                closeReviewModal();
                location.reload();
            }, 1500);
        } else {
            showToast('error', 'Hata', data.message || 'Bir hata oluştu.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'Hata', 'Bir hata oluştu. Lütfen tekrar deneyin.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

// Toast Notification Fonksiyonu
function showToast(type, title, message) {
    // Mevcut toast'ı kaldır
    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }
    
    // Yeni toast oluştur
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    
    // İkon belirle
    let icon = '✓';
    if (type === 'success') icon = '<i class="fas fa-check-circle"></i>';
    else if (type === 'error') icon = '<i class="fas fa-exclamation-circle"></i>';
    else if (type === 'warning') icon = '<i class="fas fa-exclamation-triangle"></i>';
    else icon = '<i class="fas fa-info-circle"></i>';
    
    toast.innerHTML = `
        <div class="toast-icon">${icon}</div>
        <div class="toast-content">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;
    
    document.body.appendChild(toast);
    
    // 5 saniye sonra otomatik kapat
    setTimeout(() => {
        if (toast.parentElement) {
            toast.style.animation = 'fadeOut 0.3s ease-out';
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 300);
        }
    }, 5000);
}

// Modal dışına tıklayınca kapat
const reviewModal = document.getElementById('reviewModal');
if (reviewModal) {
    reviewModal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeReviewModal();
        }
    });
}
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

