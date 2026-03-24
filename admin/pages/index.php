<?php
/**
 * Sayfa İçerikleri Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Sayfa İçerikleri';
$currentPage = 'pages';

$db = Database::getInstance();
$error = '';
$success = '';

$tab = $_GET['tab'] ?? 'about';

// Sayfa içerikleri
$page_contents = $db->fetchAll("SELECT * FROM page_contents ORDER BY page_key");

// İletişim mesajları
$messages = $db->fetchAll("
    SELECT cm.*, u.first_name, u.last_name
    FROM contact_messages cm
    LEFT JOIN users u ON cm.replied_by = u.id
    ORDER BY cm.created_at DESC
    LIMIT 50
");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_page') {
        $page_key = $_POST['page_key'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');
        $meta_keywords = trim($_POST['meta_keywords'] ?? '');

        if (empty($page_key)) {
            $error = 'Sayfa anahtarı gerekli.';
        } else {
            try {
                $existing = $db->fetch("SELECT id FROM page_contents WHERE page_key = ?", [$page_key]);
                
                if ($existing) {
                    $db->query("
                        UPDATE page_contents SET
                            title = ?, content = ?, meta_title = ?, meta_description = ?, meta_keywords = ?, updated_by = ?
                        WHERE page_key = ?
                    ", [$title, $content, $meta_title, $meta_description, $meta_keywords, $_SESSION['user_id'], $page_key]);
                } else {
                    $db->query("
                        INSERT INTO page_contents (page_key, title, content, meta_title, meta_description, meta_keywords, updated_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ", [$page_key, $title, $content, $meta_title, $meta_description, $meta_keywords, $_SESSION['user_id']]);
                }

                setFlashMessage('success', 'Sayfa içeriği başarıyla kaydedildi.');
                redirect('admin/pages?tab=' . $page_key);
            } catch (Exception $e) {
                $error = 'Sayfa içeriği kaydedilirken bir hata oluştu: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'update_message_status') {
        $message_id = $_POST['message_id'] ?? 0;
        $status = $_POST['status'] ?? '';
        
        if ($message_id && $status) {
            $db->query("UPDATE contact_messages SET status = ? WHERE id = ?", [$status, $message_id]);
            setFlashMessage('success', 'Mesaj durumu güncellendi.');
            redirect('admin/pages?tab=messages');
        }
    }
}

// Mevcut sayfa içeriği
$current_page = $db->fetch("SELECT * FROM page_contents WHERE page_key = ?", [$tab]);

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Sayfa İçerikleri</h1>
        </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
        <a href="<?php echo url('admin/pages?tab=about'); ?>" class="tab <?php echo $tab === 'about' ? 'active' : ''; ?>">
            Hakkında
        </a>
        <a href="<?php echo url('admin/pages?tab=contact'); ?>" class="tab <?php echo $tab === 'contact' ? 'active' : ''; ?>">
            İletişim
        </a>
        <a href="<?php echo url('admin/pages?tab=messages'); ?>" class="tab <?php echo $tab === 'messages' ? 'active' : ''; ?>">
            İletişim Mesajları
            <?php
            $new_count = $db->fetch("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'new'")['count'] ?? 0;
            if ($new_count > 0):
            ?>
            <span class="badge badge-danger"><?php echo $new_count; ?></span>
            <?php endif; ?>
        </a>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo e($error); ?>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'messages'): ?>
    <!-- İletişim Mesajları -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tarih</th>
                            <th>Ad Soyad</th>
                            <th>E-posta</th>
                            <th>Konu</th>
                            <th>Durum</th>
                            <th width="150">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($messages)): ?>
                        <tr>
                            <td colspan="6" class="text-center">Mesaj bulunamadı</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                        <tr>
                            <td><?php echo date('d.m.Y H:i', strtotime($msg['created_at'])); ?></td>
                            <td><?php echo e($msg['name']); ?></td>
                            <td><?php echo e($msg['email']); ?></td>
                            <td><?php echo e($msg['subject']); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $msg['status'] === 'new' ? 'warning' : 
                                        ($msg['status'] === 'read' ? 'info' : 
                                        ($msg['status'] === 'replied' ? 'success' : 'secondary')); 
                                ?>">
                                    <?php
                                    $statuses = [
                                        'new' => 'Yeni',
                                        'read' => 'Okundu',
                                        'replied' => 'Yanıtlandı',
                                        'archived' => 'Arşivlendi'
                                    ];
                                    echo e($statuses[$msg['status']] ?? $msg['status']);
                                    ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo url('admin/pages/message?id=' . $msg['id']); ?>" class="btn-icon" title="Görüntüle">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Durumu güncellemek istediğinize emin misiniz?');">
                                    <input type="hidden" name="action" value="update_message_status">
                                    <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                    <input type="hidden" name="status" value="<?php echo $msg['status'] === 'new' ? 'read' : 'archived'; ?>">
                                    <button type="submit" class="btn-icon" title="<?php echo $msg['status'] === 'new' ? 'Okundu İşaretle' : 'Arşivle'; ?>">
                                        <i class="fas fa-<?php echo $msg['status'] === 'new' ? 'check' : 'archive'; ?>"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Sayfa İçeriği Düzenleme -->
    <form method="POST" class="form-card">
        <input type="hidden" name="action" value="save_page">
        <input type="hidden" name="page_key" value="<?php echo e($tab); ?>">
        
        <div class="form-section">
            <h2 class="section-title">Sayfa İçeriği</h2>
            
            <div class="form-group">
                <label for="title">Sayfa Başlığı</label>
                <input type="text" id="title" name="title" value="<?php echo e($current_page['title'] ?? ''); ?>" class="form-control">
            </div>

            <div class="form-group">
                <label for="content">İçerik</label>
                <textarea id="content" name="content" rows="15" class="form-control"><?php echo e($current_page['content'] ?? ''); ?></textarea>
                <small class="form-help">HTML etiketleri kullanabilirsiniz</small>
            </div>
        </div>

        <div class="form-section">
            <h2 class="section-title">SEO Ayarları</h2>
            
            <div class="form-group">
                <label for="meta_title">Meta Başlık</label>
                <input type="text" id="meta_title" name="meta_title" value="<?php echo e($current_page['meta_title'] ?? ''); ?>" class="form-control">
            </div>

            <div class="form-group">
                <label for="meta_description">Meta Açıklama</label>
                <textarea id="meta_description" name="meta_description" rows="3" class="form-control"><?php echo e($current_page['meta_description'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label for="meta_keywords">Meta Anahtar Kelimeler</label>
                <input type="text" id="meta_keywords" name="meta_keywords" value="<?php echo e($current_page['meta_keywords'] ?? ''); ?>" class="form-control">
                <small class="form-help">Virgülle ayrılmış</small>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Kaydet
            </button>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

