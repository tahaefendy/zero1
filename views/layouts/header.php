<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' - ' : ''; ?>ZERO1</title>
    <link rel="stylesheet" href="<?php echo url('public/css/style.css'); ?>?v=1.0.4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        // Kullanıcı giriş durumunu ve base URL'i JavaScript'e aktar
        window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
        window.baseUrl = '<?php echo rtrim(url(), "/"); ?>';
    </script>
</head>
<body>
    <!-- Loading Screen -->
    <div id="page-loader" class="page-loader">
        <div class="loader-content">
            <div class="loader-logo">
                <img src="<?php echo url('public/images/logo-yazı-beyaz.png'); ?>" alt="ZERO1" class="loader-logo-image">
            </div>
            <div class="loader-spinner">
                <div class="spinner-circle"></div>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="main-header <?php echo isset($isAuthPage) && $isAuthPage ? 'auth-header' : ''; ?>">
        <?php if (!isset($isAuthPage) || !$isAuthPage): ?>
        <!-- Top Red Banner -->
        <div class="top-banner">
            <div class="container">
                <p>'SIFIRDAN BAŞLAYIN VE BİR ADIM ÖNE GEÇİN!'</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Main Navigation -->
        <nav class="main-nav">
            <div class="container">
                <div class="nav-content">
                    <?php
                    // Kategorileri veritabanından çek (her iki durumda da kullanılıyor)
                    $db = Database::getInstance();
                    $categories = $db->fetchAll(
                        "SELECT id, name, slug, parent_id FROM categories WHERE status = 'active' AND parent_id IS NULL ORDER BY sort_order ASC"
                    );
                    ?>
                    <?php if (isset($isAuthPage) && $isAuthPage): ?>
                        <!-- Auth Page Header: Hamburger Menu + Logo (Center) + Cart -->
                        <div class="hamburger-menu-wrapper">
                            <button class="hamburger-menu-btn" aria-label="Menü">
                                <i class="fas fa-bars"></i>
                            </button>
                            <div class="hamburger-menu-dropdown">
                                <div class="hamburger-menu-header">
                                    <h3><i class="fas fa-th-large"></i> Kategoriler</h3>
                                </div>
                                <ul class="hamburger-categories">
                                    <?php foreach ($categories as $cat): ?>
                                        <li>
                                            <a href="<?php echo url('category/' . $cat['slug']); ?>">
                                                <i class="fas fa-tag"></i>
                                                <span><?php echo e($cat['name']); ?></span>
                                            </a>
                                            <?php
                                            // Alt kategorileri çek
                                            $subCategories = $db->fetchAll(
                                                "SELECT id, name, slug FROM categories WHERE status = 'active' AND parent_id = ? ORDER BY sort_order ASC",
                                                [$cat['id']]
                                            );
                                            if (!empty($subCategories)):
                                            ?>
                                                <ul class="sub-categories">
                                                    <?php foreach ($subCategories as $subCat): ?>
                                                        <li><a href="<?php echo url('category/' . $subCat['slug']); ?>"><?php echo e($subCat['name']); ?></a></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>

                        <div class="logo logo-center">
                            <a href="<?php echo url(); ?>">
                                <img src="<?php echo url('public/images/logo-yazı-beyaz.png'); ?>" alt="ZERO1" class="logo-image">
                            </a>
                        </div>

                        <div class="nav-icons">
                            <a href="<?php echo url('cart'); ?>" class="icon-link">
                                <i class="fas fa-shopping-bag"></i>
                                <span class="icon-text cart-price">0,00 TL</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Normal Header -->
                        <div class="logo">
                            <a href="<?php echo url(); ?>">
                                <img src="<?php echo url('public/images/logo-yazı-beyaz.png'); ?>" alt="ZERO1" class="logo-image">
                            </a>
                        </div>

                        <div class="search-bar">
                            <form action="<?php echo url('products'); ?>" method="GET">
                                <input type="text" name="q" placeholder="Aramak istediğinizi ürünü yazınız" value="<?php echo isset($_GET['q']) ? e($_GET['q']) : ''; ?>" maxlength="100">
                                <button type="submit"><i class="fas fa-search"></i></button>
                            </form>
                        </div>

                        <div class="nav-icons">
                            <a href="<?php echo url('wishlist'); ?>" class="icon-link">
                                <i class="far fa-heart"></i>
                                <span class="icon-text">Favorilerim</span>
                            </a>
                            <?php if (isLoggedIn()): ?>
                                <div class="user-menu-wrapper">
                                    <a href="#" class="icon-link user-menu-trigger">
                                        <i class="far fa-user"></i>
                                        <span class="icon-text">
                                            <?php echo e(explode(' ', $_SESSION['user_name'] ?? 'Hesabım')[0]); ?>
                                            <i class="fas fa-chevron-down user-menu-arrow"></i>
                                        </span>
                                    </a>
                                    <div class="user-menu-dropdown">
                                        <div class="user-menu-header">
                                            <div class="user-menu-name"><?php echo e($_SESSION['user_name'] ?? 'Kullanıcı'); ?></div>
                                        </div>
                                        <div class="user-menu-divider"></div>
                                        <a href="<?php echo url('account'); ?>" class="user-menu-item">
                                            <i class="fas fa-user"></i>
                                            <span>Hesabım</span>
                                        </a>
                                        <a href="<?php echo url('orders'); ?>" class="user-menu-item">
                                            <i class="fas fa-shopping-bag"></i>
                                            <span>Siparişlerim</span>
                                        </a>
                                        <div class="user-menu-divider"></div>
                                        <a href="<?php echo url('logout'); ?>" class="user-menu-item user-menu-logout">
                                            <i class="fas fa-sign-out-alt"></i>
                                            <span>Çıkış Yap</span>
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <a href="<?php echo url('login'); ?>" class="icon-link">
                                    <i class="far fa-user"></i>
                                    <span class="icon-text">Giriş Yap</span>
                                </a>
                            <?php endif; ?>
                            <a href="<?php echo url('cart'); ?>" class="icon-link">
                                <i class="fas fa-shopping-bag"></i>
                                <span class="icon-text cart-price">0,00 TL</span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

        <?php if (!isset($isAuthPage) || !$isAuthPage): ?>
        <!-- Categories Menu -->
        <?php
        // Aktif sayfa/kategori kontrolü
        $requestUri = $_SERVER['REQUEST_URI'];
        $path = parse_url($requestUri, PHP_URL_PATH);
        
        // Eğer category.php'den aktif kategori slug'ı gelmemişse, URL'den al
        if (!isset($activeCategorySlug)) {
            $activeCategorySlug = '';
            // URL'den kategori slug'ını kontrol et (category/slug formatı)
            if (preg_match('@/category/([^/?#]+)@', $path, $matches)) {
                $activeCategorySlug = urldecode($matches[1]);
            }
        }
        
        // URL'den sayfa kontrolü
        $isProductsPage = (strpos($path, '/products') !== false || $path === '/' || basename($path) === 'index.php' || basename($path) === '');
        $isDiscountedPage = (strpos($path, '/discounted') !== false);
        ?>
        <div class="categories-nav">
            <div class="container">
                <ul class="categories-menu">
                    <li>
                        <a href="<?php echo url('products'); ?>" <?php echo $isProductsPage ? 'class="active"' : ''; ?>>Tüm Ürünler</a>
                    </li>
                    <li>
                        <a href="<?php echo url('discounted'); ?>" class="discounted-link<?php echo $isDiscountedPage ? ' active' : ''; ?>">İndirimli Ürünler</a>
                    </li>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <li>
                                <a href="<?php echo url('category/' . $cat['slug']); ?>" <?php echo ($activeCategorySlug && $activeCategorySlug === $cat['slug']) ? 'class="active"' : ''; ?>>
                                    <?php echo e($cat['name']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </header>

    <!-- Flash Messages -->
    <?php
    $flash = getFlashMessage();
    if ($flash):
    ?>
        <div class="flash-message flash-<?php echo e($flash['type']); ?>">
            <div class="container">
                <?php echo e($flash['message']); ?>
                <button class="close-flash">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <main class="main-content">

