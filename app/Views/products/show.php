<?php require APPROOT . '/Views/inc/header.php'; ?>
<a href="<?php echo BASE_URL; ?>/products" class="btn btn-light mb-3">
    < Back to Products</a>
        <div class="card">
            <div class="row" style="display:flex; flex-wrap:wrap; gap: 20px;">
                <div class="col-md-6" style="flex:1;">
                    <img src="<?php echo BASE_URL; ?>/images/<?php echo $data['product']->image ?? 'placeholder.png'; ?>"
                        alt="<?php echo $data['product']->name; ?>" style="width:100%; border-radius: 8px;">
                </div>
                <div class="col-md-6" style="flex:1;">
                    <h1>
                        <?php echo $data['product']->name; ?>
                    </h1>
                    <p class="lead">$
                        <?php echo $data['product']->price; ?>
                    </p>
                    <p>
                        <?php echo $data['product']->description; ?>
                    </p>
                    <hr>
                    <form action="<?php echo BASE_URL; ?>/cart/add" method="post">
                        <input type="hidden" name="product_id" value="<?php echo $data['product']->id; ?>">
                        <div class="form-group">
                            <label for="quantity">Quantity:</label>
                            <input type="number" name="quantity" value="1" min="1" class="form-control"
                                style="width: 100px;">
                        </div>
                        <input type="submit" value="Add to Cart" class="btn btn-primary">
                    </form>
                </div>
            </div>
        </div>
        <?php require APPROOT . '/Views/inc/footer.php'; ?>