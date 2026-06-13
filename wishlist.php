<?php
require __DIR__ . '/includes/init.php';

// Giriş kontrolü
if (!isLoggedIn()) {
    setFlashMessage('error', 'Favorilerinizi görmek için giriş yapmalısınız.');
    redirect('login?redirect=wishlist');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// Wishlist tablosunun var olup olmadığını kontrol et ve yoksa oluştur
try {
    $tableExists = $db->fetch("
        SELECT COUNT(*) as count 
        FROM information_schema.tables 
        WHERE table_schema = DATABASE() 
        AND table_name = 'wishlist'
    ");
    
    if ($tableExists['count'] == 0) {
        // Tablo yoksa oluştur
        $db->query("
            CREATE TABLE IF NOT EXISTS wishlist (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                product_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_product (user_id, product_id),
                INDEX idx_user (user_id),
                INDEX idx_product (product_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
} catch (Exception $e) {
    // Tablo kontrolü başarısız olursa devam et, belki tablo zaten var
    error_log("Wishlist tablo kontrolü hatası: " . $e->getMessage());
}

// Favori ürünleri çek
$wishlistItems = [];
try {
    $wishlistItems = $db->fetchAll(
        "SELECT 
            w.id as wishlist_id,
            w.created_at as added_at,
            p.id,
            p.name,
            p.slug,
            p.price,
            p.compare_price,
            p.stock_quantity,
            p.status,
            (SELECT image_path FROM product_images 
             WHERE product_id = p.id 
             ORDER BY 
               CASE WHEN color IS NULL OR color = '' THEN 0 ELSE 1 END,
               is_primary DESC, 
               sort_order ASC, 
               id ASC 
             LIMIT 1) as primary_image
         FROM wishlist w
         INNER JOIN products p ON w.product_id = p.id
         WHERE w.user_id = ? AND p.status = 'active'
         ORDER BY w.created_at DESC",
        [$userId]
    );
} catch (Exception $e) {
    // Eğer tablo hala yoksa veya başka bir hata varsa boş array döndür
    $wishlistItems = [];
    error_log("Wishlist sorgu hatası: " . $e->getMessage());
}

$pageTitle = 'Favorilerim';
include __DIR__ . '/views/layouts/header.php';
?>

<div class="wishlist-section">
    <div class="container">
        <div class="wishlist-header">
            <h1><i class="far fa-heart"></i> Favorilerim</h1>
            <p><?php echo count($wishlistItems); ?> ürün favorilerinizde</p>
        </div>

        <?php if (empty($wishlistItems)): ?>
            <div class="wishlist-empty">
                <div class="wishlist-empty-icon">
                    <i class="far fa-heart"></i>
                </div>
                <h2>Favorileriniz Boş</h2>
                <p>Beğendiğiniz ürünleri favorilerinize ekleyerek kolayca bulabilirsiniz.</p>
                <a href="<?php echo url('products'); ?>" class="btn btn-primary">
                    <span>Alışverişe Başla</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        <?php else: ?>
            <div class="wishlist-grid">
                <?php foreach ($wishlistItems as $item): ?>
                <div class="wishlist-item" data-product-id="<?php echo $item['id']; ?>">
                    <div class="wishlist-item-image">
                        <a href="<?php echo url('product/' . $item['slug']); ?>">
                            <?php if ($item['compare_price'] && $item['compare_price'] > $item['price']): ?>
                                <?php 
                                $discount = round((($item['compare_price'] - $item['price']) / $item['compare_price']) * 100);
                                ?>
                                <span class="product-badge">%<?php echo $discount; ?> İndirim</span>
                            <?php endif; ?>
                            <img src="<?php echo imageUrl($item['primary_image'] ?? ''); ?>" alt="<?php echo e($item['name']); ?>">
                        </a>
                        <button class="wishlist-remove-btn" onclick="removeFromWishlist(<?php echo $item['id']; ?>, this)" aria-label="Favorilerden Çıkar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="wishlist-item-info">
                        <h3 class="wishlist-item-name">
                            <a href="<?php echo url('product/' . $item['slug']); ?>"><?php echo e($item['name']); ?></a>
                        </h3>
                        <div class="wishlist-item-price">
                            <span class="price-current"><?php echo money($item['price']); ?></span>
                            <?php if ($item['compare_price'] && $item['compare_price'] > $item['price']): ?>
                                <span class="price-old"><?php echo money($item['compare_price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="wishlist-item-actions">
                            <?php if ($item['stock_quantity'] > 0): ?>
                                <button class="btn-add-to-cart-small" onclick="event.stopPropagation(); addToCart(<?php echo $item['id']; ?>, 1);">
                                    <i class="fas fa-shopping-bag"></i>
                                    <span>Sepete Ekle</span>
                                </button>
                            <?php else: ?>
                                <span class="stock-out">Stokta Yok</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function removeFromWishlist(productId, buttonElement) {
    // Kullanıcı giriş durumunu kontrol et
    const isLoggedIn = window.isLoggedIn === true;
    
    if (!isLoggedIn) {
        showNotification('Favorilerden çıkarmak için giriş yapmanız gerekmektedir', 'warning');
        return;
    }
    
    // AJAX ile favoriden çıkarma işlemi
    fetch('<?php echo url('api/wishlist/toggle.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && !data.is_favorite) {
            // Ürün kartını kaldır
            const wishlistItem = buttonElement.closest('.wishlist-item');
            if (wishlistItem) {
                wishlistItem.style.animation = 'fadeOut 0.3s ease-out';
                setTimeout(() => {
                    wishlistItem.remove();
                    // Eğer favori kalmadıysa boş durum göster
                    const remainingItems = document.querySelectorAll('.wishlist-item');
                    if (remainingItems.length === 0) {
                        location.reload();
                    }
                }, 300);
            }
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message || 'Bir hata oluştu', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Bir hata oluştu', 'error');
    });
}

// Sayfa yüklendiğinde favori durumlarını kontrol et
document.addEventListener('DOMContentLoaded', function() {
    const wishlistItems = document.querySelectorAll('.wishlist-item');
    wishlistItems.forEach(item => {
        const productId = item.dataset.productId;
        if (productId && window.isLoggedIn) {
            checkWishlistStatus(productId);
        }
    });
});
</script>

<style>
@keyframes fadeOut {
    from {
        opacity: 1;
        transform: scale(1);
    }
    to {
        opacity: 0;
        transform: scale(0.9);
    }
}
</style>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

