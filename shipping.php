<?php
require __DIR__ . '/includes/init.php';

$page_key = 'shipping';
$db = Database::getInstance();
$page_content = $db->fetch("SELECT * FROM page_contents WHERE page_key = ?", [$page_key]);

if (!$page_content) {
    abort(404);
}

$content = $page_content['content'];
$page_title = $page_content['title'];
$pageTitle = $page_title;

include __DIR__ . '/views/layouts/header.php';
?>

<div class="static-page-section">
    <div class="container">
        <div class="page-header">
            <h1><?php echo e($page_title); ?></h1>
            <div class="page-breadcrumb">
                <a href="<?php echo url(); ?>">Ana Sayfa</a>
                <i class="fas fa-chevron-right"></i>
                <span><?php echo e($page_title); ?></span>
            </div>
        </div>

        <div class="page-content card">
            <div class="card-body">
                <?php echo $content; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>
