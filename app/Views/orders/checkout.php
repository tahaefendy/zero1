<?php require APPROOT . '/Views/inc/header.php'; ?>
<h1>Checkout</h1>
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <h3>Order Summary</h3>
            <table style="width:100%; text-align: left; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid #30363d;">
                        <th style="padding: 10px;">Item</th>
                        <th style="padding: 10px;">Qty</th>
                        <th style="padding: 10px;">Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['cart'] as $item): ?>
                        <tr>
                            <td style="padding: 10px;">
                                <?php echo $item['name']; ?>
                            </td>
                            <td style="padding: 10px;">
                                <?php echo $item['quantity']; ?>
                            </td>
                            <td style="padding: 10px;">$
                                <?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div style="text-align: right; margin-top: 20px;">
                <h3>Total: $
                    <?php echo number_format($data['total'], 2); ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <h3>Confirm Order</h3>
            <p>You are about to place an order.</p>
            <form action="<?php echo BASE_URL; ?>/orders/checkout" method="post">
                <input type="submit" value="Place Order" class="btn btn-primary btn-block">
            </form>
        </div>
    </div>
</div>
<?php require APPROOT . '/Views/inc/footer.php'; ?>