<?php
/**
 * Kategori Yönetimi
 */
require __DIR__ . '/../includes/auth.php';

$pageTitle = 'Kategori Yönetimi';
$currentPage = 'categories';

$db = Database::getInstance();

// Kategorileri getir (hierarchical)
function getCategoriesTree($db, $parent_id = null) {
    $categories = $db->fetchAll("
        SELECT c.*, 
               (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count
        FROM categories c
        WHERE c.parent_id " . ($parent_id === null ? "IS NULL" : "= ?") . "
        ORDER BY c.sort_order, c.name
    ", $parent_id === null ? [] : [$parent_id]);
    
    foreach ($categories as &$cat) {
        $cat['children'] = getCategoriesTree($db, $cat['id']);
    }
    return $categories;
}

$categories = getCategoriesTree($db);

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="page-header">
        <div class="header-left">
            <h1>Kategoriler</h1>
            <p class="page-description">Kategorileri görüntüleyin ve yönetin</p>
        </div>
        <div class="header-right">
            <a href="<?php echo url('admin/categories/add'); ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Yeni Kategori Ekle
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="categories-tree" id="categoriesList">
                <?php if (empty($categories)): ?>
                <p class="text-center">Henüz kategori bulunmuyor</p>
                <?php else: ?>
                <?php
                function renderCategory($cat, $level = 0) {
                    $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $level);
                    echo '<div class="category-item" data-category-id="' . $cat['id'] . '" data-sort-order="' . $cat['sort_order'] . '" draggable="true">';
                    echo '<div class="category-drag-handle" title="Sürükle">';
                    echo '<i class="fas fa-grip-vertical"></i>';
                    echo '</div>';
                    echo '<div class="category-info">';
                    echo '<strong>' . e($cat['name']) . '</strong>';
                    echo ' <span class="badge badge-info">' . $cat['product_count'] . ' ürün</span>';
                    if ($cat['status'] === 'inactive') {
                        echo ' <span class="badge badge-secondary">Pasif</span>';
                    }
                    echo '</div>';
                    echo '<div class="category-actions">';
                    echo '<a href="' . url('admin/categories/edit?id=' . $cat['id']) . '" class="btn-icon" title="Düzenle"><i class="fas fa-edit"></i></a>';
                    echo '<a href="' . url('admin/categories/delete?id=' . $cat['id']) . '" class="btn-icon btn-danger" title="Sil" onclick="return confirm(\'Bu kategoriyi silmek istediğinize emin misiniz?\');"><i class="fas fa-trash"></i></a>';
                    echo '</div>';
                    echo '</div>';
                    
                    foreach ($cat['children'] as $child) {
                        renderCategory($child, $level + 1);
                    }
                }
                
                foreach ($categories as $cat) {
                    renderCategory($cat);
                }
                ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const categoriesList = document.getElementById('categoriesList');
    if (!categoriesList) return;
    
    const categoryItems = categoriesList.querySelectorAll('.category-item');
    let draggedElement = null;
    
    // Drag and drop event listeners
    categoryItems.forEach(item => {
        // Drag başladığında
        item.addEventListener('dragstart', function(e) {
            draggedElement = this;
            this.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/html', this.innerHTML);
        });
        
        // Drag bittiğinde
        item.addEventListener('dragend', function(e) {
            this.classList.remove('dragging');
            categoryItems.forEach(cat => {
                cat.classList.remove('drag-over');
            });
        });
        
        // Üzerine geldiğinde
        item.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            
            if (draggedElement && draggedElement !== this) {
                this.classList.add('drag-over');
            }
        });
        
        // Üzerinden ayrıldığında
        item.addEventListener('dragleave', function(e) {
            this.classList.remove('drag-over');
        });
        
        // Bırakıldığında
        item.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
            
            if (draggedElement && draggedElement !== this) {
                // DOM'da sıralamayı değiştir
                const allItems = Array.from(categoriesList.querySelectorAll('.category-item'));
                const draggedIndex = allItems.indexOf(draggedElement);
                const targetIndex = allItems.indexOf(this);
                
                if (draggedIndex < targetIndex) {
                    this.parentNode.insertBefore(draggedElement, this.nextSibling);
                } else {
                    this.parentNode.insertBefore(draggedElement, this);
                }
                
                // Veritabanını güncelle
                updateCategoryOrder();
            }
        });
    });
    
    // Kategori sıralamasını güncelle
    function updateCategoryOrder() {
        const items = categoriesList.querySelectorAll('.category-item');
        const categoryIds = Array.from(items).map(item => item.dataset.categoryId);
        
        fetch('<?php echo url('admin/categories/update-order'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'category_orders=' + encodeURIComponent(JSON.stringify(categoryIds))
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Başarılı - sayfayı yenile
                setTimeout(() => {
                    location.reload();
                }, 300);
            } else {
                alert('Sıralama güncellenirken bir hata oluştu: ' + (data.message || 'Bilinmeyen hata'));
                location.reload();
            }
        })
        .catch(error => {
            console.error('Hata:', error);
            alert('Sıralama güncellenirken bir hata oluştu.');
            location.reload();
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

