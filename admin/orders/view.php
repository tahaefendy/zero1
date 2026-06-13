<?php
/**
 * Sipariş Detayı
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Sipariş Detayı';
$currentPage = 'orders';

$db = Database::getInstance();

$order_id = $_GET['id'] ?? 0;
if (!$order_id) {
    redirect('admin/orders');
}

$order = $db->fetch("
    SELECT o.*, u.first_name, u.last_name, u.email, u.phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
", [$order_id]);

if (!$order) {
    redirect('admin/orders');
}

// Sipariş öğeleri
$order_items = $db->fetchAll("
    SELECT oi.*, p.name as product_name, p.slug
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
", [$order_id]);

// Durum güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'] ?? '';
    $new_payment_status = $_POST['payment_status'] ?? '';
    
    // Eski durumu al
    $old_status = $order['status'];
    $old_payment_status = $order['payment_status'];
    
    try {
        $db->beginTransaction();
        
        if ($new_status && $new_status !== $old_status) {
            $db->query("UPDATE orders SET status = ? WHERE id = ?", [$new_status, $order_id]);
            
            // Sipariş iptal edildiğinde veya iade edildiğinde stokları geri ekle
            if (($new_status === 'cancelled' || $new_status === 'refunded') && 
                ($old_status !== 'cancelled' && $old_status !== 'refunded')) {
                
                // Sipariş öğelerini al
                $order_items = $db->fetchAll("
                    SELECT product_id, quantity, attribute_info 
                    FROM order_items 
                    WHERE order_id = ?
                ", [$order_id]);
                
                // Her öğe için stokları geri ekle
                foreach ($order_items as $item) {
                    $attributeInfo = json_decode($item['attribute_info'], true);
                    
                    // Beden stokunu geri ekle
                    if (!empty($attributeInfo['size'])) {
                        $size = trim($attributeInfo['size']);
                        $db->query(
                            "UPDATE product_attributes 
                             SET stock_quantity = stock_quantity + ? 
                             WHERE product_id = ? 
                             AND attribute_name IN ('beden', 'size') 
                             AND attribute_value = ?",
                            [$item['quantity'], $item['product_id'], $size]
                        );
                    }
                }
            }
        }
        
        if ($new_payment_status && $new_payment_status !== $old_payment_status) {
            $db->query("UPDATE orders SET payment_status = ? WHERE id = ?", [$new_payment_status, $order_id]);
        }
        
        $db->commit();
        setFlashMessage('success', 'Sipariş durumu güncellendi.');
        redirect('admin/orders/view?id=' . $order_id);
    } catch (Exception $e) {
        $db->rollback();
        setFlashMessage('error', 'Sipariş durumu güncellenirken bir hata oluştu: ' . $e->getMessage());
        redirect('admin/orders/view?id=' . $order_id);
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Sipariş Detayı</h1>
            <p class="page-description">Sipariş #<?php echo e($order['order_number']); ?></p>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/orders'); ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Geri Dön
            </a>
        </div>
    </div>

    <!-- Sipariş Özet Kartı -->
    <div class="order-summary-card">
        <div class="order-summary-header">
            <div class="order-number-badge">
                <i class="fas fa-receipt"></i>
                <span>#<?php echo e($order['order_number']); ?></span>
            </div>
            <div class="order-status-badges">
                <span class="status-badge status-badge-<?php 
                    echo $order['status'] === 'pending' ? 'warning' : 
                        ($order['status'] === 'delivered' ? 'success' : 
                        ($order['status'] === 'cancelled' ? 'danger' : 'info')); 
                ?>">
                    <i class="fas fa-<?php 
                        echo $order['status'] === 'pending' ? 'clock' : 
                            ($order['status'] === 'delivered' ? 'check-circle' : 
                            ($order['status'] === 'cancelled' ? 'times-circle' : 'truck')); 
                    ?>"></i>
                    <?php
                    $statuses = [
                        'pending' => 'Bekliyor',
                        'processing' => 'İşleniyor',
                        'shipped' => 'Kargoda',
                        'delivered' => 'Teslim Edildi',
                        'cancelled' => 'İptal',
                        'refunded' => 'İade'
                    ];
                    echo e($statuses[$order['status']] ?? $order['status']);
                    ?>
                </span>
                <span class="status-badge status-badge-<?php 
                    echo $order['payment_status'] === 'paid' ? 'success' : 
                        ($order['payment_status'] === 'failed' ? 'danger' : 'warning'); 
                ?>">
                    <i class="fas fa-<?php 
                        echo $order['payment_status'] === 'paid' ? 'check' : 
                            ($order['payment_status'] === 'failed' ? 'times' : 'clock'); 
                    ?>"></i>
                    <?php
                    $payment_statuses = [
                        'pending' => 'Ödeme Bekliyor',
                        'paid' => 'Ödendi',
                        'failed' => 'Başarısız',
                        'refunded' => 'İade Edildi'
                    ];
                    echo e($payment_statuses[$order['payment_status']] ?? $order['payment_status']);
                    ?>
                </span>
            </div>
        </div>
        <div class="order-summary-body">
            <div class="summary-item">
                <div class="summary-label">Sipariş Tarihi</div>
                <div class="summary-value">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?>
                </div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Toplam Tutar</div>
                <div class="summary-value summary-total">
                    <i class="fas fa-lira-sign"></i>
                    <?php echo money($order['total_amount']); ?>
                </div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Ürün Sayısı</div>
                <div class="summary-value">
                    <i class="fas fa-box"></i>
                    <?php echo count($order_items); ?> ürün
                </div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Ödeme Yöntemi</div>
                <div class="summary-value">
                    <i class="fas fa-credit-card"></i>
                    <?php echo e($order['payment_method'] ?: 'Belirtilmemiş'); ?>
                </div>
            </div>
        </div>
    </div>

    <div class="order-detail-grid">
        <!-- Sol Kolon -->
        <div class="order-detail-column">
            <!-- Sipariş Öğeleri -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-shopping-bag"></i> Sipariş Öğeleri</h2>
                </div>
                <div class="card-body">
                    <div class="order-items-list">
                        <?php foreach ($order_items as $item): ?>
                        <div class="order-item-card">
                            <div class="order-item-info">
                                <div class="order-item-name">
                                    <strong><?php echo e($item['product_name']); ?></strong>
                                    <?php if ($item['product_id']): ?>
                                    <a href="<?php echo url('product?slug=' . $item['slug']); ?>" target="_blank" class="order-item-link">
                                        <i class="fas fa-external-link-alt"></i> Ürünü Gör
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['attribute_info']): ?>
                                <div class="order-item-attributes">
                                    <?php 
                                    $attributes = json_decode($item['attribute_info'], true);
                                    if ($attributes):
                                        foreach ($attributes as $key => $value):
                                    ?>
                                    <span class="attribute-badge"><?php echo e($key); ?>: <?php echo e($value); ?></span>
                                    <?php 
                                        endforeach;
                                    endif;
                                    ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="order-item-details">
                                <div class="order-item-quantity">
                                    <span class="quantity-badge"><?php echo $item['quantity']; ?>x</span>
                                </div>
                                <div class="order-item-prices">
                                    <div class="order-item-unit-price"><?php echo money($item['unit_price']); ?></div>
                                    <div class="order-item-total-price"><?php echo money($item['total_price']); ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Fiyat Özeti -->
                    <div class="order-summary-box">
                        <div class="summary-row">
                            <span>Ara Toplam</span>
                            <strong><?php echo money($order['subtotal']); ?></strong>
                        </div>
                        <?php if ($order['shipping_cost'] > 0): ?>
                        <div class="summary-row">
                            <span><i class="fas fa-truck"></i> Kargo</span>
                            <strong><?php echo money($order['shipping_cost']); ?></strong>
                        </div>
                        <?php endif; ?>
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="summary-row summary-discount">
                            <span><i class="fas fa-tag"></i> İndirim</span>
                            <strong class="text-success">-<?php echo money($order['discount_amount']); ?></strong>
                        </div>
                        <?php endif; ?>
                        <div class="summary-row summary-total">
                            <span>Toplam</span>
                            <strong><?php echo money($order['total_amount']); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sağ Kolon -->
        <div class="order-detail-column">
            <!-- Sipariş Durumu Yönetimi -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-cog"></i> Durum Yönetimi</h2>
                </div>
                <div class="card-body">
                    <form method="POST" class="status-form">
                        <div class="form-group">
                            <label><i class="fas fa-box"></i> Sipariş Durumu</label>
                            <select name="status" class="form-control status-select">
                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>⏳ Bekliyor</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>⚙️ İşleniyor</option>
                                <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>🚚 Kargoda</option>
                                <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>✅ Teslim Edildi</option>
                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>❌ İptal</option>
                                <option value="refunded" <?php echo $order['status'] === 'refunded' ? 'selected' : ''; ?>>↩️ İade Edildi</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-credit-card"></i> Ödeme Durumu</label>
                            <select name="payment_status" class="form-control payment-select">
                                <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>⏳ Ödeme Bekliyor</option>
                                <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>✅ Ödendi</option>
                                <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>❌ Başarısız</option>
                                <option value="refunded" <?php echo $order['payment_status'] === 'refunded' ? 'selected' : ''; ?>>↩️ İade Edildi</option>
                            </select>
                        </div>

                        <button type="submit" name="update_status" class="btn btn-primary btn-block">
                            <i class="fas fa-save"></i> Durumu Güncelle
                        </button>
                    </form>
                </div>
            </div>

            <!-- Müşteri Bilgileri -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-user"></i> Müşteri Bilgileri</h2>
                </div>
                <div class="card-body">
                    <?php if ($order['user_id']): ?>
                    <div class="customer-info-card">
                        <div class="customer-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="customer-details">
                            <h3><?php echo e($order['first_name'] . ' ' . $order['last_name']); ?></h3>
                            <div class="customer-meta">
                                <div class="meta-item">
                                    <i class="fas fa-envelope"></i>
                                    <a href="mailto:<?php echo e($order['email']); ?>"><?php echo e($order['email']); ?></a>
                                </div>
                                <?php if ($order['phone']): ?>
                                <div class="meta-item">
                                    <i class="fas fa-phone"></i>
                                    <a href="tel:<?php echo e($order['phone']); ?>"><?php echo e($order['phone']); ?></a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="customer-info-card">
                        <div class="customer-avatar guest">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="customer-details">
                            <h3>Misafir Kullanıcı</h3>
                            <div class="customer-meta">
                                <div class="meta-item">
                                    <i class="fas fa-envelope"></i>
                                    <a href="mailto:<?php echo e($order['guest_email']); ?>"><?php echo e($order['guest_email']); ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Teslimat Adresi -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-map-marker-alt"></i> Teslimat Adresi</h2>
                </div>
                <div class="card-body">
                    <?php
                    // Adres bilgisini parse et (JSON veya string olabilir)
                    $addressData = null;
                    $addressText = $order['shipping_address'] ?? '';
                    
                    // JSON formatında mı kontrol et
                    if (!empty($addressText) && strpos($addressText, '{') === 0) {
                        $addressData = json_decode($addressText, true);
                    }
                    
                    if ($addressData && is_array($addressData)):
                    ?>
                    <div class="address-box">
                        <div class="address-header">
                            <i class="fas fa-map-marker-alt address-icon"></i>
                            <div class="address-title">
                                <strong><?php echo e($addressData['title'] ?? 'Adres'); ?></strong>
                            </div>
                        </div>
                        <div class="address-details">
                            <div class="address-item">
                                <i class="fas fa-user"></i>
                                <div class="address-item-content">
                                    <span class="address-label">Ad Soyad</span>
                                    <span class="address-value"><?php echo e(($addressData['first_name'] ?? '') . ' ' . ($addressData['last_name'] ?? '')); ?></span>
                                </div>
                            </div>
                            
                            <?php if (!empty($addressData['phone'])): ?>
                            <div class="address-item">
                                <i class="fas fa-phone"></i>
                                <div class="address-item-content">
                                    <span class="address-label">Telefon</span>
                                    <a href="tel:<?php echo e($addressData['phone']); ?>" class="address-value"><?php echo e($addressData['phone']); ?></a>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($addressData['email'])): ?>
                            <div class="address-item">
                                <i class="fas fa-envelope"></i>
                                <div class="address-item-content">
                                    <span class="address-label">E-posta</span>
                                    <a href="mailto:<?php echo e($addressData['email']); ?>" class="address-value"><?php echo e($addressData['email']); ?></a>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="address-item address-full">
                                <i class="fas fa-home"></i>
                                <div class="address-item-content">
                                    <span class="address-label">Adres</span>
                                    <div class="address-value">
                                        <?php if (!empty($addressData['address_line1'])): ?>
                                            <div><?php echo e($addressData['address_line1']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($addressData['address_line2'])): ?>
                                            <div><?php echo e($addressData['address_line2']); ?></div>
                                        <?php endif; ?>
                                        <div class="address-location">
                                            <?php if (!empty($addressData['district'])): ?>
                                                <strong><?php echo e($addressData['district']); ?></strong>
                                            <?php endif; ?>
                                            <?php if (!empty($addressData['city'])): ?>
                                                <?php if (!empty($addressData['district'])): ?> / <?php endif; ?>
                                                <strong><?php echo e($addressData['city']); ?></strong>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($addressData['postal_code'])): ?>
                                            <div class="address-postal">
                                                <i class="fas fa-mail-bulk"></i> <?php echo e($addressData['postal_code']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($addressData['country'])): ?>
                                            <div class="address-country">
                                                <i class="fas fa-flag"></i> <?php echo e($addressData['country']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="address-box">
                        <i class="fas fa-home address-icon"></i>
                        <div class="address-text">
                            <?php echo nl2br(e($order['shipping_address'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sipariş Notları -->
            <?php if ($order['notes']): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-sticky-note"></i> Sipariş Notları</h2>
                </div>
                <div class="card-body">
                    <div class="notes-box">
                        <p><?php echo nl2br(e($order['notes'])); ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

