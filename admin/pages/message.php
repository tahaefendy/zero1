<?php
/**
 * İletişim Mesajı Detay
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Mesaj Detayı';
$currentPage = 'pages';

$db = Database::getInstance();

$message_id = $_GET['id'] ?? 0;
if (!$message_id) {
    redirect('admin/pages?tab=messages');
}

$error = '';
$success = '';

// POST isteği - Mesaj yanıtlama
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'reply') {
        $replyMessage = trim($_POST['reply_message'] ?? '');
        
        if (empty($replyMessage)) {
            $error = 'Yanıt mesajı boş olamaz.';
        } else {
            try {
                $userId = $_SESSION['user_id'];
                $db->query(
                    "UPDATE contact_messages SET 
                     reply_message = ?, 
                     replied_by = ?, 
                     replied_at = NOW(), 
                     status = 'replied' 
                     WHERE id = ?",
                    [$replyMessage, $userId, $message_id]
                );
                
                $success = 'Mesaj başarıyla yanıtlandı.';
                
                // Mesajı yeniden çek
                $message = $db->fetch("
                    SELECT cm.*, u.first_name, u.last_name
                    FROM contact_messages cm
                    LEFT JOIN users u ON cm.replied_by = u.id
                    WHERE cm.id = ?
                ", [$message_id]);
                
            } catch (Exception $e) {
                $error = 'Yanıt kaydedilirken bir hata oluştu.';
            }
        }
    } elseif ($_POST['action'] === 'update_status') {
        $newStatus = $_POST['status'] ?? '';
        if (in_array($newStatus, ['new', 'read', 'replied', 'archived'])) {
            $db->query("UPDATE contact_messages SET status = ? WHERE id = ?", [$newStatus, $message_id]);
            $success = 'Durum güncellendi.';
            
            // Mesajı yeniden çek
            $message = $db->fetch("
                SELECT cm.*, u.first_name, u.last_name
                FROM contact_messages cm
                LEFT JOIN users u ON cm.replied_by = u.id
                WHERE cm.id = ?
            ", [$message_id]);
        }
    }
}

$message = $db->fetch("
    SELECT cm.*, u.first_name, u.last_name
    FROM contact_messages cm
    LEFT JOIN users u ON cm.replied_by = u.id
    WHERE cm.id = ?
", [$message_id]);

if (!$message) {
    redirect('admin/pages?tab=messages');
}

// Mesajı okundu işaretle
if ($message['status'] === 'new') {
    $db->query("UPDATE contact_messages SET status = 'read' WHERE id = ?", [$message_id]);
    $message['status'] = 'read';
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Mesaj Detayı</h1>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/pages?tab=messages'); ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Geri Dön
            </a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo e($success); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="message-detail">
                <div class="message-header">
                    <div class="message-info">
                        <h3><?php echo e($message['subject']); ?></h3>
                        <p class="message-meta">
                            <strong><?php echo e($message['name']); ?></strong> &lt;<?php echo e($message['email']); ?>&gt;
                            <?php if ($message['phone']): ?>
                            | <?php echo e($message['phone']); ?>
                            <?php endif; ?>
                            | <?php echo date('d.m.Y H:i', strtotime($message['created_at'])); ?>
                        </p>
                    </div>
                    <div class="message-status">
                        <form method="POST" action="" style="display: inline-block; margin-right: 10px;">
                            <input type="hidden" name="action" value="update_status">
                            <select name="status" onchange="this.form.submit()" class="form-control" style="display: inline-block; width: auto;">
                                <option value="new" <?php echo $message['status'] === 'new' ? 'selected' : ''; ?>>Yeni</option>
                                <option value="read" <?php echo $message['status'] === 'read' ? 'selected' : ''; ?>>Okundu</option>
                                <option value="replied" <?php echo $message['status'] === 'replied' ? 'selected' : ''; ?>>Yanıtlandı</option>
                                <option value="archived" <?php echo $message['status'] === 'archived' ? 'selected' : ''; ?>>Arşivlendi</option>
                            </select>
                        </form>
                    </div>
                </div>

                <div class="message-content">
                    <h4>Mesaj:</h4>
                    <p><?php echo nl2br(e($message['message'])); ?></p>
                </div>

                <?php if ($message['reply_message']): ?>
                <div class="message-reply">
                    <h4>Yanıt:</h4>
                    <p><?php echo nl2br(e($message['reply_message'])); ?></p>
                    <p class="reply-meta">
                        Yanıtlayan: <?php echo e($message['first_name'] . ' ' . $message['last_name']); ?>
                        | <?php echo date('d.m.Y H:i', strtotime($message['replied_at'])); ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Yanıt Formu -->
    <div class="card" style="margin-top: 20px;">
        <div class="card-header">
            <h3>Mesajı Yanıtla</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="reply">
                
                <div class="form-group">
                    <label for="reply_message">Yanıt Mesajı</label>
                    <textarea 
                        id="reply_message" 
                        name="reply_message" 
                        rows="6" 
                        class="form-control" 
                        required
                        placeholder="Yanıt mesajınızı buraya yazın..."
                    ><?php echo e($message['reply_message'] ?? ''); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        <?php echo $message['reply_message'] ? 'Yanıtı Güncelle' : 'Yanıtla'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

