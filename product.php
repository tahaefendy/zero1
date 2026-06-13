<?php
require __DIR__ . '/includes/init.php';

$db = Database::getInstance();

// URL'den ürün slug'ını al
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    abort(404, 'Ürün bulunamadı');
}

// Slug'ı temizle
$slug = trim(urldecode($slug));

// Ürünü veritabanından çek
$product = $db->fetch(
    "SELECT p.*, c.name as category_name, c.slug as category_slug, c.parent_id as category_parent_id,
            (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND status = 'approved') as avg_rating,
            (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND status = 'approved') as review_count
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.slug = ? AND p.status = 'active'",
    [$slug]
);

// Ölçü tablosu ve özellikleri parse et
$sizeChart = [];
if (!empty($product['size_chart'])) {
    $sizeChart = json_decode($product['size_chart'], true) ?: [];
}

$specifications = [];
if (!empty($product['specifications'])) {
    $specifications = json_decode($product['specifications'], true) ?: [];
}

// Sepete eklenme sayısını çek
$cartCount = $db->fetch("SELECT COUNT(*) as count FROM cart WHERE product_id = ?", [$product['id']])['count'] ?? 0;
$product['cart_count'] = $cartCount;

if (!$product) {
    abort(404, 'Ürün bulunamadı');
}

// Görüntülenme sayısını artır
$db->query("UPDATE products SET views = views + 1 WHERE id = ?", [$product['id']]);
$product['views'] = ($product['views'] ?? 0) + 1;

// Ölçü tablosu ve özellikleri parse et
$sizeChart = [];
if (!empty($product['size_chart'])) {
    $sizeChart = json_decode($product['size_chart'], true) ?: [];
}

$specifications = [];
if (!empty($product['specifications'])) {
    $specifications = json_decode($product['specifications'], true) ?: [];
} else {
    // Eğer specifications yoksa, product_attributes'tan özellikler oluştur
    $allAttributes = $db->fetchAll(
        "SELECT attribute_name, attribute_value FROM product_attributes WHERE product_id = ?",
        [$product['id']]
    );
    foreach ($allAttributes as $attr) {
        if ($attr['attribute_name'] !== 'beden' && $attr['attribute_name'] !== 'size' && 
            $attr['attribute_name'] !== 'renk' && $attr['attribute_name'] !== 'color') {
            $specifications[$attr['attribute_name']] = $attr['attribute_value'];
        }
    }
}

// Ürün görsellerini renk bazlı çek (color kolonu varsa kullan, yoksa tüm görselleri default olarak al)
$productImages = $db->fetchAll(
    "SELECT image_path, alt_text, is_primary, sort_order, 
            COALESCE(color, 'default') as color 
     FROM product_images 
     WHERE product_id = ? 
     ORDER BY is_primary DESC, sort_order ASC",
    [$product['id']]
);

// Renk bazlı görselleri grupla
$imagesByColor = [];
$defaultColor = null;
foreach ($productImages as $img) {
    $color = $img['color'] ?? 'default';
    if (!isset($imagesByColor[$color])) {
        $imagesByColor[$color] = [];
    }
    $imagesByColor[$color][] = $img;
    if ($img['is_primary'] && $defaultColor === null) {
        $defaultColor = $color;
    }
}
if ($defaultColor === null && !empty($imagesByColor)) {
    $defaultColor = array_key_first($imagesByColor);
}
if ($defaultColor === null) {
    $defaultColor = 'default';
}

// Ürün özelliklerini çek (beden, renk vb.)
$productAttributes = $db->fetchAll(
    "SELECT attribute_name, attribute_value, stock_quantity, price_modifier 
     FROM product_attributes 
     WHERE product_id = ? 
     ORDER BY attribute_name, attribute_value",
    [$product['id']]
);

// Bedenleri ve renkleri ayır
$sizes = [];
$colors = [];
foreach ($productAttributes as $attr) {
    if ($attr['attribute_name'] === 'beden' || $attr['attribute_name'] === 'size') {
        $sizes[] = $attr;
    } elseif ($attr['attribute_name'] === 'renk' || $attr['attribute_name'] === 'color') {
        $colors[] = $attr;
    }
}

// İndirim hesapla
$discount = 0;
if ($product['compare_price'] && $product['compare_price'] > $product['price']) {
    $discount = round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100);
}

// Breadcrumb için kategori hiyerarşisini çek
$breadcrumbs = [];
if ($product['category_parent_id']) {
    $parentCategory = $db->fetch("SELECT id, name, slug, parent_id FROM categories WHERE id = ?", [$product['category_parent_id']]);
    if ($parentCategory) {
        $breadcrumbs[] = $parentCategory;
    }
}
if ($product['category_name']) {
    $breadcrumbs[] = ['name' => $product['category_name'], 'slug' => $product['category_slug']];
}

// Yorumları çek
$reviews = $db->fetchAll(
    "SELECT r.*, u.first_name, u.last_name 
     FROM reviews r
     LEFT JOIN users u ON r.user_id = u.id
     WHERE r.product_id = ? AND r.status = 'approved'
     ORDER BY r.created_at DESC
     LIMIT 50",
    [$product['id']]
);

// İsim gizleme için fonksiyon
function getReviewAuthorName($review) {
    if (!empty($review['is_anonymous']) && $review['is_anonymous'] == 1) {
        $firstName = mb_substr($review['first_name'] ?? '', 0, 1, 'UTF-8');
        $lastName = mb_substr($review['last_name'] ?? '', 0, 1, 'UTF-8');
        return strtoupper($firstName . ($lastName ? '.' . $lastName : ''));
    }
    return ($review['first_name'] ?? '') . ' ' . ($review['last_name'] ?? '');
}

// Ortalama yıldız puanını hesapla
$avgRating = $product['avg_rating'] ? round($product['avg_rating'], 1) : 0;
$reviewCount = $product['review_count'] ?? 0;

$pageTitle = $product['name'];
include __DIR__ . '/views/layouts/header.php';
?>

<section class="product-detail-section">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="product-breadcrumb">
            <a href="<?php echo url(); ?>">Anasayfa</a>
            <?php foreach ($breadcrumbs as $crumb): ?>
                <span class="breadcrumb-separator">></span>
                <a href="<?php echo url('category/' . $crumb['slug']); ?>"><?php echo e($crumb['name']); ?></a>
            <?php endforeach; ?>
            <span class="breadcrumb-separator">></span>
            <span class="breadcrumb-current"><?php echo e($product['name']); ?></span>
        </div>

        <!-- Geri Dön Linki -->
        <a href="javascript:history.back()" class="back-link">« Önceki Sayfaya Dön</a>

        <div class="product-detail-wrapper">
            <!-- Sol Taraf: Görseller -->
            <div class="product-images-container">
                <!-- Büyük Görsel -->
                <div class="product-main-image-wrapper">
                    <?php 
                    $defaultImages = $imagesByColor[$defaultColor] ?? ($productImages ? [$productImages[0]] : []);
                    if (!empty($defaultImages)): 
                    ?>
                        <img id="main-product-image" src="<?php echo imageUrl($defaultImages[0]['image_path']); ?>" alt="<?php echo e($product['name']); ?>">
                    <?php else: ?>
                        <img id="main-product-image" src="<?php echo url('public/images/no-image.svg'); ?>" alt="<?php echo e($product['name']); ?>">
                    <?php endif; ?>
                </div>
                
                <!-- Küçük Thumbnail'ler -->
                <div class="product-thumbnails-grid" id="product-thumbnails">
                    <?php 
                    if (!empty($defaultImages)): 
                        foreach ($defaultImages as $index => $img): 
                    ?>
                    <div class="product-thumbnail-item <?php echo $index === 0 ? 'active' : ''; ?>" data-image="<?php echo imageUrl($img['image_path']); ?>">
                        <img src="<?php echo imageUrl($img['image_path']); ?>" alt="<?php echo e($img['alt_text'] ?? $product['name']); ?>">
                    </div>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </div>
            </div>

            <!-- Sağ Taraf: Ürün Bilgileri -->
            <div class="product-details">
                <h1 class="product-title"><?php echo e($product['name']); ?></h1>

                <!-- Yıldız Puanı -->
                <div class="product-rating" id="product-rating-section">
                    <?php if ($reviewCount > 0): ?>
                        <div class="product-rating-stars" onclick="scrollToReviews()" style="cursor: pointer;">
                            <?php 
                            $fullStars = floor($avgRating);
                            $hasHalfStar = ($avgRating - $fullStars) >= 0.5;
                            for ($i = 1; $i <= 5; $i++): 
                                if ($i <= $fullStars):
                            ?>
                                <span class="star filled">★</span>
                            <?php 
                                elseif ($i == $fullStars + 1 && $hasHalfStar):
                            ?>
                                <span class="star half">★</span>
                            <?php else: ?>
                                <span class="star empty">★</span>
                            <?php endif; endfor; ?>
                        </div>
                        <span class="product-rating-value"><?php echo number_format($avgRating, 1); ?></span>
                        <span class="product-rating-count">(<?php echo $reviewCount; ?> yorum)</span>
                    <?php else: ?>
                        <div class="product-rating-stars">
                            <span class="star empty">★</span>
                            <span class="star empty">★</span>
                            <span class="star empty">★</span>
                            <span class="star empty">★</span>
                            <span class="star empty">★</span>
                        </div>
                        <span class="product-rating-count">Henüz yorum yok</span>
                    <?php endif; ?>
                </div>

                <!-- Stok Kodu ve Barkod -->
                <div class="product-codes">
                    <div class="code-item">
                        <span class="code-label">Stok Kodu :</span>
                        <span class="code-value"><?php echo e($product['sku'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="code-item">
                        <span class="code-label">Barkod :</span>
                        <span class="code-value"><?php echo e($product['sku'] ?? 'N/A'); ?></span>
                    </div>
                </div>

                <!-- Fiyat -->
                <div class="product-price-detail">
                    <?php if ($discount > 0): ?>
                        <span class="product-badge">%<?php echo $discount; ?> İndirim</span>
                    <?php endif; ?>
                    <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                        <div class="price-old-detail"><?php echo money($product['compare_price']); ?></div>
                    <?php endif; ?>
                    <div class="price-current-detail"><?php echo money($product['price']); ?></div>
                </div>

                <!-- Beden Seçimi -->
                <?php if (!empty($sizes)): ?>
                <div class="product-size-selector">
                    <label class="selector-label">BEDEN</label>
                    <div class="size-rectangular-buttons">
                        <?php foreach ($sizes as $index => $size): ?>
                        <button class="size-rectangular-btn <?php echo $index === 0 ? 'active' : ''; ?>" data-size="<?php echo e($size['attribute_value']); ?>" data-stock="<?php echo $size['stock_quantity']; ?>">
                            <?php echo e($size['attribute_value']); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Renk Seçimi -->
                <?php if (!empty($colors)): ?>
                <div class="product-color-selector">
                    <label class="selector-label">RENK</label>
                    <div class="color-swatches">
                        <?php foreach ($colors as $index => $color): ?>
                        <?php 
                        $colorValue = strtolower(trim($color['attribute_value']));
                        $colorHex = '#ccc';
                        if ($colorValue === 'siyah' || $colorValue === 'black') $colorHex = '#000000';
                        elseif ($colorValue === 'beyaz' || $colorValue === 'white') $colorHex = '#ffffff';
                        elseif ($colorValue === 'gri' || $colorValue === 'gray' || $colorValue === 'grey') $colorHex = '#808080';
                        elseif ($colorValue === 'kırmızı' || $colorValue === 'red') $colorHex = '#ff0000';
                        elseif ($colorValue === 'mavi' || $colorValue === 'blue') $colorHex = '#0000ff';
                        elseif ($colorValue === 'yeşil' || $colorValue === 'green') $colorHex = '#008000';
                        elseif ($colorValue === 'sarı' || $colorValue === 'yellow') $colorHex = '#ffff00';
                        elseif ($colorValue === 'pembe' || $colorValue === 'pink') $colorHex = '#ffc0cb';
                        elseif ($colorValue === 'turuncu' || $colorValue === 'orange') $colorHex = '#ffa500';
                        elseif ($colorValue === 'mor' || $colorValue === 'purple') $colorHex = '#800080';
                        ?>
                        <label class="color-swatch-label" data-color="<?php echo e($color['attribute_value']); ?>">
                            <input type="radio" name="product-color" value="<?php echo e($color['attribute_value']); ?>" <?php echo $index === 0 ? 'checked' : ''; ?>>
                            <span class="color-swatch" style="background-color: <?php echo $colorHex; ?>"></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Görüntülenme Sayısı -->
                <div class="product-views">
                    <span class="views-text">
                        <i class="fas fa-eye"></i> GÖZLER ÜZERİNDE!
                    </span>
                    <span class="views-count"><?php echo number_format($product['views'] ?? 0); ?> kez görüntülendi</span>
                </div>

                <!-- Miktar ve Sepete Ekle -->
                <div class="product-quantity-cart-wrapper">
                    <div class="product-quantity-inline">
                        <label class="quantity-label">MİKTAR</label>
                        <select id="product-quantity" class="quantity-dropdown">
                            <?php for ($i = 1; $i <= min(10, $product['stock_quantity']); $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="product-actions-inline">
                        <button class="btn-add-to-cart" onclick="addToCartDetail(<?php echo $product['id']; ?>)">
                            SEPETE EKLE
                        </button>
                        <button class="btn-wishlist" onclick="addToWishlist(<?php echo $product['id']; ?>)" aria-label="Favorilere Ekle">
                            <i class="far fa-star"></i>
                        </button>
                    </div>
                    <div class="product-whatsapp-ask mt-3">
                        <?php 
                        $whatsappMsg = "Merhaba, " . $product['name'] . " (" . url('product/' . $product['slug']) . ") ürünü hakkında bilgi almak istiyorum.";
                        $whatsappUrl = "https://wa.me/" . e(getSetting('whatsapp_number', '905059773508')) . "?text=" . urlencode($whatsappMsg);
                        ?>
                        <a href="<?php echo $whatsappUrl; ?>" target="_blank" class="btn btn-whatsapp-ask">
                            <i class="fab fa-whatsapp"></i>
                            <span>WhatsApp ile Soru Sor</span>
                        </a>
                    </div>
                </div>

            </div>
        </div>

        <!-- Ürün Detay Tabları -->
        <div class="product-tabs-section">
            <div class="product-tabs">
                <button class="product-tab active" data-tab="measurements" onclick="switchTab('measurements')">
                    Ürün Ölçüleri
                </button>
                <button class="product-tab" data-tab="specifications" onclick="switchTab('specifications')">
                    Özellikler
                </button>
                <button class="product-tab" data-tab="reviews" onclick="switchTab('reviews')">
                    Yorumlar
                </button>
            </div>

            <!-- Ürün Ölçüleri Tab -->
            <div class="product-tab-content active" id="tab-measurements">
                <?php if (!empty($sizeChart) || !empty($product['description'])): ?>
                    <div class="size-chart-section">
                        <?php if (!empty($product['description'])): ?>
                        <div class="product-description-text">
                            <h3><?php echo e($product['name']); ?></h3>
                            <p><?php echo nl2br(e($product['description'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($sizeChart['model_info'])): ?>
                        <div class="model-info">
                            <?php if (!empty($sizeChart['model_info']['height'])): ?>
                                <p><strong>Model Boy:</strong> <?php echo e($sizeChart['model_info']['height']); ?> cm</p>
                            <?php endif; ?>
                            <?php if (!empty($sizeChart['model_info']['weight'])): ?>
                                <p><strong>Model Kg:</strong> <?php echo e($sizeChart['model_info']['weight']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($sizeChart['model_info']['size'])): ?>
                                <p><strong>Model Beden:</strong> <?php echo e($sizeChart['model_info']['size']); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($sizeChart['table'])): ?>
                        <div class="size-chart-table-wrapper">
                            <table class="size-chart-table">
                                <thead>
                                    <tr>
                                        <th>Beden</th>
                                        <?php 
                                        $columns = [];
                                        if (!empty($sizeChart['table'][0])) {
                                            $firstRow = $sizeChart['table'][0];
                                            foreach ($firstRow as $key => $value) {
                                                if ($key !== 'size') {
                                                    $columns[] = $key;
                                                }
                                            }
                                        }
                                        foreach ($columns as $col): 
                                            $colLabels = [
                                                'length' => 'Boy - Length',
                                                'chest' => 'Göğüs - Chest',
                                                'arm' => 'Kol - Arm',
                                                'shoulder' => 'Omuz - Shoulder',
                                                'waist' => 'Bel - Waist'
                                            ];
                                        ?>
                                        <th><?php echo e($colLabels[$col] ?? ucfirst($col)); ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sizeChart['table'] as $row): ?>
                                    <tr>
                                        <td><strong><?php echo e($row['size'] ?? ''); ?></strong></td>
                                        <?php foreach ($columns as $col): ?>
                                        <td><?php echo e($row[$col] ?? '-'); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="tab-empty-state">
                        <p>Bu ürün için ölçü bilgisi bulunmamaktadır.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Özellikler Tab -->
            <div class="product-tab-content" id="tab-specifications">
                <div class="specifications-section">
                    <h3 class="specifications-title">GENEL ÖZELLİKLER</h3>
                    <?php if (!empty($specifications)): ?>
                        <div class="specifications-list">
                            <?php foreach ($specifications as $key => $value): ?>
                            <div class="specification-item">
                                <span class="specification-label"><?php echo e(ucwords(str_replace('_', ' ', $key))); ?>:</span>
                                <span class="specification-value"><?php echo e($value); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="tab-empty-state">
                            <p>Bu ürün için özellik bilgisi bulunmamaktadır.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Yorumlar Tab -->
            <div class="product-tab-content" id="tab-reviews">
                <div class="product-reviews-section" id="product-reviews">
                    <h2 class="reviews-section-title">ÜRÜN YORUMLARI</h2>
                    
                    <?php if (empty($reviews)): ?>
                        <div class="reviews-empty">
                            <p>Bu ürün için henüz yorum yapılmamış.</p>
                        </div>
                    <?php else: ?>
                        <div class="reviews-summary">
                            <div class="reviews-summary-rating">
                                <div class="reviews-avg-rating"><?php echo number_format($avgRating, 1); ?></div>
                                <div class="reviews-avg-stars">
                                    <?php 
                                    $fullStars = floor($avgRating);
                                    $hasHalfStar = ($avgRating - $fullStars) >= 0.5;
                                    for ($i = 1; $i <= 5; $i++): 
                                        if ($i <= $fullStars):
                                    ?>
                                        <span class="star filled">★</span>
                                    <?php 
                                        elseif ($i == $fullStars + 1 && $hasHalfStar):
                                    ?>
                                        <span class="star half">★</span>
                                    <?php else: ?>
                                        <span class="star empty">★</span>
                                    <?php endif; endfor; ?>
                                </div>
                                <div class="reviews-total-count"><?php echo $reviewCount; ?> yorum</div>
                            </div>
                        </div>
                        
                        <div class="reviews-list">
                            <?php foreach ($reviews as $review): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <div class="review-author">
                                        <strong><?php echo e(getReviewAuthorName($review)); ?></strong>
                                    </div>
                                    <div class="review-date">
                                        <?php echo date('d.m.Y', strtotime($review['created_at'])); ?>
                                    </div>
                                </div>
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star <?php echo $i <= $review['rating'] ? 'filled' : 'empty'; ?>">★</span>
                                    <?php endfor; ?>
                                </div>
                                <?php if (!empty($review['title'])): ?>
                                <div class="review-title">
                                    <strong><?php echo e($review['title']); ?></strong>
                                </div>
                                <?php endif; ?>
                                <div class="review-comment">
                                    <?php echo nl2br(e($review['comment'])); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function scrollToReviews() {
    // Yorumlar tab'ına geç ve scroll et
    switchTab('reviews');
    setTimeout(() => {
        const reviewsSection = document.getElementById('product-reviews');
        if (reviewsSection) {
            reviewsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }, 100);
}

function switchTab(tabName) {
    // Tüm tab'ları ve içerikleri gizle
    document.querySelectorAll('.product-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    document.querySelectorAll('.product-tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Seçilen tab'ı aktif yap
    const selectedTab = document.querySelector(`[data-tab="${tabName}"]`);
    const selectedContent = document.getElementById(`tab-${tabName}`);
    
    if (selectedTab) {
        selectedTab.classList.add('active');
    }
    if (selectedContent) {
        selectedContent.classList.add('active');
    }
}
let selectedSize = null;
let currentQuantity = 1;

// Renk bazlı görseller (PHP'den JavaScript'e aktar)
const imagesByColor = <?php echo json_encode($imagesByColor); ?>;
const defaultColor = <?php echo json_encode($defaultColor); ?>;

// Beden seçimi
document.querySelectorAll('.size-rectangular-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.size-rectangular-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        selectedSize = this.dataset.size;
    });
});

// Renk seçimi - görselleri değiştir
document.querySelectorAll('input[name="product-color"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const selectedColor = this.value;
        updateProductImages(selectedColor);
    });
});

function updateProductImages(color) {
    // Renk adını normalize et
    const normalizedColor = color.toLowerCase().trim();
    
    // Bu renge ait görselleri bul
    let colorImages = [];
    for (const [colorKey, images] of Object.entries(imagesByColor)) {
        const keyNormalized = colorKey.toLowerCase().trim();
        if (keyNormalized === normalizedColor) {
            colorImages = images;
            break;
        }
    }
    
    // Eğer tam eşleşme yoksa, default görselleri kullan
    if (colorImages.length === 0) {
        colorImages = imagesByColor[defaultColor] || Object.values(imagesByColor)[0] || [];
    }
    
    // Ana görseli güncelle
    const mainImage = document.getElementById('main-product-image');
    if (colorImages.length > 0 && mainImage) {
        const imagePath = colorImages[0].image_path;
        const baseUrl = '<?php echo url(''); ?>';
        mainImage.src = imagePath.startsWith('http') ? imagePath : baseUrl + imagePath.replace(/^\/+/, '');
    }
    
    // Thumbnail'leri güncelle
    const thumbnailsContainer = document.getElementById('product-thumbnails');
    if (thumbnailsContainer && colorImages.length > 0) {
        thumbnailsContainer.innerHTML = '';
        const baseUrl = '<?php echo url(''); ?>';
        colorImages.forEach((img, index) => {
            const imagePath = img.image_path;
            const fullImageUrl = imagePath.startsWith('http') ? imagePath : baseUrl + imagePath.replace(/^\/+/, '');
            
            const thumbnailDiv = document.createElement('div');
            thumbnailDiv.className = 'product-thumbnail-item' + (index === 0 ? ' active' : '');
            thumbnailDiv.setAttribute('data-image', fullImageUrl);
            thumbnailDiv.innerHTML = `<img src="${fullImageUrl}" alt="${img.alt_text || '<?php echo e($product['name']); ?>'}">`;
            thumbnailDiv.addEventListener('click', function() {
                const imageUrl = this.dataset.image;
                if (imageUrl && mainImage) {
                    mainImage.src = imageUrl;
                }
                document.querySelectorAll('.product-thumbnail-item').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            });
            thumbnailsContainer.appendChild(thumbnailDiv);
        });
    }
}

// Thumbnail değiştirme
document.addEventListener('click', function(e) {
    if (e.target.closest('.product-thumbnail-item')) {
        const item = e.target.closest('.product-thumbnail-item');
        const imageUrl = item.dataset.image;
        const mainImage = document.getElementById('main-product-image');
        
        if (imageUrl && mainImage) {
            mainImage.src = imageUrl;
        }
        
        // Aktif thumbnail'i güncelle
        document.querySelectorAll('.product-thumbnail-item').forEach(t => t.classList.remove('active'));
        item.classList.add('active');
    }
});

// addToWishlist fonksiyonu main.js'te tanımlı

function addToCartDetail(productId) {
    const quantity = parseInt(document.getElementById('product-quantity').value) || 1;
    addToCart(productId, quantity);
}

function buyNow(productId) {
    const quantity = parseInt(document.getElementById('product-quantity').value) || 1;
    addToCart(productId, quantity);
    setTimeout(() => {
        window.location.href = '<?php echo url('cart'); ?>';
    }, 500);
}

// Sayfa yüklendiğinde favori durumunu kontrol et
document.addEventListener('DOMContentLoaded', function() {
    checkWishlistStatus(<?php echo $product['id']; ?>);
});
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

