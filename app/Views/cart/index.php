<?php require APPROOT . '/Views/inc/header.php'; ?>
<h1>Shopping Cart</h1>
<?php if (empty($data['cartItems'])): ?>
    <div class="card">
        <p class="text-center">Your cart is empty.</p>
        <a href="<?php echo BASE_URL; ?>/products" class="btn btn-primary btn-block">Go Shopping</a>
    </div>
<?php else: ?>
    <form action="<?php echo BASE_URL; ?>/cart/update" method="post">
        <div class="card">
            <table style="width:100%; text-align: left; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="padding: 10px;">Unique</th>
                        <th style="padding: 10px;">Price</th>
                        <th style="padding: 10px;">Quantity</th>
                        <th style="padding: 10px;">Total</th>
                        <th style="padding: 10px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['cartItems'] as $id => $item): ?>
                        <tr style="border-bottom: 1px solid #30363d;">
                            <td style="padding: 10px;">
                                <div style="display:flex; align-items:center; gap: 10px;">
                                    <strong>
                                        <?php echo $item['name']; ?>
                                    </strong>
                                </div>
                            </td>
                            <td style="padding: 10px;">$
                                <?php echo $item['price']; ?>
                            </td>
                            <td style="padding: 10px;">
                                <input type="number" name="qty[<?php echo $id; ?>]" value="<?php echo $item['quantity']; ?>"
                                    min="1"
                                    style="width: 60px; padding: 5px; border-radius: 4px; border: 1px solid #30363d; background: #0d1117; color: #fff;">
                            </td>
                            <td style="padding: 10px;">$
                                <?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                            </td>
                            <td style="padding: 10px;">
                                <a href="<?php echo BASE_URL; ?>/cart/remove/<?php echo $id; ?>" class="btn btn-danger"
                                    style="background-color: #d63031; color: white; padding: 5px 10px; font-size: 0.8rem;">Remove</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top: 20px; text-align: right;">
                <h3>Total: $
                    <?php echo number_format($data['total'], 2); ?>
                </h3>
                <div style="margin-top: 20px; display:flex; gap: 10px; justify-content: flex-end;">
                    <a href="<?php echo BASE_URL; ?>/products" class="btn btn-light">Continue Shopping</a>
                    <input type="submit" value="Update Cart" class="btn btn-light">
                    <a href="<?php echo BASE_URL; ?>/orders/checkout" class="btn btn-primary">Checkout</a>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>
<?php require APPROOT . '/Views/inc/footer.php'; ?>