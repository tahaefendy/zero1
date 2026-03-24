<?php
/**
 * Yeni Ürün Ekle
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Yeni Ürün Ekle';
$currentPage = 'products';

$db = Database::getInstance();
$error = '';
$success = '';

// Kategoriler
$categories = $db->fetchAll("SELECT id, name, parent_id FROM categories WHERE status = 'active' ORDER BY name");

// Kategori bazlı SKU prefix fonksiyonu
function getSkuPrefix($categoryName) {
    $categoryName = strtolower(trim($categoryName));
    
    // Kategori adına göre prefix belirle
    if (strpos($categoryName, 'tişört') !== false || strpos($categoryName, 'tisort') !== false || strpos($categoryName, 't-shirt') !== false) {
        return 'TSH';
    } elseif (strpos($categoryName, 'sweatshirt') !== false || strpos($categoryName, 'sweat') !== false || strpos($categoryName, 'kazak') !== false) {
        return 'SWE';
    } elseif (strpos($categoryName, 'pantolon') !== false || strpos($categoryName, 'pants') !== false || strpos($categoryName, 'trouser') !== false) {
        return 'PNT';
    } elseif (strpos($categoryName, 'ayakkabı') !== false || strpos($categoryName, 'ayakkabi') !== false || strpos($categoryName, 'shoe') !== false) {
        return 'AYK';
    } elseif (strpos($categoryName, 'gömlek') !== false || strpos($categoryName, 'gomlek') !== false || strpos($categoryName, 'shirt') !== false) {
        return 'GOM';
    } elseif (strpos($categoryName, 'ceket') !== false || strpos($categoryName, 'jacket') !== false) {
        return 'CEK';
    } elseif (strpos($categoryName, 'mont') !== false || strpos($categoryName, 'coat') !== false) {
        return 'MNT';
    } elseif (strpos($categoryName, 'şort') !== false || strpos($categoryName, 'short') !== false) {
        return 'SRT';
    } elseif (strpos($categoryName, 'elbise') !== false || strpos($categoryName, 'dress') !== false) {
        return 'ELB';
    } elseif (strpos($categoryName, 'etek') !== false || strpos($categoryName, 'skirt') !== false) {
        return 'ETK';
    } else {
        // Varsayılan: Kategori adının ilk 3 harfini büyük harfe çevir
        $words = explode(' ', $categoryName);
        $prefix = '';
        foreach ($words as $word) {
            if (strlen($word) > 0) {
                $prefix .= strtoupper(substr($word, 0, 1));
            }
            if (strlen($prefix) >= 3) break;
        }
        return strlen($prefix) >= 3 ? $prefix : strtoupper(substr($categoryName, 0, 3));
    }
}

// Bir sonraki SKU numarasını hesapla (sayfa yüklendiğinde gösterim için - varsayılan kategori)
$nextSku = 'TSH-001'; // Varsayılan

// Form verileri
$formData = [
    'name' => '',
    'slug' => '',
    'description' => '',
    'short_description' => '',
    'sku' => '',
    'category_id' => '',
    'price' => '',
    'compare_price' => '',
    'status' => 'active',
    'featured' => '0',
    'size_chart' => '',
    'specifications' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    checkCsrfToken();
    
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'description' => $_POST['description'] ?? '',
        'short_description' => trim($_POST['short_description'] ?? ''),
        'sku' => trim($_POST['sku'] ?? ''),
        'category_id' => $_POST['category_id'] ?? '',
        'price' => $_POST['price'] ?? '',
        'compare_price' => $_POST['compare_price'] ?? '',
        'status' => $_POST['status'] ?? 'active',
        'featured' => isset($_POST['featured']) ? '1' : '0',
        'size_chart' => trim($_POST['size_chart'] ?? ''),
        'specifications' => trim($_POST['specifications'] ?? '')
    ];

    // Validasyon
    if (empty($formData['name'])) {
        $error = 'Ürün adı zorunludur.';
    } elseif (empty($formData['category_id'])) {
        $error = 'Kategori seçimi zorunludur.';
    } elseif (empty($formData['price']) || !is_numeric($formData['price']) || $formData['price'] < 0) {
        $error = 'Geçerli bir fiyat giriniz.';
    } else {
        // Slug oluştur
        if (empty($formData['slug'])) {
            $formData['slug'] = slugify($formData['name']);
        } else {
            $formData['slug'] = slugify($formData['slug']);
        }

        // Slug benzersizlik kontrolü
        $existing = $db->fetch("SELECT id FROM products WHERE slug = ?", [$formData['slug']]);
        if ($existing) {
            $formData['slug'] .= '-' . time();
        }

        // SKU otomatik oluşturma veya benzersizlik kontrolü
        if (empty($formData['sku'])) {
            // Kategori bilgisini al
            $category = $db->fetch("SELECT name FROM categories WHERE id = ?", [$formData['category_id']]);
            if (!$category) {
                $error = 'Geçersiz kategori seçimi.';
            } else {
                // Kategori bazlı prefix oluştur
                $prefix = getSkuPrefix($category['name']);
                
                // Bu prefix ile başlayan en yüksek numarayı bul
                $maxSku = $db->fetch("
                    SELECT sku 
                    FROM products 
                    WHERE sku IS NOT NULL 
                    AND sku LIKE ?
                    ORDER BY CAST(SUBSTRING_INDEX(sku, '-', -1) AS UNSIGNED) DESC
                    LIMIT 1
                ", [$prefix . '-%']);
                
                if ($maxSku && $maxSku['sku']) {
                    // SKU'dan numarayı çıkar (örn: TSH-003 -> 3)
                    $parts = explode('-', $maxSku['sku']);
                    $lastPart = end($parts);
                    $nextNumber = is_numeric($lastPart) ? (int)$lastPart + 1 : 1;
                } else {
                    $nextNumber = 1;
                }
                
                // Yeni SKU oluştur (örn: TSH-001)
                $formData['sku'] = $prefix . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            }
        } else {
            // Manuel girilen SKU için benzersizlik kontrolü
            $existing = $db->fetch("SELECT id FROM products WHERE sku = ?", [$formData['sku']]);
            if ($existing) {
                $error = 'Bu SKU zaten kullanılıyor.';
            }
        }

        if (!$error) {
            try {
                $db->beginTransaction();

                // JSON validasyonu
                $size_chart_json = null;
                $specifications_json = null;
                
                if (!empty($formData['size_chart'])) {
                    $decoded = json_decode($formData['size_chart'], true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $size_chart_json = $formData['size_chart'];
                    } else {
                        $error = 'Size Chart geçerli bir JSON formatında olmalıdır.';
                    }
                }
                
                if (!empty($formData['specifications'])) {
                    $decoded = json_decode($formData['specifications'], true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $specifications_json = $formData['specifications'];
                    } else {
                        $error = 'Specifications geçerli bir JSON formatında olmalıdır.';
                    }
                }
                
                if (!$error) {
                    // Ürünü ekle (stok beden bazlı olduğu için products tablosunda 0 olarak kaydedilir)
                    $db->query("
                        INSERT INTO products (name, slug, description, short_description, sku, category_id, price, compare_price, stock_quantity, weight, status, featured, size_chart, specifications)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NULL, ?, ?, ?, ?)
                    ", [
                        $formData['name'],
                        $formData['slug'],
                        $formData['description'],
                        $formData['short_description'],
                        $formData['sku'] ?: null,
                        $formData['category_id'],
                        $formData['price'],
                        $formData['compare_price'] ?: null,
                        $formData['status'],
                        $formData['featured'],
                        $size_chart_json,
                        $specifications_json
                    ]);

                    $product_id = $db->lastInsertId();

                    // Görselleri yükle (renk bazlı)
                    if (!empty($_FILES['images']['name'][0])) {
                        $uploaded_images = [];
                        foreach ($_FILES['images']['name'] as $key => $name) {
                            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                                $file = [
                                    'name' => $name,
                                    'type' => $_FILES['images']['type'][$key],
                                    'tmp_name' => $_FILES['images']['tmp_name'][$key],
                                    'error' => $_FILES['images']['error'][$key],
                                    'size' => $_FILES['images']['size'][$key]
                                ];
                                
                                $image_path = uploadFile($file, 'products');
                                if ($image_path) {
                                    $image_color = $_POST['image_colors'][$key] ?? null;
                                    $is_primary = ($key === 0 && empty($image_color)) ? 1 : 0;
                                    $db->query("
                                        INSERT INTO product_images (product_id, image_path, is_primary, sort_order, color)
                                        VALUES (?, ?, ?, ?, ?)
                                    ", [$product_id, $image_path, $is_primary, $key, $image_color]);
                                }
                            }
                        }
                    }
                    
                    // Renk bazlı görselleri yükle
                    if (isset($_POST['color_images']) && is_array($_POST['color_images'])) {
                        foreach ($_POST['color_images'] as $color => $colorImageData) {
                            if (isset($_FILES['color_images']['name'][$color]) && is_array($_FILES['color_images']['name'][$color])) {
                                foreach ($_FILES['color_images']['name'][$color] as $key => $name) {
                                    if ($_FILES['color_images']['error'][$color][$key] === UPLOAD_ERR_OK) {
                                        $file = [
                                            'name' => $name,
                                            'type' => $_FILES['color_images']['type'][$color][$key],
                                            'tmp_name' => $_FILES['color_images']['tmp_name'][$color][$key],
                                            'error' => $_FILES['color_images']['error'][$color][$key],
                                            'size' => $_FILES['color_images']['size'][$color][$key]
                                        ];
                                        
                                        $image_path = uploadFile($file, 'products');
                                        if ($image_path) {
                                            $is_primary = ($key === 0) ? 1 : 0;
                                            $db->query("
                                                INSERT INTO product_images (product_id, image_path, is_primary, sort_order, color)
                                                VALUES (?, ?, ?, ?, ?)
                                            ", [$product_id, $image_path, $is_primary, $key, trim($color)]);
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Ürün özelliklerini ekle (beden, renk vb.)
                    if (isset($_POST['attributes']) && is_array($_POST['attributes'])) {
                        foreach ($_POST['attributes'] as $attr) {
                            $attr_name = '';
                            if (!empty($attr['name']) && $attr['name'] !== 'custom') {
                                $attr_name = trim($attr['name']);
                            } elseif (!empty($attr['custom_name'])) {
                                $attr_name = trim($attr['custom_name']);
                            }
                            
                            if (!empty($attr_name) && !empty($attr['value'])) {
                                $db->query("
                                    INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity, price_modifier, sku_suffix)
                                    VALUES (?, ?, ?, ?, ?, ?)
                                ", [
                                    $product_id,
                                    $attr_name,
                                    trim($attr['value']),
                                    isset($attr['stock']) ? (int)$attr['stock'] : 0,
                                    isset($attr['price_modifier']) ? (float)$attr['price_modifier'] : 0,
                                    isset($attr['sku_suffix']) ? trim($attr['sku_suffix']) : null
                                ]);
                            }
                        }
                    }

                    $db->commit();
                    setFlashMessage('success', 'Ürün başarıyla eklendi.');
                    redirect('admin/products/edit?id=' . $product_id);
                } else {
                    $db->rollback();
                }
            } catch (Exception $e) {
                $db->rollback();
                $error = 'Ürün eklenirken bir hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Yeni Ürün Ekle</h1>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/products'); ?>" class="btn btn-outline">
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

    <form method="POST" enctype="multipart/form-data" class="form-card">
        <div class="form-grid">
            <!-- Sol Kolon -->
            <div class="form-column">
                <div class="form-section">
                    <h2 class="section-title">Temel Bilgiler</h2>
                    
                    <div class="form-group">
                        <label for="name">Ürün Adı <span class="required">*</span></label>
                        <input type="text" id="name" name="name" value="<?php echo e($formData['name']); ?>" required class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="slug">URL Slug</label>
                        <input type="text" id="slug" name="slug" value="<?php echo e($formData['slug']); ?>" class="form-control">
                        <small class="form-help">Boş bırakılırsa otomatik oluşturulur</small>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Kategori <span class="required">*</span></label>
                        <select id="category_id" name="category_id" required class="form-control">
                            <option value="">Kategori Seçin</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $formData['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo e($cat['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sku">SKU</label>
                        <input type="text" id="sku" name="sku" value="<?php echo e($formData['sku']); ?>" class="form-control" placeholder="Boş bırakılırsa kategori bazlı otomatik oluşturulur">
                        <small class="form-help">Boş bırakılırsa kategori bazlı otomatik SKU oluşturulur (örn: TSH-001, SWE-002, PNT-001, AYK-001)</small>
                    </div>

                    <div class="form-group">
                        <label for="short_description">Kısa Açıklama</label>
                        <textarea id="short_description" name="short_description" rows="3" class="form-control"><?php echo e($formData['short_description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="description">Açıklama</label>
                        <textarea id="description" name="description" rows="8" class="form-control"><?php echo e($formData['description']); ?></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">Ürün Özellikleri (Beden, Renk vb.)</h2>
                    
                    <!-- Hızlı Ekleme Kartları -->
                    <div class="quick-attributes-grid">
                        <!-- Beden Seçimi -->
                        <div class="quick-attribute-card">
                            <div class="quick-attribute-header">
                                <i class="fas fa-ruler-horizontal"></i>
                                <h3>Beden</h3>
                            </div>
                            <div class="quick-attribute-content">
                                <div class="quick-select-buttons" id="size-buttons">
                                    <!-- Butonlar JavaScript ile eklenecek -->
                                </div>
                                <div class="quick-attribute-actions">
                                    <button type="button" class="btn btn-sm btn-outline" onclick="selectAllSizes()">
                                        <i class="fas fa-check-double"></i> Tümünü Seç
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline" onclick="clearSizes()">
                                        <i class="fas fa-times"></i> Temizle
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Renk Seçimi -->
                        <div class="quick-attribute-card">
                            <div class="quick-attribute-header">
                                <i class="fas fa-palette"></i>
                                <h3>Renk</h3>
                            </div>
                            <div class="quick-attribute-content">
                                <div class="quick-select-buttons" id="color-buttons">
                                    <!-- Butonlar JavaScript ile eklenecek -->
                                </div>
                                <div class="quick-attribute-actions">
                                    <button type="button" class="btn btn-sm btn-outline" onclick="selectAllColors()">
                                        <i class="fas fa-check-double"></i> Tümünü Seç
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline" onclick="clearColors()">
                                        <i class="fas fa-times"></i> Temizle
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Özel Özellik -->
                        <div class="quick-attribute-card">
                            <div class="quick-attribute-header">
                                <i class="fas fa-plus-circle"></i>
                                <h3>Özel Özellik</h3>
                            </div>
                            <div class="quick-attribute-content">
                                <div class="custom-attribute-form">
                                    <input type="text" id="custom-attr-name" class="form-control" placeholder="Özellik Adı (örn: Malzeme, Model)">
                                    <input type="text" id="custom-attr-value" class="form-control" placeholder="Değer (örn: Pamuk, Klasik)">
                                    <button type="button" class="btn btn-primary btn-sm" onclick="addCustomAttribute()">
                                        <i class="fas fa-plus"></i> Ekle
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Toplu Ayarlar -->
                    <div class="bulk-settings-card">
                        <h4><i class="fas fa-cog"></i> Toplu Ayarlar</h4>
                        <div class="bulk-settings-grid">
                            <div class="form-group">
                                <label>Varsayılan Stok (Tüm Seçili Özellikler İçin)</label>
                                <input type="number" id="bulk-stock" class="form-control" value="0" min="0" placeholder="Stok miktarı">
                            </div>
                            <div class="form-group">
                                <label>Varsayılan Fiyat Farkı (₺)</label>
                                <input type="number" id="bulk-price" class="form-control" value="0" step="0.01" placeholder="Fiyat farkı">
                            </div>
                            <div class="form-group">
                                <button type="button" class="btn btn-primary" onclick="applyBulkSettings()">
                                    <i class="fas fa-magic"></i> Ayarları Uygula
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Eklenen Özellikler Listesi -->
                    <div class="added-attributes-section">
                        <h4><i class="fas fa-list"></i> Eklenen Özellikler (<span id="attribute-count">0</span>)</h4>
                        <div class="attributes-list" id="attributes-list">
                            <div class="empty-attributes">
                                <i class="fas fa-inbox"></i>
                                <p>Henüz özellik eklenmedi. Yukarıdan beden, renk veya özel özellik seçin.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">Görseller</h2>
                    <div class="form-group">
                        <label for="images">Varsayılan Ürün Görselleri</label>
                        <input type="file" id="images" name="images[]" multiple accept="image/*" class="form-control">
                        <small class="form-help">Varsayılan görseller (renk belirtilmemiş). İlk görsel ana görsel olur.</small>
                    </div>
                    
                    <!-- Renk Bazlı Görsel Yükleme Alanları (JavaScript ile dinamik eklenecek) -->
                    <div id="color-image-uploads" style="margin-top: 20px;">
                        <!-- Renk bazlı görsel yükleme alanları buraya eklenecek -->
                    </div>
                </div>
            </div>

            <!-- Sağ Kolon -->
            <div class="form-column">
                <div class="form-section">
                    <h2 class="section-title">Fiyat ve Stok</h2>
                    
                    <div class="form-group">
                        <label for="price">Fiyat (₺) <span class="required">*</span></label>
                        <input type="number" id="price" name="price" value="<?php echo e($formData['price']); ?>" step="0.01" min="0" required class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="compare_price">Karşılaştırma Fiyatı (₺)</label>
                        <input type="number" id="compare_price" name="compare_price" value="<?php echo e($formData['compare_price']); ?>" step="0.01" min="0" class="form-control">
                        <small class="form-help">İndirimli fiyat gösterimi için</small>
                    </div>

                    <div class="form-group">
                        <small class="form-help" style="color: #64748b; font-style: italic;">
                            <i class="fas fa-info-circle"></i> Stok miktarı ürün özellikleri (beden, renk) bölümünden girilir.
                        </small>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">Ölçü Tablosu ve Özellikler</h2>
                    
                    <div class="form-group">
                        <label for="size_chart">Ölçü Tablosu (JSON Format)</label>
                        <textarea id="size_chart" name="size_chart" rows="10" class="form-control" style="font-family: monospace; font-size: 12px;"><?php echo e($formData['size_chart']); ?></textarea>
                        <small class="form-help">
                            JSON formatında ölçü tablosu bilgisi. Örnek format:
                            <pre style="background: #f5f5f5; padding: 10px; border-radius: 4px; margin-top: 5px; font-size: 11px;">{
  "model_info": {
    "height": "175",
    "weight": "70",
    "size": "M"
  },
  "table": [
    {"size": "S", "length": "65", "chest": "90", "arm": "58"},
    {"size": "M", "length": "68", "chest": "94", "arm": "60"}
  ]
}</pre>
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="specifications">Özellikler (JSON Format)</label>
                        <textarea id="specifications" name="specifications" rows="10" class="form-control" style="font-family: monospace; font-size: 12px;"><?php echo e($formData['specifications']); ?></textarea>
                        <small class="form-help">
                            JSON formatında ürün özellikleri. Örnek format:
                            <pre style="background: #f5f5f5; padding: 10px; border-radius: 4px; margin-top: 5px; font-size: 11px;">{
  "malzeme": "Pamuk %100",
  "yıkama": "30°C'de yıkayın",
  "renk": "Siyah"
}</pre>
                        </small>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">Ayarlar</h2>
                    
                    <div class="form-group">
                        <label for="status">Durum</label>
                        <select id="status" name="status" class="form-control">
                            <option value="active" <?php echo $formData['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="inactive" <?php echo $formData['status'] === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                            <option value="out_of_stock" <?php echo $formData['status'] === 'out_of_stock' ? 'selected' : ''; ?>>Stokta Yok</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="featured" value="1" <?php echo $formData['featured'] ? 'checked' : ''; ?>>
                            <span>Öne Çıkan Ürün</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" onclick="return validateAttributes()">
                <i class="fas fa-save"></i> Ürünü Kaydet
            </button>
            <a href="<?php echo url('admin/products'); ?>" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<script>
// Slug otomatik oluştur
document.getElementById('name').addEventListener('input', function() {
    const slugInput = document.getElementById('slug');
    if (!slugInput.value) {
        slugInput.value = this.value.toLowerCase()
            .replace(/ş/g, 's').replace(/Ş/g, 'S')
            .replace(/ı/g, 'i').replace(/İ/g, 'I')
            .replace(/ğ/g, 'g').replace(/Ğ/g, 'G')
            .replace(/ü/g, 'u').replace(/Ü/g, 'U')
            .replace(/ö/g, 'o').replace(/Ö/g, 'O')
            .replace(/ç/g, 'c').replace(/Ç/g, 'C')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
});

// Ürün Özellikleri Yönetimi - Yeni Kullanıcı Dostu Sistem
let attributeIndex = 0;
let attributesList = null;
const selectedAttributes = new Map(); // Seçili özellikleri tutar

// Beden butonlarını oluştur - Global fonksiyon
window.initSizeButtons = function() {
    const sizeButtons = document.getElementById('size-buttons');
    if (!sizeButtons) {
        console.error('size-buttons elementi bulunamadı!');
        return;
    }
    
    const categoryType = getCategoryType();
    let sizes = [];
    
    if (categoryType === 'shoe') {
        for (let i = 36; i <= 45; i++) {
            sizes.push(i.toString());
        }
    } else {
        sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
    }
    
    sizeButtons.innerHTML = sizes.map(size => {
        const escapedSize = size.replace(/'/g, "\\'");
        return `<button type="button" class="quick-select-btn" data-type="beden" data-value="${escapedSize}" onclick="window.toggleAttribute('beden', '${escapedSize}')">${size}</button>`;
    }).join('');
    
    console.log('Beden butonları oluşturuldu:', sizes.length);
};

// Renk butonlarını oluştur - Global fonksiyon
window.initColorButtons = function() {
    const colorButtons = document.getElementById('color-buttons');
    if (!colorButtons) {
        console.error('color-buttons elementi bulunamadı!');
        return;
    }
    
    const colors = [
        { name: 'Siyah', value: 'Siyah', color: '#000000' },
        { name: 'Beyaz', value: 'Beyaz', color: '#ffffff' },
        { name: 'Kırmızı', value: 'Kırmızı', color: '#ef4444' },
        { name: 'Mavi', value: 'Mavi', color: '#3b82f6' },
        { name: 'Yeşil', value: 'Yeşil', color: '#10b981' },
        { name: 'Sarı', value: 'Sarı', color: '#f59e0b' },
        { name: 'Gri', value: 'Gri', color: '#6b7280' },
        { name: 'Pembe', value: 'Pembe', color: '#ec4899' },
        { name: 'Turuncu', value: 'Turuncu', color: '#f97316' },
        { name: 'Mor', value: 'Mor', color: '#a855f7' },
        { name: 'Lacivert', value: 'Lacivert', color: '#1e40af' },
        { name: 'Bej', value: 'Bej', color: '#f5f5dc' }
    ];
    
    colorButtons.innerHTML = colors.map(c => {
        // Renk için uygun metin rengi belirle (açık/koyu)
        const rgb = hexToRgb(c.color);
        const brightness = (rgb.r * 299 + rgb.g * 587 + rgb.b * 114) / 1000;
        const textColor = brightness > 128 ? '#000000' : '#ffffff';
        const escapedValue = c.value.replace(/'/g, "\\'");
        
        return `<button type="button" class="quick-select-btn color-btn" data-type="renk" data-value="${escapedValue}" onclick="window.toggleAttribute('renk', '${escapedValue}')" style="background: ${c.color}; border-color: ${c.color}; color: ${textColor};"><span class="color-dot" style="background: ${c.color}; border-color: ${textColor === '#ffffff' ? 'rgba(255,255,255,0.5)' : 'rgba(0,0,0,0.3)'};"></span>${c.name}</button>`;
    }).join('');
    
    console.log('Renk butonları oluşturuldu:', colors.length);
};

// Hex rengi RGB'ye çevir - Global fonksiyon
window.hexToRgb = function(hex) {
    const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
    return result ? {
        r: parseInt(result[1], 16),
        g: parseInt(result[2], 16),
        b: parseInt(result[3], 16)
    } : { r: 0, g: 0, b: 0 };
};

// Kategori bilgisini al - Global fonksiyon
window.getCategoryType = function() {
    const categorySelect = document.getElementById('category_id');
    if (!categorySelect || !categorySelect.value) return null;
    const selectedOption = categorySelect.options[categorySelect.selectedIndex];
    if (!selectedOption) return null;
    const categoryName = selectedOption.text.toLowerCase();
    
    if (categoryName.includes('ayakkabı') || categoryName.includes('ayakkabi') || categoryName.includes('shoe')) {
        return 'shoe';
    }
    if (categoryName.includes('kıyafet') || categoryName.includes('kiyafet') || categoryName.includes('clothing') || categoryName.includes('giyim')) {
        return 'clothing';
    }
    return null;
};

// Özellik seç/kaldır - Global fonksiyon
window.toggleAttribute = function(type, value) {
    console.log('toggleAttribute çağrıldı:', type, value);
    
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
        if (!attributesList) {
            console.error('attributes-list elementi bulunamadı!');
            return;
        }
    }
    
    const key = `${type}_${value}`;
    const btn = document.querySelector(`[data-type="${type}"][data-value="${value}"]`);
    
    if (!btn) {
        console.error('Buton bulunamadı:', type, value);
        console.log('Mevcut butonlar:', document.querySelectorAll(`[data-type="${type}"]`));
        return;
    }
    
    if (selectedAttributes.has(key)) {
        // Özelliği kaldır
        console.log('Özellik kaldırılıyor:', key);
        const wasColor = (type === 'renk' || type === 'color');
        selectedAttributes.delete(key);
        btn.classList.remove('active');
        removeAttributeFromList(type, value);
        
        // Eğer renk kaldırıldıysa, görsel yükleme alanlarını güncelle
        if (wasColor && window.updateColorImageUploads) {
            updateColorImageUploads();
        }
    } else {
        // Özelliği ekle
        console.log('Özellik ekleniyor:', key);
        selectedAttributes.set(key, { type, value, stock: 0, price: 0, sku: '' });
        btn.classList.add('active');
        addAttributeToList(type, value);
        
        // Eğer renk eklendiyse, görsel yükleme alanlarını güncelle
        if ((type === 'renk' || type === 'color') && window.updateColorImageUploads) {
            updateColorImageUploads();
        }
    }
    
    updateAttributeCount();
};

// Özelliği listeye ekle - Global fonksiyon
window.addAttributeToList = function(type, value) {
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
        if (!attributesList) {
            console.error('attributes-list elementi bulunamadı!');
            return;
        }
    }
    
    const key = `${type}_${value}`;
    if (!selectedAttributes.has(key)) return;
    
    const attr = selectedAttributes.get(key);
    const existingRow = document.querySelector(`[data-attr-key="${key}"]`);
    if (existingRow) return;
    
    const emptyMsg = attributesList.querySelector('.empty-attributes');
    if (emptyMsg) emptyMsg.remove();
    
    const attributeRow = document.createElement('div');
    attributeRow.className = 'attribute-item';
    attributeRow.dataset.attrKey = key;
    attributeRow.dataset.index = attributeIndex;
    
    const skuSuffix = type === 'beden' ? `-${value}` : type === 'renk' ? `-${value.substring(0, 3).toUpperCase()}` : '';
    
    attributeRow.innerHTML = `
        <div class="attribute-item-header">
            <div class="attribute-badge-large">
                <i class="fas ${type === 'beden' ? 'fa-ruler-horizontal' : type === 'renk' ? 'fa-palette' : 'fa-tag'}"></i>
                <span class="attr-name">${type === 'beden' ? 'Beden' : type === 'renk' ? 'Renk' : type}</span>
                <span class="attr-value">${value}</span>
            </div>
            <button type="button" class="btn-icon btn-danger" onclick="window.removeAttribute('${key}')" title="Kaldır">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="attribute-item-body">
            <input type="hidden" name="attributes[${attributeIndex}][name]" value="${type}">
            <input type="hidden" name="attributes[${attributeIndex}][value]" value="${value}">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-box"></i> Stok</label>
                    <input type="number" name="attributes[${attributeIndex}][stock]" class="form-control" 
                           value="${attr.stock}" min="0" onchange="window.updateAttributeData('${key}', 'stock', this.value)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lira-sign"></i> Fiyat Farkı (₺)</label>
                    <input type="number" name="attributes[${attributeIndex}][price_modifier]" class="form-control" 
                           value="${attr.price}" step="0.01" onchange="window.updateAttributeData('${key}', 'price', this.value)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> SKU Eki</label>
                    <input type="text" name="attributes[${attributeIndex}][sku_suffix]" class="form-control" 
                           value="${skuSuffix}" placeholder="-M, -RED" onchange="window.updateAttributeData('${key}', 'sku', this.value)">
                </div>
            </div>
        </div>
    `;
    
    attributesList.appendChild(attributeRow);
    attributeIndex++;
};

// Özelliği listeden kaldır - Global fonksiyon
window.removeAttributeFromList = function(type, value) {
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
    }
    
    const key = `${type}_${value}`;
    const row = document.querySelector(`[data-attr-key="${key}"]`);
    if (row) {
        row.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => {
            row.remove();
            // Eğer liste boşaldıysa boş mesajı göster
            if (attributesList && attributesList.querySelectorAll('.attribute-item').length === 0) {
                updateAttributeCount();
            }
        }, 300);
    }
};

// Özellik kaldır (buton tıklama) - Global fonksiyon
window.removeAttribute = function(key) {
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
    }
    
    const attr = selectedAttributes.get(key);
    const wasColor = attr && (attr.type === 'renk' || attr.type === 'color');
    
    if (!attr) {
        // Eğer Map'te yoksa, direkt DOM'dan kaldır (custom özellikler için)
        const row = document.querySelector(`[data-attr-key="${key}"]`);
        if (row) {
            row.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => {
                row.remove();
                updateAttributeCount();
            }, 300);
        }
        return;
    }
    
    const btn = document.querySelector(`[data-type="${attr.type}"][data-value="${attr.value}"]`);
    if (btn) btn.classList.remove('active');
    selectedAttributes.delete(key);
    removeAttributeFromList(attr.type, attr.value);
    updateAttributeCount();
    
    // Eğer renk kaldırıldıysa, görsel yükleme alanlarını güncelle
    if (wasColor && window.updateColorImageUploads) {
        updateColorImageUploads();
    }
};

// Özellik verisini güncelle - Global fonksiyon
window.updateAttributeData = function(key, field, value) {
    if (selectedAttributes.has(key)) {
        const attr = selectedAttributes.get(key);
        attr[field === 'price' ? 'price' : field === 'sku' ? 'sku' : 'stock'] = value;
        selectedAttributes.set(key, attr);
    }
};

// Özel özellik ekle - Global fonksiyon
window.addCustomAttribute = function() {
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
        if (!attributesList) {
            console.error('attributes-list elementi bulunamadı!');
            return;
        }
    }
    
    const nameInput = document.getElementById('custom-attr-name');
    const valueInput = document.getElementById('custom-attr-value');
    
    if (!nameInput || !valueInput) {
        console.error('Özel özellik input alanları bulunamadı!');
        return;
    }
    
    const name = nameInput.value.trim();
    const value = valueInput.value.trim();
    
    if (!name || !value) {
        alert('Lütfen özellik adı ve değer girin.');
        return;
    }
    
    const key = `custom_${name}_${value}`;
    if (selectedAttributes.has(key)) {
        alert('Bu özellik zaten eklenmiş.');
        return;
    }
    
    selectedAttributes.set(key, { type: 'custom', name, value, stock: 0, price: 0, sku: '' });
    
    const attributeRow = document.createElement('div');
    attributeRow.className = 'attribute-item';
    attributeRow.dataset.attrKey = key;
    attributeRow.dataset.index = attributeIndex;
    
    const emptyMsg = attributesList.querySelector('.empty-attributes');
    if (emptyMsg) emptyMsg.remove();
    
    attributeRow.innerHTML = `
        <div class="attribute-item-header">
            <div class="attribute-badge-large">
                <i class="fas fa-tag"></i>
                <span class="attr-name">${name}</span>
                <span class="attr-value">${value}</span>
            </div>
            <button type="button" class="btn-icon btn-danger" onclick="window.removeAttribute('${key}')" title="Kaldır">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="attribute-item-body">
            <input type="hidden" name="attributes[${attributeIndex}][name]" value="custom">
            <input type="hidden" name="attributes[${attributeIndex}][custom_name]" value="${name}">
            <input type="hidden" name="attributes[${attributeIndex}][value]" value="${value}">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-box"></i> Stok</label>
                    <input type="number" name="attributes[${attributeIndex}][stock]" class="form-control" 
                           value="0" min="0" onchange="window.updateAttributeData('${key}', 'stock', this.value)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lira-sign"></i> Fiyat Farkı (₺)</label>
                    <input type="number" name="attributes[${attributeIndex}][price_modifier]" class="form-control" 
                           value="0" step="0.01" onchange="window.updateAttributeData('${key}', 'price', this.value)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> SKU Eki</label>
                    <input type="text" name="attributes[${attributeIndex}][sku_suffix]" class="form-control" 
                           value="" placeholder="-CUSTOM" onchange="window.updateAttributeData('${key}', 'sku', this.value)">
                </div>
            </div>
        </div>
    `;
    
    attributesList.appendChild(attributeRow);
    attributeIndex++;
    
    // Eğer renk eklendiyse, renk bazlı görsel yükleme alanı ekle
    if (type === 'renk' || type === 'color') {
        updateColorImageUploads();
    }
    
    nameInput.value = '';
    valueInput.value = '';
    updateAttributeCount();
};

// Renk bazlı görsel yükleme alanlarını güncelle
window.updateColorImageUploads = function() {
    const colorUploadsContainer = document.getElementById('color-image-uploads');
    if (!colorUploadsContainer) return;
    
    // Seçili renkleri bul
    const selectedColors = [];
    selectedAttributes.forEach((attr, key) => {
        if (attr.type === 'renk' || attr.type === 'color') {
            selectedColors.push(attr.value);
        }
    });
    
    // Mevcut renk yükleme alanlarını temizle
    colorUploadsContainer.innerHTML = '';
    
    // Her renk için görsel yükleme alanı oluştur
    selectedColors.forEach(color => {
        const colorDiv = document.createElement('div');
        colorDiv.className = 'form-group';
        colorDiv.style.marginTop = '15px';
        colorDiv.style.padding = '15px';
        colorDiv.style.border = '1px solid #e0e0e0';
        colorDiv.style.borderRadius = '5px';
        colorDiv.style.backgroundColor = '#f9f9f9';
        
        const colorName = color.charAt(0).toUpperCase() + color.slice(1);
        colorDiv.innerHTML = `
            <label style="font-weight: 600; margin-bottom: 10px; display: block;">
                <i class="fas fa-palette"></i> ${colorName} Rengi Görselleri
            </label>
            <input type="file" name="color_images[${color}][]" multiple accept="image/*" class="form-control">
            <small class="form-help" style="display: block; margin-top: 5px; color: #64748b;">
                ${colorName} rengi için görselleri yükleyin. Birden fazla görsel seçebilirsiniz.
            </small>
        `;
        
        colorUploadsContainer.appendChild(colorDiv);
    });
};

// Toplu ayarları uygula - Global fonksiyon
window.applyBulkSettings = function() {
    const stock = parseInt(document.getElementById('bulk-stock').value) || 0;
    const price = parseFloat(document.getElementById('bulk-price').value) || 0;
    
    if (selectedAttributes.size === 0) {
        alert('Önce özellik seçmelisiniz!');
        return;
    }
    
    let updatedCount = 0;
    
    selectedAttributes.forEach((attr, key) => {
        attr.stock = stock;
        attr.price = price;
        selectedAttributes.set(key, attr);
        
        const row = document.querySelector(`[data-attr-key="${key}"]`);
        if (row) {
            const stockInput = row.querySelector('input[name*="[stock]"]');
            const priceInput = row.querySelector('input[name*="[price_modifier]"]');
            if (stockInput) {
                stockInput.value = stock;
                updateAttributeData(key, 'stock', stock);
            }
            if (priceInput) {
                priceInput.value = price;
                updateAttributeData(key, 'price', price);
            }
            updatedCount++;
        }
    });
    
    if (updatedCount > 0) {
        // Başarı mesajı göster
        const notification = document.createElement('div');
        notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #10b981; color: white; padding: 1rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 10000; animation: slideIn 0.3s ease-out;';
        notification.innerHTML = `<i class="fas fa-check-circle"></i> ${updatedCount} özellik için toplu ayarlar uygulandı!`;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transition = 'opacity 0.3s';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
};

// Tüm bedenleri seç - Global fonksiyon
window.selectAllSizes = function() {
    document.querySelectorAll('[data-type="beden"]').forEach(btn => {
        if (!btn.classList.contains('active')) {
            toggleAttribute('beden', btn.dataset.value);
        }
    });
};

// Bedenleri temizle - Global fonksiyon
window.clearSizes = function() {
    document.querySelectorAll('[data-type="beden"].active').forEach(btn => {
        toggleAttribute('beden', btn.dataset.value);
    });
};

// Tüm renkleri seç - Global fonksiyon
window.selectAllColors = function() {
    document.querySelectorAll('[data-type="renk"]').forEach(btn => {
        if (!btn.classList.contains('active')) {
            toggleAttribute('renk', btn.dataset.value);
        }
    });
};

// Renkleri temizle - Global fonksiyon
window.clearColors = function() {
    document.querySelectorAll('[data-type="renk"].active').forEach(btn => {
        toggleAttribute('renk', btn.dataset.value);
    });
};

// Özellik sayısını güncelle - Global fonksiyon
window.updateAttributeCount = function() {
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
    }
    
    // Hem Map'teki hem de DOM'daki öğeleri say
    const domItems = attributesList ? attributesList.querySelectorAll('.attribute-item').length : 0;
    const mapCount = selectedAttributes.size;
    const totalCount = Math.max(domItems, mapCount);
    
    const countEl = document.getElementById('attribute-count');
    if (countEl) countEl.textContent = totalCount;
    
    if (totalCount === 0 && attributesList) {
        const existingItems = attributesList.querySelectorAll('.attribute-item');
        if (existingItems.length === 0) {
            attributesList.innerHTML = `
                <div class="empty-attributes">
                    <i class="fas fa-inbox"></i>
                    <p>Henüz özellik eklenmedi. Yukarıdan beden, renk veya özel özellik seçin.</p>
                </div>
            `;
        }
    }
};

// Form gönderilmeden önce özellikleri doğrula - Global fonksiyon
window.validateAttributes = function() {
    const attributeItems = document.querySelectorAll('.attribute-item');
    let isValid = true;
    let errorMessage = '';
    
    attributeItems.forEach((item, index) => {
        const stockInput = item.querySelector('input[name*="[stock]"]');
        const priceInput = item.querySelector('input[name*="[price_modifier]"]');
        
        if (stockInput && parseFloat(stockInput.value) < 0) {
            isValid = false;
            errorMessage = 'Stok miktarı negatif olamaz.';
            if (!errorMessage) {
                stockInput.focus();
            }
        }
    });
    
    if (!isValid) {
        alert(errorMessage || 'Lütfen özellik bilgilerini kontrol edin.');
        return false;
    }
    
    return true;
};

// Sayfa yüklendiğinde
document.addEventListener('DOMContentLoaded', function() {
    // attributesList'i başlat
    attributesList = document.getElementById('attributes-list');
    
    if (!attributesList) {
        console.error('attributes-list elementi bulunamadı!');
        return;
    }
    
    // İlk yüklemede butonları oluştur
    if (window.initSizeButtons) {
        window.initSizeButtons();
    } else {
        console.error('initSizeButtons fonksiyonu bulunamadı!');
    }
    
    if (window.initColorButtons) {
        window.initColorButtons();
    } else {
        console.error('initColorButtons fonksiyonu bulunamadı!');
    }
    
    // Kategori değiştiğinde beden butonlarını güncelle
    const categorySelect = document.getElementById('category_id');
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            if (window.initSizeButtons) {
                window.initSizeButtons();
            }
            // Seçili bedenleri temizle
            if (window.clearSizes) {
                window.clearSizes();
            }
        });
    }
    
    // Özel özellik formu için Enter tuşu desteği
    const customAttrName = document.getElementById('custom-attr-name');
    const customAttrValue = document.getElementById('custom-attr-value');
    
    if (customAttrName && customAttrValue) {
        customAttrName.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                customAttrValue.focus();
            }
        });
        
        customAttrValue.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addCustomAttribute();
            }
        });
    }
    
    // İlk özellik sayısını güncelle
    updateAttributeCount();
    
    // İlk yüklemede renk bazlı görsel yükleme alanlarını güncelle
    if (window.updateColorImageUploads) {
        setTimeout(() => {
            updateColorImageUploads();
        }, 100);
    }
    
    console.log('Ürün özellikleri sistemi başlatıldı.');
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

