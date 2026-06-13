<?php
require __DIR__ . '/includes/init.php';

$pageTitle = 'Sipariş Takibi';
include __DIR__ . '/views/layouts/header.php';

$order = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_number = sanitizeString($_POST['order_number'] ?? '');
    $email = sanitizeEmail($_POST['email'] ?? '');

    if (empty($order_number) || empty($email)) {
        $error = 'Lütfen tüm alanları doldurunuz.';
    } else {
        $db = Database::getInstance();
        $order = $db->fetch("
            SELECT o.*, u.first_name, u.last_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.order_number = ? AND (o.guest_email = ? OR u.email = ?)
        ", [$order_number, $email, $email]);

        if (!$order) {
            $error = 'Sipariş bulunamadı. Lütfen bilgilerinizi kontrol edin.';
        }
    }
}
?>

<div class="track-order-section">
    <div class="container">
        <div class="page-header">
            <h1>Sipariş Takibi</h1>
            <p>Siparişinizin durumunu öğrenmek için sipariş numaranızı ve e-posta adresinizi giriniz.</p>
        </div>

        <div class="track-order-container card">
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($order): ?>
                    <div class="order-status-result">
                        <h3>Sipariş Detayı: #<?php echo e($order['order_number']); ?></h3>
                        <div class="status-timeline">
                            <?php
                            $status_label = '';
                            $status_class = '';
                            switch($order['status']) {
                                case 'pending': $status_label = 'Bekliyor'; $status_class = 'warning'; break;
                                case 'processing': $status_label = 'Hazırlanıyor'; $status_class = 'info'; break;
                                case 'shipped': $status_label = 'Kargoya Verildi'; $status_class = 'primary'; break;
                                case 'delivered': $status_label = 'Teslim Edildi'; $status_class = 'success'; break;
                                case 'cancelled': $status_label = 'İptal Edildi'; $status_class = 'danger'; break;
                                default: $status_label = $order['status'];
                            }
                            ?>
                            <div class="status-badge badge-<?php echo $status_class; ?>">
                                <?php echo e($status_label); ?>
                            </div>
                        </div>
                        <div class="order-summary-grid">
                            <div class="summary-item">
                                <strong>Tarih:</strong>
                                <span><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                            <div class="summary-item">
                                <strong>Toplam Tutar:</strong>
                                <span><?php echo money($order['total_amount']); ?></span>
                            </div>
                            <div class="summary-item">
                                <strong>Ödeme Durumu:</strong>
                                <span><?php echo e($order['payment_status'] === 'paid' ? 'Ödendi' : 'Bekliyor'); ?></span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="<?php echo url('track-order'); ?>" class="btn btn-outline">Yeni Sorgulama</a>
                        </div>
                    </div>
                <?php else: ?>
                    <form action="" method="POST" class="track-form">
                        <div class="form-group">
                            <label for="order_number">Sipariş Numarası</label>
                            <input type="text" name="order_number" id="order_number" class="form-control" placeholder="Örn: ORD-123456" required>
                        </div>
                        <div class="form-group">
                            <label for="email">E-posta Adresi</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="siparis@example.com" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Sorgula</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>
