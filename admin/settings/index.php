<?php
/**
 * Site Ayarları
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Site Ayarları';
$currentPage = 'settings';

$db = Database::getInstance();
$error = '';
$success = '';

// Ayarları gruplara göre getir
$settings = $db->fetchAll("SELECT * FROM site_settings ORDER BY setting_group, setting_key");
$settings_by_group = [];
foreach ($settings as $setting) {
    $settings_by_group[$setting['setting_group']][] = $setting;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();
        
        // Boolean ayarları bul ve güncelle (POST'ta gönderilmeyenler 0 olacak)
        $boolean_settings = $db->fetchAll("SELECT setting_key FROM site_settings WHERE setting_type = 'boolean'");
        foreach ($boolean_settings as $bool_setting) {
            $key = $bool_setting['setting_key'];
            $value = isset($_POST['settings'][$key]) ? '1' : '0';
            $db->query("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
        }

        foreach ($_POST['settings'] as $key => $value) {
            $setting = $db->fetch("SELECT setting_type FROM site_settings WHERE setting_key = ?", [$key]);
            if ($setting && $setting['setting_type'] !== 'boolean') {
                $db->query("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
            }
        }
        
        $db->commit();
        setFlashMessage('success', 'Ayarlar başarıyla güncellendi.');
        redirect('admin/settings');
    } catch (Exception $e) {
        $db->rollback();
        $error = 'Ayarlar güncellenirken bir hata oluştu: ' . $e->getMessage();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Site Ayarları</h1>
            <p class="page-description">Site genel ayarlarını yönetin</p>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo e($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST" class="form-card">
        <?php
        $group_names = [
            'general' => 'Genel Ayarlar',
            'seo' => 'SEO Ayarları',
            'social' => 'Sosyal Medya',
            'payment' => 'Ödeme Ayarları',
            'shipping' => 'Kargo Ayarları'
        ];
        
        foreach ($settings_by_group as $group => $group_settings):
        ?>
        <div class="form-section">
            <h2 class="section-title"><?php echo e($group_names[$group] ?? ucfirst($group)); ?></h2>
            
            <?php foreach ($group_settings as $setting): ?>
            <div class="form-group">
                <label for="setting_<?php echo e($setting['setting_key']); ?>">
                    <?php echo e($setting['description'] ?: $setting['setting_key']); ?>
                </label>
                
                <?php if ($setting['setting_type'] === 'boolean'): ?>
                <label class="checkbox-label">
                    <input type="checkbox" 
                           name="settings[<?php echo e($setting['setting_key']); ?>]" 
                           value="1"
                           id="setting_<?php echo e($setting['setting_key']); ?>"
                           <?php echo $setting['setting_value'] == '1' ? 'checked' : ''; ?>>
                    <span><?php echo $setting['setting_value'] == '1' ? 'Açık' : 'Kapalı'; ?></span>
                </label>
                <?php elseif ($setting['setting_type'] === 'number'): ?>
                <input type="number" 
                       step="0.01"
                       id="setting_<?php echo e($setting['setting_key']); ?>"
                       name="settings[<?php echo e($setting['setting_key']); ?>]" 
                       value="<?php echo e($setting['setting_value']); ?>" 
                       class="form-control">
                <?php else: ?>
                <input type="text" 
                       id="setting_<?php echo e($setting['setting_key']); ?>"
                       name="settings[<?php echo e($setting['setting_key']); ?>]" 
                       value="<?php echo e($setting['setting_value']); ?>" 
                       class="form-control">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Ayarları Kaydet
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

