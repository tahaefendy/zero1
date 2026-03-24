<?php require APPROOT . '/Views/inc/header.php'; ?>
<div class="hero-section" style="text-align: center; padding: 50px 0;">
    <h1 class="display-3">
        <?php echo $data['title']; ?>
    </h1>
    <p class="lead">
        <?php echo $data['description']; ?>
    </p>
    <a href="<?php echo BASE_URL; ?>/products" class="btn btn-primary">Shop Now</a>
</div>
<div class="featured-products">
    <h2>Featured Products</h2>
    <div class="grid">
        <!-- Placeholder for featured products -->
        <div class="card">
            <h3>Smartphone X</h3>
            <p>$999.99</p>
            <a href="#" class="btn btn-primary">View</a>
        </div>
        <div class="card">
            <h3>Laptop Pro</h3>
            <p>$1499.99</p>
            <a href="#" class="btn btn-primary">View</a>
        </div>
        <div class="card">
            <h3>T-Shirt</h3>
            <p>$19.99</p>
            <a href="#" class="btn btn-primary">View</a>
        </div>
    </div>
</div>
<?php require APPROOT . '/Views/inc/footer.php'; ?>