<?php
require __DIR__ . '/includes/init.php';

// Veritabanından sayfa içeriğini çek
$db = Database::getInstance();
$page_content = $db->fetch("SELECT * FROM page_contents WHERE page_key = 'about'");

// Varsayılan içerik
$default_content = '<h2>Misyonumuz</h2><p>ZERO1 WEAR olarak, müşterilerimize en kaliteli ürünleri en uygun fiyatlarla sunarak, modern ve güvenilir bir alışveriş deneyimi yaşatmayı hedefliyoruz.</p><h2>Vizyonumuz</h2><p>Türkiye\'nin önde gelen e-ticaret platformlarından biri olmak ve müşterilerimize sürekli gelişen bir hizmet sunmak.</p>';

$content = $page_content['content'] ?? $default_content;
$page_title = $page_content['title'] ?? 'Hakkımızda';

$pageTitle = $page_title;
include __DIR__ . '/views/layouts/header.php';
?>

<div class="about-section">
    <div class="container">
        <!-- Hero Section -->
        <div class="about-hero">
            <h1><?php echo e($page_title); ?></h1>
            <p class="about-subtitle">Sıfırdan başlayın ve bir adım öne geçin</p>
        </div>

        <!-- Content Section -->
        <div class="about-content">
            <div class="about-content-text">
                <?php echo $content; ?>
            </div>
        </div>

        <!-- Features Section -->
        <div class="about-features">
            <h2 class="section-title">Neden ZERO1 WEAR?</h2>
            <div class="features-grid">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h3>Hızlı Kargo</h3>
                    <p>Türkiye'nin her yerine hızlı ve güvenli kargo hizmeti</p>
                </div>

                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Güvenli Alışveriş</h3>
                    <p>256-bit SSL şifreleme ile güvenli ödeme sistemi</p>
                </div>

                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-undo"></i>
                    </div>
                    <h3>Kolay İade</h3>
                    <p>14 gün içinde ücretsiz iade ve değişim garantisi</p>
                </div>

                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>7/24 Destek</h3>
                    <p>Müşteri hizmetlerimiz her zaman yanınızda</p>
                </div>

                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <h3>Uygun Fiyat</h3>
                    <p>En kaliteli ürünleri en uygun fiyatlarla sunuyoruz</p>
                </div>

                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>Kalite Garantisi</h3>
                    <p>Tüm ürünlerimiz kalite kontrolünden geçmektedir</p>
                </div>
            </div>
        </div>

        <!-- Contact CTA -->
        <div class="about-cta">
            <h2>Bizimle İletişime Geçin</h2>
            <p>Sorularınız, önerileriniz veya destek ihtiyacınız için bizimle iletişime geçebilirsiniz.</p>
            <a href="<?php echo url('contact'); ?>" class="btn btn-primary">
                <span>İletişim</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

