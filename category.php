<?php
require __DIR__ . '/includes/init.php';

$db = Database::getInstance();

// URL'den kategori slug'ını al
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    abort(404, 'Kategori bulunamadı');
}

// Slug'ı temizle (URL decode ve trim)
$slug = trim(urldecode($slug));

// Kategoriyi veritabanından çek (slug tam eşleşme)
$category = $db->fetch(
    "SELECT id, name, slug, description, parent_id, image, sort_order, status 
     FROM categories 
     WHERE slug = ? AND status = 'active'",
    [$slug]
);

if (!$category) {
    // Debug: Tüm kategorileri listele
    $allCategories = $db->fetchAll("SELECT id, name, slug FROM categories WHERE status = 'active'");
    abort(404, 'Kategori bulunamadı: ' . htmlspecialchars($slug));
}

// Filtreleme parametreleri
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$colors = isset($_GET['colors']) ? explode(',', $_GET['colors']) : [];
$colors = array_filter(array_map('trim', $colors));
$sizes = isset($_GET['sizes']) ? explode(',', $_GET['sizes']) : [];
$sizes = array_filter(array_map('trim', $sizes));
$onSale = isset($_GET['on_sale']) && $_GET['on_sale'] == '1';

// Sıralama parametreleri
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$sortOptions = [
    'newest' => 'p.created_at DESC',
    'oldest' => 'p.created_at ASC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name_asc' => 'p.name ASC',
    'name_desc' => 'p.name DESC',
    'popular' => 'p.views DESC'
];
$orderBy = isset($sortOptions[$sort]) ? $sortOptions[$sort] : $sortOptions['newest'];

// Sayfalama parametreleri
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 24;
$offset = ($page - 1) * $perPage;

// Filtreleme koşullarını oluştur
$whereConditions = ["p.category_id = ?", "p.status = 'active'"];
$params = [$category['id']];

// Fiyat filtresi
if ($minPrice !== null && $minPrice > 0) {
    $whereConditions[] = "p.price >= ?";
    $params[] = $minPrice;
}
if ($maxPrice !== null && $maxPrice > 0) {
    $whereConditions[] = "p.price <= ?";
    $params[] = $maxPrice;
}

// İndirimli ürün filtresi
if ($onSale) {
    $whereConditions[] = "p.compare_price IS NOT NULL AND p.compare_price > p.price";
}

// Renk filtresi
if (!empty($colors)) {
    $placeholders = implode(',', array_fill(0, count($colors), '?'));
    $whereConditions[] = "p.id IN (
        SELECT DISTINCT product_id 
        FROM product_attributes 
        WHERE attribute_name IN ('renk', 'color') 
        AND attribute_value IN ($placeholders)
    )";
    $params = array_merge($params, $colors);
}

// Beden filtresi
if (!empty($sizes)) {
    $placeholders = implode(',', array_fill(0, count($sizes), '?'));
    $whereConditions[] = "p.id IN (
        SELECT DISTINCT product_id 
        FROM product_attributes 
        WHERE attribute_name IN ('beden', 'size') 
        AND attribute_value IN ($placeholders)
    )";
    $params = array_merge($params, $sizes);
}

$whereClause = implode(' AND ', $whereConditions);

// Toplam ürün sayısını getir
$totalProducts = $db->fetch(
    "SELECT COUNT(DISTINCT p.id) as total 
     FROM products p
     WHERE $whereClause",
    $params
)['total'];

$totalPages = ceil($totalProducts / $perPage);

// Ürünleri getir
$products = $db->fetchAll(
    "SELECT DISTINCT p.*, c.name as category_name, c.slug as category_slug,
            (SELECT image_path FROM product_images 
             WHERE product_id = p.id 
             ORDER BY 
               CASE WHEN color IS NULL OR color = '' THEN 0 ELSE 1 END,
               is_primary DESC, 
               sort_order ASC, 
               id ASC 
             LIMIT 1) as primary_image
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE $whereClause
     ORDER BY $orderBy
     LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset])
);

// Filtre seçeneklerini getir (renkler ve bedenler)
$availableColors = $db->fetchAll(
    "SELECT DISTINCT attribute_value as color, COUNT(DISTINCT pa.product_id) as count
     FROM product_attributes pa
     INNER JOIN products p ON pa.product_id = p.id
     WHERE pa.attribute_name IN ('renk', 'color') 
     AND p.category_id = ? AND p.status = 'active'
     GROUP BY attribute_value
     ORDER BY attribute_value ASC",
    [$category['id']]
);

// Kategori tipini belirle (ayakkabı vs giyim)
$categoryName = strtolower($category['name']);
$isShoeCategory = (strpos($categoryName, 'ayakkabı') !== false || 
                   strpos($categoryName, 'ayakkabi') !== false || 
                   strpos($categoryName, 'shoe') !== false);

// Beden filtrelerini kategori tipine göre getir
$availableSizes = $db->fetchAll(
    "SELECT DISTINCT attribute_value as size, COUNT(DISTINCT pa.product_id) as count
     FROM product_attributes pa
     INNER JOIN products p ON pa.product_id = p.id
     WHERE pa.attribute_name IN ('beden', 'size') 
     AND p.category_id = ? AND p.status = 'active'
     GROUP BY attribute_value",
    [$category['id']]
);

// Bedenleri kategori tipine göre sırala
if ($isShoeCategory) {
    // Ayakkabı bedenleri: Sayısal sıralama (36, 37, 38, ...)
    usort($availableSizes, function($a, $b) {
        $sizeA = (int)$a['size'];
        $sizeB = (int)$b['size'];
        if ($sizeA == $sizeB) {
            return strcmp($a['size'], $b['size']);
        }
        return $sizeA - $sizeB;
    });
} else {
    // Giyim bedenleri: S, M, L, XL, XXL sıralaması
    $sizeOrder = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
    usort($availableSizes, function($a, $b) use ($sizeOrder) {
        $sizeA = strtoupper(trim($a['size']));
        $sizeB = strtoupper(trim($b['size']));
        
        $indexA = array_search($sizeA, $sizeOrder);
        $indexB = array_search($sizeB, $sizeOrder);
        
        if ($indexA !== false && $indexB !== false) {
            return $indexA - $indexB;
        }
        if ($indexA !== false) return -1;
        if ($indexB !== false) return 1;
        
        return strcmp($sizeA, $sizeB);
    });
}

// Fiyat aralığını hesapla
$priceRange = $db->fetch(
    "SELECT MIN(price) as min_price, MAX(price) as max_price
     FROM products
     WHERE category_id = ? AND status = 'active'",
    [$category['id']]
);
$minPriceValue = $priceRange['min_price'] ?? 0;
$maxPriceValue = $priceRange['max_price'] ?? 10000;

$pageTitle = $category['name'];
$activeCategorySlug = $category['slug']; // Aktif kategori slug'ını header'a gönder

// Debug: Kategori bilgisini kontrol et (geliştirme için)
// var_dump($category); // Bu satırı test için açabilirsiniz

include __DIR__ . '/views/layouts/header.php';
?>

<section class="category-page">
    <div class="container" style="margin-top: 40px; margin-bottom: 60px;">
        <div class="category-header">
            <div class="section-title">
                <h1><?php echo e($category['name']); ?></h1>
                <?php if (!empty($category['description'])): ?>
                    <p><?php echo e($category['description']); ?></p>
                <?php endif; ?>
            </div>
            <div class="category-toolbar">
                <div class="results-count">
                    <span><?php echo $totalProducts; ?> ürün bulundu</span>
                </div>
                <div class="toolbar-actions">
                    <button class="filter-toggle-btn" onclick="toggleFilters()" aria-label="Filtreleri Göster/Gizle">
                        <i class="fas fa-filter"></i> <span>Filtrele</span>
                    </button>
                    <div class="sort-dropdown">
                        <select id="sortSelect" onchange="applySort(this.value)">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>En Yeni</option>
                            <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>En Eski</option>
                            <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Fiyat: Düşükten Yükseğe</option>
                            <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Fiyat: Yüksekten Düşüğe</option>
                            <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>İsim: A-Z</option>
                            <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>İsim: Z-A</option>
                            <option value="popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>En Popüler</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ürün Listesi -->
        <div class="products-section">
                <?php if (!empty($products)): ?>
                <div class="products-grid">
        <?php foreach ($products as $product): ?>
        <div class="product-card" onclick="window.location.href='<?php echo url('product/' . $product['slug']); ?>'">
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
                <img src="<?php echo imageUrl($product['primary_image'] ?? ''); ?>" alt="<?php echo e($product['name']); ?>">
            </div>
            <div class="product-info">
                <h3 class="product-name"><?php echo e($product['name']); ?></h3>
                <div class="product-price">
                    <span class="price-current"><?php echo money($product['price']); ?></span>
                    <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                        <span class="price-old"><?php echo money($product['compare_price']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

                <!-- Sayfalama -->
                <?php 
                // Filtre parametrelerini URL'de tutmak için
                $queryParams = [];
                if ($minPrice) $queryParams['min_price'] = $minPrice;
                if ($maxPrice) $queryParams['max_price'] = $maxPrice;
                if (!empty($colors)) $queryParams['colors'] = implode(',', $colors);
                if (!empty($sizes)) $queryParams['sizes'] = implode(',', $sizes);
                if ($onSale) $queryParams['on_sale'] = '1';
                if ($sort != 'newest') $queryParams['sort'] = $sort;
                
                function buildCategoryUrl($slug, $page, $queryParams) {
                    $params = array_merge($queryParams, $page > 1 ? ['page' => $page] : []);
                    $queryString = !empty($params) ? '?' . http_build_query($params) : '';
                    return url('category/' . $slug . $queryString);
                }
                ?>
                
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo buildCategoryUrl($slug, $page - 1, $queryParams); ?>" class="btn btn-outline">Önceki</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a href="<?php echo buildCategoryUrl($slug, $i, $queryParams); ?>" class="btn <?php echo $i == $page ? 'btn-primary' : 'btn-outline'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <span class="btn btn-outline" style="cursor: default;">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="<?php echo buildCategoryUrl($slug, $page + 1, $queryParams); ?>" class="btn btn-outline">Sonraki</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>Bu kategoride henüz ürün bulunmamaktadır.</p>
                    <?php if ($minPrice || $maxPrice || !empty($colors) || !empty($sizes) || $onSale): ?>
                        <a href="<?php echo url('category/' . $slug); ?>" class="btn btn-primary" style="margin-top: 20px;">Filtreleri Temizle</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Filtre Sidebar (Sağdan Açılan) -->
<aside class="filter-sidebar" id="filterSidebar">
    <div class="filter-header">
        <h3>Filtreler</h3>
        <button class="filter-close-btn" onclick="toggleFilters()" aria-label="Filtreleri Kapat">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <form id="filterForm" method="GET" action="<?php echo url('category/' . $slug); ?>">
        <input type="hidden" name="slug" value="<?php echo e($slug); ?>">
        <?php if ($page > 1): ?>
            <input type="hidden" name="page" id="pageInput" value="<?php echo $page; ?>">
        <?php endif; ?>
        
        <!-- Fiyat Filtresi -->
        <div class="filter-group">
            <h4 class="filter-title">Fiyat Aralığı</h4>
            <div class="price-range">
                <div class="price-inputs">
                    <input type="number" name="min_price" id="minPrice" 
                           placeholder="Min" value="<?php echo $minPrice ? e($minPrice) : ''; ?>" 
                           min="0" step="0.01">
                    <span>-</span>
                    <input type="number" name="max_price" id="maxPrice" 
                           placeholder="Max" value="<?php echo $maxPrice ? e($maxPrice) : ''; ?>" 
                           min="0" step="0.01">
                </div>
                <div class="price-display">
                    <span><?php echo money($minPriceValue); ?></span>
                    <span><?php echo money($maxPriceValue); ?></span>
                </div>
            </div>
        </div>

        <!-- İndirimli Ürünler -->
        <div class="filter-group">
            <h4 class="filter-title">Özel Filtreler</h4>
            <label class="filter-checkbox">
                <input type="checkbox" name="on_sale" value="1" <?php echo $onSale ? 'checked' : ''; ?>>
                <span>İndirimli Ürünler</span>
            </label>
        </div>

        <!-- Renk Filtresi -->
        <?php if (!empty($availableColors)): ?>
        <div class="filter-group">
            <h4 class="filter-title">Renk</h4>
            <div class="filter-options">
                <?php foreach ($availableColors as $color): ?>
                <label class="filter-checkbox">
                    <input type="checkbox" name="colors[]" value="<?php echo e($color['color']); ?>" 
                           <?php echo in_array($color['color'], $colors) ? 'checked' : ''; ?>>
                    <span><?php echo e($color['color']); ?> <small>(<?php echo $color['count']; ?>)</small></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Beden Filtresi -->
        <?php if (!empty($availableSizes)): ?>
        <div class="filter-group">
            <h4 class="filter-title">Beden</h4>
            <div class="filter-options">
                <?php foreach ($availableSizes as $size): ?>
                <label class="filter-checkbox">
                    <input type="checkbox" name="sizes[]" value="<?php echo e($size['size']); ?>" 
                           <?php echo in_array($size['size'], $sizes) ? 'checked' : ''; ?>>
                    <span><?php echo e($size['size']); ?> <small>(<?php echo $size['count']; ?>)</small></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filtrele</button>
            <a href="<?php echo url('category/' . $slug); ?>" class="btn btn-outline">Temizle</a>
        </div>
    </form>
</aside>

<!-- Filtre Overlay -->
<div class="filter-overlay" id="filterOverlay"></div>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

