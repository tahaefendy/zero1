<?php
require __DIR__ . '/includes/init.php';

$db = Database::getInstance();

// Öne çıkan ürünleri getir
$featuredProducts = $db->fetchAll(
    "SELECT p.*, c.name as category_name, c.slug as category_slug,
            (SELECT image_path FROM product_images 
             WHERE product_id = p.id 
             ORDER BY 
               CASE WHEN color IS NULL OR color = '' THEN 0 ELSE 1 END,
               is_primary DESC, 
               sort_order ASC, 
               id ASC 
             LIMIT 1) as primary_image,
            (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND status = 'approved') as avg_rating,
            (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND status = 'approved') as review_count
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.status = 'active' AND p.featured = 1
     ORDER BY p.created_at DESC
     LIMIT 5"
);


$pageTitle = 'Ana Sayfa';
include __DIR__ . '/views/layouts/header.php';
?>

<!-- Hero Slider -->
<?php
// Aktif slider'ları getir
$sliders = $db->fetchAll("
    SELECT * FROM sliders 
    WHERE status = 'active' 
    ORDER BY sort_order ASC, id ASC
");
?>
<section class="hero-slider">
    <div class="slider-container">
        <div class="slider-wrapper">
            <?php if (!empty($sliders)): ?>
                <?php foreach ($sliders as $index => $slider): ?>
                <div class="slide <?php echo $index === 0 ? 'active' : ''; ?>">
                    <div class="slide-content">
                        <?php if ($slider['video_path']): ?>
                            <video class="slide-video" autoplay muted loop playsinline preload="auto">
                                <source src="<?php echo imageUrl($slider['video_path']); ?>" type="video/mp4">
                            </video>
                        <?php elseif ($slider['image_path']): ?>
                            <img src="<?php echo imageUrl($slider['image_path']); ?>" 
                                 alt="<?php echo e($slider['title'] ?? 'Slider'); ?>" 
                                 class="slide-image">
                        <?php endif; ?>
                        <div class="slide-overlay"></div>
                        <?php if ($slider['title'] || $slider['description'] || $slider['link_url']): ?>
                        <div class="slide-content-text">
                            <?php if ($slider['title']): ?>
                                <h2 class="slide-title"><?php echo e($slider['title']); ?></h2>
                            <?php endif; ?>
                            <?php if ($slider['description']): ?>
                                <p class="slide-description"><?php echo e($slider['description']); ?></p>
                            <?php endif; ?>
                            <?php if ($slider['link_url']): ?>
                                <a href="<?php echo e($slider['link_url']); ?>" class="slide-link-btn">
                                    <?php echo e($slider['link_text'] ?: 'Daha Fazla Bilgi'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Varsayılan slider (veritabanında yoksa) -->
                <div class="slide active">
                    <div class="slide-content">
                        <img src="<?php echo url('public/images/slider-1.png'); ?>" alt="Slider" class="slide-image" onerror="this.style.display='none';">
                        <div class="slide-overlay"></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<?php if (!empty($featuredProducts)): ?>
<section class="featured-products-section">
    <div class="container featured-container">
        <div class="section-title">
            <h2>Çok Satan Ürünler</h2>
            <p>En popüler ve beğenilen ürünlerimiz</p>
        </div>

        <div class="featured-products-grid-wrapper">
            <div class="featured-products-grid">
                <?php foreach ($featuredProducts as $product): ?>
                <div class="product-card featured-product-card" onclick="window.location.href='<?php echo url('product/' . $product['slug']); ?>'">
                    <div class="product-image">
                        <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                            <?php 
                            $discount = round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100);
                            ?>
                            <span class="product-badge">%<?php echo $discount; ?> İndirim</span>
                        <?php endif; ?>
                        <?php
                        // Renk seçeneklerini say
                        $colorCount = $db->fetch(
                            "SELECT COUNT(DISTINCT attribute_value) as count 
                             FROM product_attributes 
                             WHERE product_id = ? AND attribute_name = 'renk'",
                            [$product['id']]
                        )['count'] ?? 0;
                        if ($colorCount == 0) $colorCount = 9; // Varsayılan değer
                        ?>
                        <div class="product-color-indicator">
                            <div class="color-indicator-icon"></div>
                            <span class="color-count"><?php echo $colorCount; ?></span>
                        </div>
                        <button class="product-wishlist-btn" onclick="event.stopPropagation(); addToWishlist(<?php echo $product['id']; ?>);" aria-label="Favorilere Ekle">
                            <i class="far fa-heart"></i>
                        </button>
                        <img src="<?php echo imageUrl($product['primary_image'] ?? ''); ?>" 
                             alt="<?php echo e($product['name']); ?>" 
                             loading="lazy"
                             onload="this.classList.add('loaded')">
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo e($product['name']); ?></h3>
                        <?php
                        $avgRating = round($product['avg_rating'] ?? 0, 1);
                        $reviewCount = (int)($product['review_count'] ?? 0);
                        if ($reviewCount > 0):
                        ?>
                        <div class="product-rating">
                            <div class="rating-stars">
                                <?php 
                                $fullStars = floor($avgRating);
                                $hasHalfStar = ($avgRating - $fullStars) >= 0.5;
                                for ($i = 1; $i <= 5; $i++): 
                                    if ($i <= $fullStars):
                                ?>
                                    <i class="fas fa-star active"></i>
                                <?php elseif ($i == $fullStars + 1 && $hasHalfStar): ?>
                                    <i class="fas fa-star-half-alt active"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; endfor; ?>
                            </div>
                            <span class="review-count">(<?php echo $reviewCount; ?>)</span>
                        </div>
                        <?php endif; ?>
                        <div class="product-price">
                            <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                <span class="price-old"><?php echo money($product['compare_price']); ?></span>
                            <?php endif; ?>
                            <span class="price-current"><?php echo money($product['price']); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <!-- Duplicate for seamless infinite scroll -->
                <?php foreach ($featuredProducts as $product): ?>
                <div class="product-card featured-product-card" onclick="window.location.href='<?php echo url('product/' . $product['slug']); ?>'">
                    <div class="product-image">
                        <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                            <?php 
                            $discount = round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100);
                            ?>
                            <span class="product-badge">%<?php echo $discount; ?> İndirim</span>
                        <?php endif; ?>
                        <?php
                        // Renk seçeneklerini say
                        $colorCount = $db->fetch(
                            "SELECT COUNT(DISTINCT attribute_value) as count 
                             FROM product_attributes 
                             WHERE product_id = ? AND attribute_name = 'renk'",
                            [$product['id']]
                        )['count'] ?? 0;
                        if ($colorCount == 0) $colorCount = 9; // Varsayılan değer
                        ?>
                        <div class="product-color-indicator">
                            <div class="color-indicator-icon"></div>
                            <span class="color-count"><?php echo $colorCount; ?></span>
                        </div>
                        <button class="product-wishlist-btn" onclick="event.stopPropagation(); addToWishlist(<?php echo $product['id']; ?>);" aria-label="Favorilere Ekle">
                            <i class="far fa-heart"></i>
                        </button>
                        <img src="<?php echo imageUrl($product['primary_image'] ?? ''); ?>" 
                             alt="<?php echo e($product['name']); ?>" 
                             loading="lazy"
                             onload="this.classList.add('loaded')">
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo e($product['name']); ?></h3>
                        <?php
                        $avgRating = round($product['avg_rating'] ?? 0, 1);
                        $reviewCount = (int)($product['review_count'] ?? 0);
                        if ($reviewCount > 0):
                        ?>
                        <div class="product-rating">
                            <div class="rating-stars">
                                <?php 
                                $fullStars = floor($avgRating);
                                $hasHalfStar = ($avgRating - $fullStars) >= 0.5;
                                for ($i = 1; $i <= 5; $i++): 
                                    if ($i <= $fullStars):
                                ?>
                                    <i class="fas fa-star active"></i>
                                <?php elseif ($i == $fullStars + 1 && $hasHalfStar): ?>
                                    <i class="fas fa-star-half-alt active"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; endfor; ?>
                            </div>
                            <span class="review-count">(<?php echo $reviewCount; ?>)</span>
                        </div>
                        <?php endif; ?>
                        <div class="product-price">
                            <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                <span class="price-old"><?php echo money($product['compare_price']); ?></span>
                            <?php endif; ?>
                            <span class="price-current"><?php echo money($product['price']); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Categories Section -->
<?php
// Ana kategorileri getir (sadece aktif ve fotoğrafı olanlar)
$mainCategories = $db->fetchAll("
    SELECT c.*, 
           (SELECT COUNT(*) FROM products WHERE category_id = c.id AND status = 'active') as product_count
    FROM categories c
    WHERE c.parent_id IS NULL 
    AND c.status = 'active'
    AND c.image IS NOT NULL
    ORDER BY c.sort_order ASC, c.name ASC
    LIMIT 8
");
?>
<?php if (!empty($mainCategories)): ?>
<section class="categories-section">
    <div class="container">
        <div class="section-title">
            <h2>Kategoriler</h2>
            <p>Keşfetmek istediğiniz kategoriyi seçin</p>
        </div>

        <div class="categories-grid">
            <?php foreach ($mainCategories as $category): ?>
            <a href="<?php echo url('category/' . $category['slug']); ?>" class="category-card">
                <div class="category-image-wrapper">
                    <img src="<?php echo imageUrl($category['image']); ?>" 
                         alt="<?php echo e($category['name']); ?>" 
                         class="category-image"
                         loading="lazy">
                    <div class="category-overlay"></div>
                </div>
                <div class="category-content">
                    <h3 class="category-name"><?php echo e($category['name']); ?></h3>
                    <span class="category-btn">Keşfet</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>


<?php include __DIR__ . '/views/layouts/footer.php'; ?>

