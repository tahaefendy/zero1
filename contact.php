<?php
require __DIR__ . '/includes/init.php';

$success = '';
$error = '';
$formData = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => '',
    'message' => ''
];

// POST isteği geldiğinde form işleme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name'] = trim($_POST['name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $formData['subject'] = trim($_POST['subject'] ?? '');
    $formData['message'] = trim($_POST['message'] ?? '');
    
    $errors = [];
    
    // Validasyon
    if (empty($formData['name'])) {
        $errors[] = 'Ad Soyad alanı zorunludur.';
    } elseif (strlen($formData['name']) < 2) {
        $errors[] = 'Ad Soyad en az 2 karakter olmalıdır.';
    }
    
    if (empty($formData['email'])) {
        $errors[] = 'E-posta alanı zorunludur.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi giriniz.';
    }
    
    if (!empty($formData['phone']) && !preg_match('/^[0-9+\-\s()]+$/', $formData['phone'])) {
        $errors[] = 'Geçerli bir telefon numarası giriniz.';
    }
    
    if (empty($formData['subject'])) {
        $errors[] = 'Konu alanı zorunludur.';
    } elseif (strlen($formData['subject']) < 3) {
        $errors[] = 'Konu en az 3 karakter olmalıdır.';
    }
    
    if (empty($formData['message'])) {
        $errors[] = 'Mesaj alanı zorunludur.';
    } elseif (strlen($formData['message']) < 10) {
        $errors[] = 'Mesaj en az 10 karakter olmalıdır.';
    }
    
    // Hata yoksa mesajı veritabanına kaydet
    if (empty($errors)) {
        try {
            $db = Database::getInstance();
            $db->query("
                INSERT INTO contact_messages (name, email, phone, subject, message, status)
                VALUES (?, ?, ?, ?, ?, 'new')
            ", [
                $formData['name'],
                $formData['email'],
                $formData['phone'] ?: null,
                $formData['subject'],
                $formData['message']
            ]);
            
            $success = 'Mesajınız başarıyla gönderildi! En kısa sürede size dönüş yapacağız.';
            
            // Form verilerini temizle
            $formData = [
                'name' => '',
                'email' => '',
                'phone' => '',
                'subject' => '',
                'message' => ''
            ];
        } catch (Exception $e) {
            $error = 'Mesaj gönderilirken bir hata oluştu. Lütfen tekrar deneyin.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Site ayarlarından iletişim bilgilerini çek
$db = Database::getInstance();
$site_email = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'site_email'")['setting_value'] ?? 'info@zero1.com';
$whatsapp_number = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'whatsapp_number'")['setting_value'] ?? '905059773508';
$working_hours = $db->fetch("SELECT setting_value FROM site_settings WHERE setting_key = 'working_hours'")['setting_value'] ?? 'Pazartesi - Cuma: 09:00 - 18:00\nCumartesi: 10:00 - 16:00';

// Sayfa içeriği
$page_content = $db->fetch("SELECT * FROM page_contents WHERE page_key = 'contact'");
$page_title = $page_content['title'] ?? 'İletişim';

$pageTitle = $page_title;
include __DIR__ . '/views/layouts/header.php';
?>

<div class="contact-section">
    <div class="container">
        <!-- Hero Section -->
        <div class="contact-hero">
            <h1><?php echo e($page_title); ?></h1>
            <p class="contact-subtitle">Sorularınız, önerileriniz veya destek ihtiyacınız için bizimle iletişime geçin</p>
        </div>

        <div class="contact-wrapper">
            <!-- Contact Info -->
            <div class="contact-info">
                <div class="contact-info-card">
                    <div class="contact-info-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3>E-posta</h3>
                    <p><a href="mailto:<?php echo e($site_email); ?>"><?php echo e($site_email); ?></a></p>
                </div>

                <div class="contact-info-card">
                    <div class="contact-info-icon">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <h3>WhatsApp</h3>
                    <p><a href="https://wa.me/<?php echo e($whatsapp_number); ?>" target="_blank">WhatsApp ile Yaz</a></p>
                </div>

                <div class="contact-info-card">
                    <div class="contact-info-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Çalışma Saatleri</h3>
                    <p><?php echo nl2br(e($working_hours)); ?></p>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form-wrapper">
                <div class="contact-form-card">
                    <h2>Bize Yazın</h2>
                    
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

                    <form method="POST" action="<?php echo url('contact'); ?>" class="contact-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Ad Soyad <span class="required">*</span></label>
                                <input 
                                    type="text" 
                                    id="name" 
                                    name="name" 
                                    value="<?php echo e($formData['name']); ?>" 
                                    required
                                    placeholder="Adınız ve Soyadınız"
                                >
                            </div>

                            <div class="form-group">
                                <label for="email">E-posta <span class="required">*</span></label>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    value="<?php echo e($formData['email']); ?>" 
                                    required
                                    placeholder="ornek@email.com"
                                >
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Telefon</label>
                                <input 
                                    type="tel" 
                                    id="phone" 
                                    name="phone" 
                                    value="<?php echo e($formData['phone']); ?>" 
                                    placeholder="0555 123 45 67"
                                >
                            </div>

                            <div class="form-group">
                                <label for="subject">Konu <span class="required">*</span></label>
                                <input 
                                    type="text" 
                                    id="subject" 
                                    name="subject" 
                                    value="<?php echo e($formData['subject']); ?>" 
                                    required
                                    placeholder="Mesajınızın konusu"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="message">Mesaj <span class="required">*</span></label>
                            <textarea 
                                id="message" 
                                name="message" 
                                rows="6" 
                                required
                                placeholder="Mesajınızı buraya yazın..."
                            ><?php echo e($formData['message']); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <span>Gönder</span>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

