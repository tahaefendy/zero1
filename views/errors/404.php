<?php
$pageTitle = '404 - Sayfa Bulunamadı';
include __DIR__ . '/../layouts/header.php';
?>

<div class="container">
    <div style="text-align: center; padding: 100px 20px;">
        <h1 style="font-size: 120px; font-weight: 800; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 20px;">404</h1>
        <h2 style="font-size: 32px; margin-bottom: 20px;">Sayfa Bulunamadı</h2>
        <p style="color: var(--text-light); font-size: 18px; margin-bottom: 40px;">
            Aradığınız sayfa mevcut değil veya taşınmış olabilir.
        </p>
        <a href="<?php echo url(); ?>" class="btn btn-primary" style="font-size: 16px; padding: 15px 30px;">
            <i class="fas fa-home"></i> Ana Sayfaya Dön
        </a>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>

