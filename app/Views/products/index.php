<?php require APPROOT . '/Views/inc/header.php'; ?>
<div class="row mb-3">
    <div class="col-md-6">
        <h1>Products</h1>
    </div>
</div>
<div class="grid">
    <?php foreach ($data['products'] as $product): ?>
        <div class="card">
            <img src="<?php echo BASE_URL; ?>/images/<?php echo $product->productImage ?? 'placeholder.png'; ?>"
                alt="<?php echo $product->productName; ?>"
                style="width:100%; height:200px; object-fit:cover; border-radius: 4px;">
            <h3 class="mt-2">
                <?php echo $product->productName; ?>
            </h3>
            <p class="text-muted">
                <?php echo $product->categoryName; ?>
            </p>
            <p>$
                <?php echo $product->productPrice; ?>
            </p>
            <a href="<?php echo BASE_URL; ?>/products/show/<?php echo $product->productId; ?>"
                class="btn btn-primary btn-block">View Details</a>
        </div>
    <?php endforeach; ?>
</div>
<?php require APPROOT . '/Views/inc/footer.php'; ?>