<?php
/**
 * Ürün Düzenle
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Ürün Düzenle';
$currentPage = 'products';

$db = Database::getInstance();
$error = '';
$success = '';

$product_id = $_GET['id'] ?? 0;
if (!$product_id) {
    setFlashMessage('error', 'Ürün bulunamadı.');
    redirect('admin/products');
}

$product = $db->fetch("SELECT * FROM products WHERE id = ?", [$product_id]);
if (!$product) {
    setFlashMessage('error', 'Ürün bulunamadı.');
    redirect('admin/products');
}

// Kategoriler
$categories = $db->fetchAll("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name");

// Mevcut görseller (renk bazlı)
$images = $db->fetchAll("SELECT *, COALESCE(color, 'default') as color FROM product_images WHERE product_id = ? ORDER BY sort_order, id", [$product_id]);

// Görselleri renk bazlı grupla
$imagesByColor = [];
foreach ($images as $img) {
    $color = $img['color'] ?? 'default';
    if (!isset($imagesByColor[$color])) {
        $imagesByColor[$color] = [];
    }
    $imagesByColor[$color][] = $img;
}

// Mevcut özellikler
$attributes = $db->fetchAll("SELECT * FROM product_attributes WHERE product_id = ? ORDER BY attribute_name, attribute_value", [$product_id]);

// Form verileri
$sizeChartFormatted = '';
if (!empty($product['size_chart'])) {
    $decoded = json_decode($product['size_chart'], true);
    if ($decoded !== null) {
        $sizeChartFormatted = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        $sizeChartFormatted = $product['size_chart'];
    }
}

$specificationsFormatted = '';
if (!empty($product['specifications'])) {
    $decoded = json_decode($product['specifications'], true);
    if ($decoded !== null) {
        $specificationsFormatted = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        $specificationsFormatted = $product['specifications'];
    }
}

$formData = [
    'name' => $product['name'],
    'slug' => $product['slug'],
    'description' => $product['description'],
    'short_description' => $product['short_description'],
    'sku' => $product['sku'],
    'category_id' => $product['category_id'],
    'price' => $product['price'],
    'compare_price' => $product['compare_price'],
    'status' => $product['status'],
    'featured' => $product['featured'],
    'size_chart' => $sizeChartFormatted,
    'specifications' => $specificationsFormatted,
    'meta_title' => $product['meta_title'],
    'meta_description' => $product['meta_description']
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
        'specifications' => trim($_POST['specifications'] ?? ''),
        'meta_title' => trim($_POST['meta_title'] ?? ''),
        'meta_description' => trim($_POST['meta_description'] ?? '')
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
        $existing = $db->fetch("SELECT id FROM products WHERE slug = ? AND id != ?", [$formData['slug'], $product_id]);
        if ($existing) {
            $formData['slug'] .= '-' . time();
        }

        // SKU benzersizlik kontrolü
        if (!empty($formData['sku'])) {
            $existing = $db->fetch("SELECT id FROM products WHERE sku = ? AND id != ?", [$formData['sku'], $product_id]);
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
                    // Ürünü güncelle (stok beden bazlı olduğu için products tablosunda 0 olarak kalır)
                    $db->query("
                        UPDATE products SET
                            name = ?, slug = ?, description = ?, short_description = ?,
                            sku = ?, category_id = ?, price = ?, compare_price = ?,
                            stock_quantity = 0, weight = NULL, status = ?, featured = ?,
                            size_chart = ?, specifications = ?, meta_title = ?, meta_description = ?
                        WHERE id = ?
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
                        $specifications_json,
                        $formData['meta_title'] ?: null,
                        $formData['meta_description'] ?: null,
                        $product_id
                    ]);

                    // Yeni görselleri yükle (renk bazlı)
                    if (!empty($_FILES['images']['name'][0])) {
                        $maxSort = $db->fetch("SELECT COALESCE(MAX(sort_order), 0) as max_sort FROM product_images WHERE product_id = ?", [$product_id])['max_sort'] ?? 0;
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
                                $db->query("
                                    INSERT INTO product_images (product_id, image_path, is_primary, sort_order, color)
                                    VALUES (?, ?, ?, ?, ?)
                                ", [$product_id, $image_path, 0, $maxSort + $key + 1, $image_color]);
                            }
                        }
                    }
                    }
                
                    // Renk bazlı görselleri yükle
                    if (isset($_POST['color_images']) && is_array($_POST['color_images'])) {
                        foreach ($_POST['color_images'] as $color => $colorImageData) {
                        if (isset($_FILES['color_images']['name'][$color]) && is_array($_FILES['color_images']['name'][$color])) {
                            $maxSort = $db->fetch("SELECT COALESCE(MAX(sort_order), 0) as max_sort FROM product_images WHERE product_id = ?", [$product_id])['max_sort'] ?? 0;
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
                                        ", [$product_id, $image_path, $is_primary, $maxSort + $key + 1, trim($color)]);
                                    }
                                }
                            }
                        }
                    }
                    }

                    // Görsel sıralaması ve ana görsel
                    if (isset($_POST['image_order'])) {
                        foreach ($_POST['image_order'] as $order => $image_id) {
                        $is_primary = ($order == 0 && isset($_POST['primary_image']) && $_POST['primary_image'] == $image_id) ? 1 : 0;
                        $db->query("
                            UPDATE product_images SET sort_order = ?, is_primary = ?
                            WHERE id = ? AND product_id = ?
                        ", [$order, $is_primary, $image_id, $product_id]);
                    }
                    }

                    // Silinecek görseller
                    if (isset($_POST['delete_images'])) {
                        foreach ($_POST['delete_images'] as $image_id) {
                        $img = $db->fetch("SELECT image_path FROM product_images WHERE id = ? AND product_id = ?", [$image_id, $product_id]);
                        if ($img) {
                            $file_path = __DIR__ . '/../../public/uploads/' . $img['image_path'];
                            if (file_exists($file_path)) {
                                unlink($file_path);
                            }
                            $db->query("DELETE FROM product_images WHERE id = ?", [$image_id]);
                        }
                    }
                    }

                    // Mevcut özellikleri sil
                    if (isset($_POST['delete_attributes'])) {
                        foreach ($_POST['delete_attributes'] as $attr_id) {
                        $db->query("DELETE FROM product_attributes WHERE id = ? AND product_id = ?", [$attr_id, $product_id]);
                    }
                    }

                    // Yeni özellikler ekle
                    if (isset($_POST['attributes']) && is_array($_POST['attributes'])) {
                        foreach ($_POST['attributes'] as $attr) {
                        $attr_name = '';
                        if (!empty($attr['name']) && $attr['name'] !== 'custom') {
                            $attr_name = trim($attr['name']);
                        } elseif (!empty($attr['custom_name'])) {
                            $attr_name = trim($attr['custom_name']);
                        }
                        
                        if (!empty($attr_name) && !empty($attr['value'])) {
                            // Renk-beden kombinasyonları için stok kontrolü
                            // Eğer beden ise ve color bilgisi varsa, o renk-beden kombinasyonu için stok kullan
                            $stock = isset($attr['stock']) ? (int)$attr['stock'] : 0;
                            
                            // Eğer renk özelliği ise, sadece bir kez ekle (stok 0)
                            if (strtolower($attr_name) === 'renk' || strtolower($attr_name) === 'color') {
                                // Aynı renk zaten var mı kontrol et
                                $existingColor = $db->fetch(
                                    "SELECT id FROM product_attributes WHERE product_id = ? AND attribute_name = ? AND attribute_value = ?",
                                    [$product_id, $attr_name, trim($attr['value'])]
                                );
                                if (!$existingColor) {
                                    $db->query("
                                        INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity, price_modifier, sku_suffix)
                                        VALUES (?, ?, ?, ?, ?, ?)
                                    ", [
                                        $product_id,
                                        $attr_name,
                                        trim($attr['value']),
                                        0, // Renk için stok 0
                                        isset($attr['price_modifier']) ? (float)$attr['price_modifier'] : 0,
                                        isset($attr['sku_suffix']) ? trim($attr['sku_suffix']) : null
                                    ]);
                                }
                            } else {
                                // Beden veya diğer özellikler için normal ekleme
                                $db->query("
                                    INSERT INTO product_attributes (product_id, attribute_name, attribute_value, stock_quantity, price_modifier, sku_suffix)
                                    VALUES (?, ?, ?, ?, ?, ?)
                                ", [
                                    $product_id,
                                    $attr_name,
                                    trim($attr['value']),
                                    $stock,
                                    isset($attr['price_modifier']) ? (float)$attr['price_modifier'] : 0,
                                    isset($attr['sku_suffix']) ? trim($attr['sku_suffix']) : null
                                ]);
                            }
                        }
                    }
                    }

                    // Mevcut özellikleri güncelle
                    if (isset($_POST['update_attributes']) && is_array($_POST['update_attributes'])) {
                        foreach ($_POST['update_attributes'] as $attr_id => $attr) {
                        $attr_name = '';
                        if (!empty($attr['name']) && $attr['name'] !== 'custom') {
                            $attr_name = trim($attr['name']);
                        } elseif (!empty($attr['custom_name'])) {
                            $attr_name = trim($attr['custom_name']);
                        }
                        
                        if (!empty($attr_name) && !empty($attr['value'])) {
                            $db->query("
                                UPDATE product_attributes SET
                                    attribute_name = ?, attribute_value = ?, stock_quantity = ?, price_modifier = ?, sku_suffix = ?
                                WHERE id = ? AND product_id = ?
                            ", [
                                $attr_name,
                                trim($attr['value']),
                                isset($attr['stock']) ? (int)$attr['stock'] : 0,
                                isset($attr['price_modifier']) ? (float)$attr['price_modifier'] : 0,
                                isset($attr['sku_suffix']) ? trim($attr['sku_suffix']) : null,
                                $attr_id,
                                $product_id
                            ]);
                        }
                    }
                    }

                    $db->commit();
                    setFlashMessage('success', 'Ürün başarıyla güncellendi.');
                    redirect('admin/products/edit?id=' . $product_id);
                }
            } catch (Exception $e) {
                $db->rollback();
                $error = 'Ürün güncellenirken bir hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Ürün Düzenle</h1>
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
                        <input type="text" id="sku" name="sku" value="<?php echo e($formData['sku']); ?>" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="short_description">Kısa Açıklama</label>
                        <textarea id="short_description" name="short_description" rows="3" class="form-control"><?php echo e($formData['short_description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="description">Açıklama</label>
                        <textarea id="description" name="description" rows="8" class="form-control"><?php echo e($formData['description']); ?></textarea>
                    </div>

                    <h2 class="section-title mt-4">SEO Bilgileri</h2>
                    <div class="form-group">
                        <label for="meta_title">Meta Başlık (Title)</label>
                        <input type="text" id="meta_title" name="meta_title" value="<?php echo e($formData['meta_title'] ?? ''); ?>" class="form-control" placeholder="Arama motoru başlığı">
                    </div>
                    <div class="form-group">
                        <label for="meta_description">Meta Açıklama (Description)</label>
                        <textarea id="meta_description" name="meta_description" rows="3" class="form-control" placeholder="Arama motoru açıklaması"><?php echo e($formData['meta_description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 class="section-title" style="margin: 0;">Ürün Özellikleri (Beden, Renk vb.)</h2>
                        <button type="button" class="btn btn-primary" onclick="openAttributeWizard()" style="display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-plus-circle"></i> Ürün Özelliği Ekle
                        </button>
                    </div>
                    
                    <!-- Hızlı Ekleme Kartları (Eski sistem - kaldırılabilir) -->
                    <div class="quick-attributes-grid" style="display: none;">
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
                            <?php if (!empty($attributes)): ?>
                                <?php foreach ($attributes as $attr): ?>
                                <div class="attribute-item" data-attr-id="<?php echo $attr['id']; ?>">
                                    <div class="attribute-item-header">
                                        <div class="attribute-badge-large">
                                            <i class="fas <?php echo $attr['attribute_name'] === 'beden' ? 'fa-ruler-horizontal' : ($attr['attribute_name'] === 'renk' ? 'fa-palette' : 'fa-tag'); ?>"></i>
                                            <span class="attr-name"><?php echo e($attr['attribute_name']); ?></span>
                                            <span class="attr-value"><?php echo e($attr['attribute_value']); ?></span>
                                        </div>
                                        <button type="button" class="btn-icon btn-danger" onclick="window.removeExistingAttribute(<?php echo $attr['id']; ?>)" title="Kaldır">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <div class="attribute-item-body">
                                        <input type="hidden" name="update_attributes[<?php echo $attr['id']; ?>][name]" value="<?php echo e($attr['attribute_name']); ?>">
                                        <input type="hidden" name="update_attributes[<?php echo $attr['id']; ?>][value]" value="<?php echo e($attr['attribute_value']); ?>">
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label><i class="fas fa-box"></i> Stok</label>
                                                <input type="number" name="update_attributes[<?php echo $attr['id']; ?>][stock]" class="form-control" 
                                                       value="<?php echo e($attr['stock_quantity']); ?>" min="0">
                                            </div>
                                            <div class="form-group">
                                                <label><i class="fas fa-lira-sign"></i> Fiyat Farkı (₺)</label>
                                                <input type="number" name="update_attributes[<?php echo $attr['id']; ?>][price_modifier]" class="form-control" 
                                                       value="<?php echo e($attr['price_modifier']); ?>" step="0.01">
                                            </div>
                                            <div class="form-group">
                                                <label><i class="fas fa-barcode"></i> SKU Eki</label>
                                                <input type="text" name="update_attributes[<?php echo $attr['id']; ?>][sku_suffix]" class="form-control" 
                                                       value="<?php echo e($attr['sku_suffix']); ?>" placeholder="-M, -RED">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-attributes">
                                    <i class="fas fa-inbox"></i>
                                    <p>Henüz özellik eklenmedi. Yukarıdan beden, renk veya özel özellik seçin.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">Görseller</h2>
                    
                    <!-- Varsayılan Görseller (Renk Belirtilmemiş) -->
                    <?php 
                    $defaultImages = $imagesByColor['default'] ?? [];
                    if (!empty($defaultImages)): 
                    ?>
                    <div class="form-group">
                        <label style="font-weight: 600; margin-bottom: 10px; display: block;">
                            <i class="fas fa-image"></i> Varsayılan Görseller
                        </label>
                        <div class="image-gallery">
                            <?php foreach ($defaultImages as $img): ?>
                            <div class="image-item">
                                <img src="<?php echo imageUrl($img['image_path']); ?>" alt="">
                                <div class="image-actions">
                                    <label class="checkbox-label">
                                        <input type="radio" name="primary_image" value="<?php echo $img['id']; ?>" <?php echo $img['is_primary'] ? 'checked' : ''; ?>>
                                        <span>Ana Görsel</span>
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="delete_images[]" value="<?php echo $img['id']; ?>">
                                        <span>Sil</span>
                                    </label>
                                    <input type="hidden" name="image_order[]" value="<?php echo $img['id']; ?>">
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="images">Varsayılan Yeni Görseller Ekle</label>
                        <input type="file" id="images" name="images[]" multiple accept="image/*" class="form-control">
                        <small class="form-help">Varsayılan görseller (renk belirtilmemiş)</small>
                    </div>
                    
                    <!-- Renk Bazlı Görseller -->
                    <?php 
                    // Renk bazlı görselleri göster
                    $colorAttributes = array_filter($attributes, function($attr) {
                        return strtolower($attr['attribute_name']) === 'renk' || strtolower($attr['attribute_name']) === 'color';
                    });
                    ?>
                    
                    <?php foreach ($colorAttributes as $colorAttr): ?>
                        <?php 
                        $colorValue = $colorAttr['attribute_value'];
                        $colorImages = $imagesByColor[$colorValue] ?? [];
                        ?>
                        <div class="form-group" style="margin-top: 20px; padding: 15px; border: 1px solid #e0e0e0; border-radius: 5px; background-color: #f9f9f9;">
                            <label style="font-weight: 600; margin-bottom: 10px; display: block;">
                                <i class="fas fa-palette"></i> <?php echo e($colorValue); ?> Rengi Görselleri
                            </label>
                            
                            <?php if (!empty($colorImages)): ?>
                            <div class="image-gallery" style="margin-bottom: 10px;">
                                <?php foreach ($colorImages as $img): ?>
                                <div class="image-item">
                                    <img src="<?php echo imageUrl($img['image_path']); ?>" alt="">
                                    <div class="image-actions">
                                        <label class="checkbox-label">
                                            <input type="radio" name="primary_image" value="<?php echo $img['id']; ?>" <?php echo $img['is_primary'] ? 'checked' : ''; ?>>
                                            <span>Ana Görsel</span>
                                        </label>
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="delete_images[]" value="<?php echo $img['id']; ?>">
                                            <span>Sil</span>
                                        </label>
                                        <input type="hidden" name="image_order[]" value="<?php echo $img['id']; ?>">
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            
                            <input type="file" name="color_images[<?php echo e($colorValue); ?>][]" multiple accept="image/*" class="form-control">
                            <small class="form-help" style="display: block; margin-top: 5px; color: #64748b;">
                                <?php echo e($colorValue); ?> rengi için yeni görseller ekleyin.
                            </small>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Renk Bazlı Görsel Yükleme Alanları (JavaScript ile dinamik eklenecek) -->
                    <div id="color-image-uploads" style="margin-top: 20px;">
                        <!-- Yeni renk eklendiğinde görsel yükleme alanları buraya eklenecek -->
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
                <i class="fas fa-save"></i> Değişiklikleri Kaydet
            </button>
            <a href="<?php echo url('admin/products'); ?>" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<!-- Ürün Özelliği Ekleme Modal -->
<div id="attribute-wizard-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3>Ürün Özelliği Ekle</h3>
            <button type="button" class="modal-close" onclick="closeAttributeWizard()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <!-- Adım Göstergesi -->
            <div class="wizard-steps">
                <div class="wizard-step active" data-step="1">
                    <div class="step-number">1</div>
                    <div class="step-label">Renk Seç</div>
                </div>
                <div class="wizard-step" data-step="2">
                    <div class="step-number">2</div>
                    <div class="step-label">Beden Seç</div>
                </div>
                <div class="wizard-step" data-step="3">
                    <div class="step-number">3</div>
                    <div class="step-label">Stok Gir</div>
                </div>
                <div class="wizard-step" data-step="4">
                    <div class="step-number">4</div>
                    <div class="step-label">Fotoğraf Yükle</div>
                </div>
            </div>

            <!-- Adım 1: Renk Seçimi -->
            <div class="wizard-step-content active" id="step-1">
                <h4>Renk Seçin</h4>
                <p class="step-description">Ürün için renk seçin. Birden fazla renk seçebilirsiniz.</p>
                <div class="color-selection-grid" id="wizard-color-buttons">
                    <!-- Renk butonları JavaScript ile eklenecek -->
                </div>
                <div class="wizard-actions">
                    <button type="button" class="btn btn-outline" onclick="closeAttributeWizard()">İptal</button>
                    <button type="button" class="btn btn-primary" onclick="wizardNextStep()" id="step-1-next" disabled>Devam Et</button>
                </div>
            </div>

            <!-- Adım 2: Beden Seçimi -->
            <div class="wizard-step-content" id="step-2">
                <h4>Beden Seçin</h4>
                <p class="step-description">Seçilen renkler için beden seçin.</p>
                <div id="size-selection-container">
                    <!-- Her renk için beden seçim alanları JavaScript ile eklenecek -->
                </div>
                <div class="wizard-actions">
                    <button type="button" class="btn btn-outline" onclick="wizardPreviousStep()">Geri</button>
                    <button type="button" class="btn btn-primary" onclick="wizardNextStep()" id="step-2-next" disabled>Devam Et</button>
                </div>
            </div>

            <!-- Adım 3: Stok Girişi -->
            <div class="wizard-step-content" id="step-3">
                <h4>Stok Miktarlarını Girin</h4>
                <p class="step-description">Her renk-beden kombinasyonu için stok miktarını girin.</p>
                <div id="stock-input-container">
                    <!-- Stok input alanları JavaScript ile eklenecek -->
                </div>
                <div class="wizard-actions">
                    <button type="button" class="btn btn-outline" onclick="wizardPreviousStep()">Geri</button>
                    <button type="button" class="btn btn-primary" onclick="wizardNextStep()" id="step-3-next">Devam Et</button>
                </div>
            </div>

            <!-- Adım 4: Fotoğraf Yükleme -->
            <div class="wizard-step-content" id="step-4">
                <h4>Fotoğraf Yükleyin</h4>
                <p class="step-description">Her renk için fotoğraf yükleyin (opsiyonel).</p>
                <div id="image-upload-container">
                    <!-- Her renk için fotoğraf yükleme alanları JavaScript ile eklenecek -->
                </div>
                <div class="wizard-actions">
                    <button type="button" class="btn btn-outline" onclick="wizardPreviousStep()">Geri</button>
                    <button type="button" class="btn btn-primary" onclick="wizardFinish()">Tamamla</button>
                </div>
            </div>
        </div>
    </div>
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
const existingAttributes = new Set(); // Mevcut özellik ID'lerini tutar

// Mevcut özelliği sil - Global fonksiyon
window.removeExistingAttribute = function(attrId) {
    if (!confirm('Bu özelliği silmek istediğinize emin misiniz?')) {
        return;
    }
    
    // Silme checkbox'ını işaretle
    let deleteInput = document.querySelector(`input[name="delete_attributes[]"][value="${attrId}"]`);
    if (!deleteInput) {
        // Eğer yoksa oluştur
        const form = document.querySelector('form');
        deleteInput = document.createElement('input');
        deleteInput.type = 'hidden';
        deleteInput.name = 'delete_attributes[]';
        deleteInput.value = attrId;
        form.appendChild(deleteInput);
    }
    
    // DOM'dan kaldır
    const row = document.querySelector(`[data-attr-id="${attrId}"]`);
    if (row) {
        row.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => {
            row.remove();
            existingAttributes.delete(attrId);
            updateAttributeCount();
        }, 300);
    }
};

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
        const wasColor = (type === 'renk' || type === 'color');
        selectedAttributes.delete(key);
        btn.classList.remove('active');
        removeAttributeFromList(type, value);
        
        // Eğer renk kaldırıldıysa, görsel yükleme alanlarını güncelle
        if (wasColor && window.updateColorImageUploads) {
            updateColorImageUploads();
        }
    } else {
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
    
    // Eğer renk eklendiyse, renk bazlı görsel yükleme alanı ekle
    if (type === 'renk' || type === 'color') {
        if (window.updateColorImageUploads) {
            updateColorImageUploads();
        }
    }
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
    if (!attr) {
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
    const wasColor = (attr.type === 'renk' || attr.type === 'color');
    selectedAttributes.delete(key);
    removeAttributeFromList(attr.type, attr.value);
    updateAttributeCount();
    
    // Eğer renk kaldırıldıysa, görsel yükleme alanlarını güncelle
    if (wasColor && window.updateColorImageUploads) {
        updateColorImageUploads();
    }
    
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
    if ((name.toLowerCase() === 'renk' || name.toLowerCase() === 'color') && window.updateColorImageUploads) {
        updateColorImageUploads();
    }
    
    nameInput.value = '';
    valueInput.value = '';
    updateAttributeCount();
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

// Renk bazlı görsel yükleme alanlarını güncelle
window.updateColorImageUploads = function() {
    const colorUploadsContainer = document.getElementById('color-image-uploads');
    if (!colorUploadsContainer) return;
    
    // Seçili renkleri bul (mevcut renkler hariç)
    const selectedColors = [];
    selectedAttributes.forEach((attr, key) => {
        if ((attr.type === 'renk' || attr.type === 'color') && !existingAttributes.has(key)) {
            // Mevcut renklerde bu renk var mı kontrol et
            const existingColorInputs = document.querySelectorAll('input[name^="color_images["]');
            let colorExists = false;
            existingColorInputs.forEach(input => {
                const match = input.name.match(/color_images\[([^\]]+)\]/);
                if (match && match[1] === attr.value) {
                    colorExists = true;
                }
            });
            
            if (!colorExists) {
                selectedColors.push(attr.value);
            }
        }
    });
    
    // Mevcut renk yükleme alanlarını temizle (sadece dinamik eklenenler)
    colorUploadsContainer.innerHTML = '';
    
    // Her yeni renk için görsel yükleme alanı oluştur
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

// Özellik sayısını güncelle - Global fonksiyon
window.updateAttributeCount = function() {
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
    }
    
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
    attributesList = document.getElementById('attributes-list');
    
    if (!attributesList) {
        console.error('attributes-list elementi bulunamadı!');
        return;
    }
    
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
    
    const categorySelect = document.getElementById('category_id');
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            if (window.initSizeButtons) {
                window.initSizeButtons();
            }
            if (window.clearSizes) {
                window.clearSizes();
            }
        });
    }
    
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
    
    // Mevcut özellikleri existingAttributes'a ekle
    document.querySelectorAll('[data-attr-id]').forEach(item => {
        const attrId = item.dataset.attrId;
        if (attrId) {
            existingAttributes.add(attrId);
        }
    });
    
    // Mevcut özellikleri butonlarda aktif göster (butonlar oluşturulduktan sonra)
    setTimeout(() => {
        document.querySelectorAll('[data-attr-id]').forEach(item => {
            const attrName = item.querySelector('input[name*="[name]"]')?.value || 
                            item.querySelector('.attr-name')?.textContent?.trim();
            const attrValue = item.querySelector('input[name*="[value]"]')?.value || 
                             item.querySelector('.attr-value')?.textContent?.trim();
            
            if (attrName && attrValue) {
                const btn = document.querySelector(`[data-type="${attrName}"][data-value="${attrValue}"]`);
                if (btn) {
                    btn.classList.add('active');
                    const key = `${attrName}_${attrValue}`;
                    selectedAttributes.set(key, { 
                        type: attrName, 
                        value: attrValue, 
                        stock: 0, 
                        price: 0, 
                        sku: '' 
                    });
                }
            }
        });
        
        updateAttributeCount();
        
        // İlk yüklemede renk bazlı görsel yükleme alanlarını güncelle
        if (window.updateColorImageUploads) {
            setTimeout(() => {
                updateColorImageUploads();
            }, 400);
        }
        
        console.log('Ürün özellikleri sistemi başlatıldı.');
    }, 300);
});

// ===== ÜRÜN ÖZELLİĞİ EKLEME WIZARD SİSTEMİ =====
let wizardData = {
    currentStep: 1,
    selectedColors: [],
    colorSizes: {}, // {color: [sizes]}
    colorSizeStocks: {}, // {color: {size: stock}}
    colorImages: {} // {color: FileList}
};

// Modal aç/kapat
function openAttributeWizard() {
    document.getElementById('attribute-wizard-modal').style.display = 'flex';
    wizardData = {
        currentStep: 1,
        selectedColors: [],
        colorSizes: {},
        colorSizeStocks: {},
        colorImages: {}
    };
    initWizardStep1();
}

function closeAttributeWizard() {
    document.getElementById('attribute-wizard-modal').style.display = 'none';
    wizardData = {
        currentStep: 1,
        selectedColors: [],
        colorSizes: {},
        colorSizeStocks: {},
        colorImages: {}
    };
}

// Adım 1: Renk seçimi başlat
function initWizardStep1() {
    const container = document.getElementById('wizard-color-buttons');
    const colors = ['Siyah', 'Beyaz', 'Gri', 'Kırmızı', 'Mavi', 'Yeşil', 'Sarı', 'Pembe', 'Turuncu', 'Mor', 'Kahverengi', 'Lacivert'];
    
    container.innerHTML = colors.map(color => {
        const colorValue = color.toLowerCase();
        const colorHex = getColorHex(colorValue);
        return `
            <div class="wizard-color-item" data-color="${color}">
                <input type="checkbox" id="wizard-color-${colorValue}" value="${color}" onchange="toggleWizardColor('${color}')">
                <label for="wizard-color-${colorValue}">
                    <span class="color-swatch" style="background-color: ${colorHex}"></span>
                    <span class="color-name">${color}</span>
                </label>
            </div>
        `;
    }).join('');
    
    updateWizardStep(1);
}

// Renk seç/kaldır
function toggleWizardColor(color) {
    const index = wizardData.selectedColors.indexOf(color);
    if (index > -1) {
        wizardData.selectedColors.splice(index, 1);
        delete wizardData.colorSizes[color];
        delete wizardData.colorSizeStocks[color];
        delete wizardData.colorImages[color];
    } else {
        wizardData.selectedColors.push(color);
        wizardData.colorSizes[color] = [];
        wizardData.colorSizeStocks[color] = {};
    }
    
    // Devam butonunu aktif/pasif yap
    const nextBtn = document.getElementById('step-1-next');
    if (nextBtn) {
        nextBtn.disabled = wizardData.selectedColors.length === 0;
    }
    
    // Checkbox durumunu güncelle
    const checkbox = document.querySelector(`#wizard-color-${color.toLowerCase()}`);
    if (checkbox) {
        checkbox.checked = index === -1;
    }
}

// Renk hex kodu al
function getColorHex(colorValue) {
    const colorMap = {
        'siyah': '#000000',
        'beyaz': '#ffffff',
        'gri': '#808080',
        'kırmızı': '#ff0000',
        'mavi': '#0000ff',
        'yeşil': '#008000',
        'sarı': '#ffff00',
        'pembe': '#ffc0cb',
        'turuncu': '#ffa500',
        'mor': '#800080',
        'kahverengi': '#8b4513',
        'lacivert': '#000080'
    };
    return colorMap[colorValue.toLowerCase()] || '#ccc';
}

// Adım 2: Beden seçimi başlat
function initWizardStep2() {
    const container = document.getElementById('size-selection-container');
    const categoryType = getCategoryType();
    let sizes = [];
    
    if (categoryType === 'shoe') {
        for (let i = 36; i <= 45; i++) {
            sizes.push(i.toString());
        }
    } else {
        sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
    }
    
    container.innerHTML = wizardData.selectedColors.map(color => {
        const selectedSizes = wizardData.colorSizes[color] || [];
        return `
            <div class="wizard-color-size-section">
                <h5 style="margin-bottom: 15px; color: var(--admin-primary);">
                    <span class="color-swatch-small" style="background-color: ${getColorHex(color.toLowerCase())}; width: 20px; height: 20px; border-radius: 50%; display: inline-block; margin-right: 8px; border: 2px solid #ddd;"></span>
                    ${color} Rengi için Beden Seçin
                </h5>
                <div class="wizard-size-buttons">
                    ${sizes.map(size => {
                        const isSelected = selectedSizes.includes(size);
                        return `
                            <button type="button" 
                                    class="wizard-size-btn ${isSelected ? 'active' : ''}" 
                                    data-color="${color}" 
                                    data-size="${size}"
                                    onclick="toggleWizardSize('${color}', '${size}')">
                                ${size}
                            </button>
                        `;
                    }).join('')}
                </div>
            </div>
        `;
    }).join('');
    
    checkStep2Complete();
}

// Beden seç/kaldır
function toggleWizardSize(color, size) {
    if (!wizardData.colorSizes[color]) {
        wizardData.colorSizes[color] = [];
    }
    
    const sizes = wizardData.colorSizes[color];
    const index = sizes.indexOf(size);
    
    if (index > -1) {
        sizes.splice(index, 1);
        if (wizardData.colorSizeStocks[color]) {
            delete wizardData.colorSizeStocks[color][size];
        }
    } else {
        sizes.push(size);
        if (!wizardData.colorSizeStocks[color]) {
            wizardData.colorSizeStocks[color] = {};
        }
        wizardData.colorSizeStocks[color][size] = 0;
    }
    
    // Buton durumunu güncelle
    const btn = document.querySelector(`[data-color="${color}"][data-size="${size}"]`);
    if (btn) {
        btn.classList.toggle('active');
    }
    
    checkStep2Complete();
}

// Adım 2 tamamlanma kontrolü
function checkStep2Complete() {
    let allColorsHaveSizes = true;
    for (const color of wizardData.selectedColors) {
        if (!wizardData.colorSizes[color] || wizardData.colorSizes[color].length === 0) {
            allColorsHaveSizes = false;
            break;
        }
    }
    
    const nextBtn = document.getElementById('step-2-next');
    if (nextBtn) {
        nextBtn.disabled = !allColorsHaveSizes;
    }
}

// Adım 3: Stok girişi başlat
function initWizardStep3() {
    const container = document.getElementById('stock-input-container');
    
    let html = '';
    for (const color of wizardData.selectedColors) {
        const sizes = wizardData.colorSizes[color] || [];
        html += `
            <div class="wizard-stock-section">
                <h5 style="margin-bottom: 15px; color: var(--admin-primary);">
                    <span class="color-swatch-small" style="background-color: ${getColorHex(color.toLowerCase())}; width: 20px; height: 20px; border-radius: 50%; display: inline-block; margin-right: 8px; border: 2px solid #ddd;"></span>
                    ${color} Rengi - Stok Miktarları
                </h5>
                <div class="wizard-stock-grid">
                    ${sizes.map(size => {
                        const stock = wizardData.colorSizeStocks[color] && wizardData.colorSizeStocks[color][size] ? wizardData.colorSizeStocks[color][size] : 0;
                        return `
                            <div class="wizard-stock-item">
                                <label>${size} Beden</label>
                                <input type="number" 
                                       class="form-control" 
                                       min="0" 
                                       value="${stock}"
                                       onchange="updateWizardStock('${color}', '${size}', this.value)">
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>
        `;
    }
    
    container.innerHTML = html;
}

// Stok güncelle
function updateWizardStock(color, size, stock) {
    if (!wizardData.colorSizeStocks[color]) {
        wizardData.colorSizeStocks[color] = {};
    }
    wizardData.colorSizeStocks[color][size] = parseInt(stock) || 0;
}

// Adım 4: Fotoğraf yükleme başlat
function initWizardStep4() {
    const container = document.getElementById('image-upload-container');
    
    container.innerHTML = wizardData.selectedColors.map(color => {
        return `
            <div class="wizard-image-section">
                <h5 style="margin-bottom: 15px; color: var(--admin-primary);">
                    <span class="color-swatch-small" style="background-color: ${getColorHex(color.toLowerCase())}; width: 20px; height: 20px; border-radius: 50%; display: inline-block; margin-right: 8px; border: 2px solid #ddd;"></span>
                    ${color} Rengi için Fotoğraflar (Opsiyonel)
                </h5>
                <input type="file" 
                       class="form-control" 
                       accept="image/*" 
                       multiple
                       name="wizard_color_images[${color}][]"
                       onchange="updateWizardImages('${color}', this.files)">
                <small class="form-help">Bu renk için birden fazla fotoğraf seçebilirsiniz.</small>
            </div>
        `;
    }).join('');
}

// Fotoğraf güncelle
function updateWizardImages(color, files) {
    wizardData.colorImages[color] = files;
}

// Wizard adım geçişleri
function wizardNextStep() {
    if (wizardData.currentStep < 4) {
        wizardData.currentStep++;
        updateWizardStep(wizardData.currentStep);
        
        if (wizardData.currentStep === 2) {
            initWizardStep2();
        } else if (wizardData.currentStep === 3) {
            initWizardStep3();
        } else if (wizardData.currentStep === 4) {
            initWizardStep4();
        }
    }
}

function wizardPreviousStep() {
    if (wizardData.currentStep > 1) {
        wizardData.currentStep--;
        updateWizardStep(wizardData.currentStep);
    }
}

// Wizard adım güncelle
function updateWizardStep(step) {
    // Tüm adımları gizle
    document.querySelectorAll('.wizard-step-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Tüm step göstergelerini güncelle
    document.querySelectorAll('.wizard-step').forEach(stepEl => {
        stepEl.classList.remove('active', 'completed');
        const stepNum = parseInt(stepEl.dataset.step);
        if (stepNum < step) {
            stepEl.classList.add('completed');
        } else if (stepNum === step) {
            stepEl.classList.add('active');
        }
    });
    
    // İlgili adımı göster
    const stepContent = document.getElementById(`step-${step}`);
    if (stepContent) {
        stepContent.classList.add('active');
    }
}

// Wizard tamamla - Özellikleri forma ekle
function wizardFinish() {
    // Önce tüm renkleri ekle (sadece bir kez)
    const addedColors = new Set();
    for (const color of wizardData.selectedColors) {
        const colorKey = `renk_${color}`;
        if (!selectedAttributes.has(colorKey) && !addedColors.has(color)) {
            addAttributeToForm('renk', color, 0);
            addedColors.add(color);
        }
    }
    
    // Sonra tüm bedenleri ekle (her renk-beden kombinasyonu için stok ile)
    for (const color of wizardData.selectedColors) {
        const sizes = wizardData.colorSizes[color] || [];
        
        for (const size of sizes) {
            const stock = wizardData.colorSizeStocks[color] && wizardData.colorSizeStocks[color][size] ? wizardData.colorSizeStocks[color][size] : 0;
            
            // Beden özelliğini ekle (stok bilgisi ile)
            const sizeKey = `beden_${size}_${color}`;
            if (!selectedAttributes.has(sizeKey)) {
                addAttributeToForm('beden', size, stock, color);
            }
        }
    }
    
    // Fotoğrafları forma ekle (renk bazlı)
    for (const color in wizardData.colorImages) {
        if (wizardData.colorImages[color] && wizardData.colorImages[color].length > 0) {
            addColorImagesToForm(color);
        }
    }
    
    closeAttributeWizard();
    updateAttributeCount();
}

// Özelliği forma ekle
function addAttributeToForm(attrName, attrValue, stock, color = null) {
    if (!attributesList) {
        attributesList = document.getElementById('attributes-list');
    }
    
    const key = color ? `${attrName}_${attrValue}_${color}` : `${attrName}_${attrValue}`;
    if (selectedAttributes.has(key)) {
        return; // Zaten ekli
    }
    
    selectedAttributes.set(key, { type: attrName, value: attrValue, stock: stock, price: 0, sku: '', color: color });
    
    const attributeRow = document.createElement('div');
    attributeRow.className = 'attribute-item';
    attributeRow.innerHTML = `
        <div class="attribute-item-header">
            <div class="attribute-badge-large">
                <i class="fas ${attrName === 'beden' ? 'fa-ruler-horizontal' : 'fa-palette'}"></i>
                <span class="attr-name">${attrName}</span>
                <span class="attr-value">${attrValue}${color ? ' (' + color + ')' : ''}</span>
            </div>
            <button type="button" class="btn-icon btn-danger" onclick="removeWizardAttribute('${key}')" title="Kaldır">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="attribute-item-body">
            <input type="hidden" name="attributes[${attributeIndex}][name]" value="${attrName}">
            <input type="hidden" name="attributes[${attributeIndex}][value]" value="${attrValue}">
            ${color ? `<input type="hidden" name="attributes[${attributeIndex}][color]" value="${color}">` : ''}
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-box"></i> Stok</label>
                    <input type="number" name="attributes[${attributeIndex}][stock]" class="form-control" 
                           value="${stock}" min="0" onchange="window.updateAttributeData('${key}', 'stock', this.value)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lira-sign"></i> Fiyat Farkı (₺)</label>
                    <input type="number" name="attributes[${attributeIndex}][price_modifier]" class="form-control" 
                           value="0" step="0.01" onchange="window.updateAttributeData('${key}', 'price', this.value)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> SKU Eki</label>
                    <input type="text" name="attributes[${attributeIndex}][sku_suffix]" class="form-control" 
                           value="" placeholder="-M, -RED" onchange="window.updateAttributeData('${key}', 'sku', this.value)">
                </div>
            </div>
        </div>
    `;
    
    attributesList.appendChild(attributeRow);
    attributeIndex++;
    
    // Empty state'i kaldır
    const emptyState = attributesList.querySelector('.empty-attributes');
    if (emptyState) {
        emptyState.remove();
    }
}

// Wizard'dan eklenen özelliği kaldır
function removeWizardAttribute(key) {
    const attr = selectedAttributes.get(key);
    if (!attr) return;
    
    selectedAttributes.delete(key);
    
    // DOM'dan kaldır
    const items = document.querySelectorAll('.attribute-item');
    items.forEach(item => {
        const btn = item.querySelector(`[onclick*="${key}"]`);
        if (btn) {
            item.remove();
        }
    });
    
    updateAttributeCount();
}

// Renk bazlı fotoğrafları forma ekle
function addColorImagesToForm(color) {
    const container = document.getElementById('color-image-uploads');
    if (!container) {
        // Container yoksa oluştur
        const imageSection = document.querySelector('.form-section:has(#color-image-uploads)');
        if (!imageSection) {
            // Görseller bölümünü bul
            const imageSections = document.querySelectorAll('.form-section');
            for (const section of imageSections) {
                const h2 = section.querySelector('h2');
                if (h2 && h2.textContent.includes('Görseller')) {
                    const newDiv = document.createElement('div');
                    newDiv.id = 'color-image-uploads';
                    newDiv.style.marginTop = '20px';
                    section.appendChild(newDiv);
                    break;
                }
            }
        }
    }
    
    const finalContainer = document.getElementById('color-image-uploads');
    if (!finalContainer) return;
    
    // Bu renk için zaten bir input var mı kontrol et
    const existingInput = finalContainer.querySelector(`input[name*="${color}"]`);
    if (existingInput) return;
    
    const colorInput = document.createElement('div');
    colorInput.className = 'form-group';
    colorInput.style.marginTop = '20px';
    colorInput.style.padding = '15px';
    colorInput.style.border = '1px solid #e0e0e0';
    colorInput.style.borderRadius = '5px';
    colorInput.style.backgroundColor = '#f9f9f9';
    colorInput.innerHTML = `
        <label style="font-weight: 600; margin-bottom: 10px; display: block;">
            <i class="fas fa-palette"></i> ${color} Rengi Görselleri
        </label>
        <input type="file" name="color_images[${color}][]" multiple accept="image/*" class="form-control">
        <small class="form-help" style="display: block; margin-top: 5px; color: #64748b;">
            ${color} rengi için görseller ekleyin.
        </small>
    `;
    
    finalContainer.appendChild(colorInput);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

