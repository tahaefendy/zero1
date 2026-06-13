<?php
/**
 * Admin Panel Header
 */
$pageTitle = $pageTitle ?? 'Admin Panel';
$currentPage = $currentPage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> - Admin Panel</title>
    <link rel="stylesheet" href="<?php echo url('public/css/admin.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (in_array($currentPage, ['dashboard', 'statistics'])): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <?php endif; ?>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <a href="<?php echo url('admin'); ?>" class="logo">
                    <img src="<?php echo url('public/images/logo-beyaz.png'); ?>" alt="ZERO1 WEAR">
                    <span>Admin Panel</span>
                </a>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="<?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin'); ?>">
                            <i class="fas fa-home"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'products' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/products'); ?>">
                            <i class="fas fa-box"></i>
                            <span>Ürünler</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'categories' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/categories'); ?>">
                            <i class="fas fa-tags"></i>
                            <span>Kategoriler</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'stock' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/stock'); ?>">
                            <i class="fas fa-warehouse"></i>
                            <span>Stok Yönetimi</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'orders' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/orders'); ?>">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Siparişler</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'reviews' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/reviews'); ?>">
                            <i class="fas fa-star"></i>
                            <span>Yorumlar</span>
                            <?php
                            $db = Database::getInstance();
                            $pendingCount = $db->fetch("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0;
                            if ($pendingCount > 0):
                            ?>
                            <span class="badge badge-warning" style="margin-left: auto; font-size: 11px;"><?php echo $pendingCount; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'users' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/users'); ?>">
                            <i class="fas fa-users"></i>
                            <span>Kullanıcılar</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'sliders' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/sliders'); ?>">
                            <i class="fas fa-images"></i>
                            <span>Slider Yönetimi</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'statistics' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/statistics'); ?>">
                            <i class="fas fa-chart-bar"></i>
                            <span>İstatistikler</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'pages' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/pages'); ?>">
                            <i class="fas fa-file-alt"></i>
                            <span>Sayfa İçerikleri</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'settings' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/settings'); ?>">
                            <i class="fas fa-cog"></i>
                            <span>Site Ayarları</span>
                        </a>
                    </li>
                    <li class="<?php echo $currentPage === 'profile' ? 'active' : ''; ?>">
                        <a href="<?php echo url('admin/profile'); ?>">
                            <i class="fas fa-user"></i>
                            <span>Profil</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo url(''); ?>" target="_blank">
                            <i class="fas fa-external-link-alt"></i>
                            <span>Siteyi Görüntüle</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="admin-main">
            <!-- Top Bar -->
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title"><?php echo e($pageTitle); ?></h1>
                </div>
                <div class="topbar-right">
                    <div class="admin-user" id="adminUserMenu">
                        <div class="admin-user-trigger">
                            <div class="admin-avatar">
                                <i class="fas fa-user-circle"></i>
                            </div>
                            <div class="admin-info">
                                <span class="admin-name"><?php echo e($currentAdmin['first_name'] . ' ' . $currentAdmin['last_name']); ?></span>
                                <span class="admin-role">Yönetici</span>
                            </div>
                            <i class="fas fa-chevron-down admin-chevron"></i>
                        </div>
                        <div class="admin-dropdown" id="adminDropdown">
                            <div class="dropdown-header">
                                <div class="dropdown-avatar">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                                <div class="dropdown-info">
                                    <strong><?php echo e($currentAdmin['first_name'] . ' ' . $currentAdmin['last_name']); ?></strong>
                                    <span><?php echo e($currentAdmin['email']); ?></span>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a href="<?php echo url('admin/profile'); ?>" class="dropdown-item">
                                <i class="fas fa-user"></i>
                                <span>Profil</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <a href="<?php echo url(''); ?>" target="_blank" class="dropdown-item">
                                <i class="fas fa-external-link-alt"></i>
                                <span>Siteyi Görüntüle</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="<?php echo url('logout'); ?>" class="dropdown-item dropdown-item-danger">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Çıkış Yap</span>
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content Area -->
            <main class="admin-content">
                <?php
                $flash = getFlashMessage();
                if ($flash):
                ?>
                <div class="alert alert-<?php echo e($flash['type']); ?>">
                    <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
                    <?php echo e($flash['message']); ?>
                </div>
                <?php endif; ?>

