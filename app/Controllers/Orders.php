<?php
class Orders extends Controller
{
    public function __construct()
    {
        if (!isset($_SESSION['user_id'])) {
            header('location: ' . BASE_URL . '/users/login');
        }
        $this->orderModel = $this->model('Order');
    }

    public function checkout()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

            if (empty($cart)) {
                header('location: ' . BASE_URL . '/products');
            }

            $total = 0;
            foreach ($cart as $item) {
                $total += $item['price'] * $item['quantity'];
            }

            $orderData = [
                'user_id' => $_SESSION['user_id'],
                'total_amount' => $total
            ];

            // Create Order
            $order_id = $this->orderModel->addOrder($orderData);

            if ($order_id) {
                // Add items
                foreach ($cart as $item) {
                    $this->orderModel->addOrderItem($order_id, $item['id'], $item['quantity'], $item['price']);
                }

                // Clear Cart
                unset($_SESSION['cart']);

                header('location: ' . BASE_URL . '/pages/index?order=success');
            } else {
                die('Something went wrong');
            }

        } else {
            $data = [
                'cart' => isset($_SESSION['cart']) ? $_SESSION['cart'] : []
            ];

            // Calculate total
            $total = 0;
            foreach ($data['cart'] as $item) {
                $total += $item['price'] * $item['quantity'];
            }
            $data['total'] = $total;

            $this->view('orders/checkout', $data);
        }
    }
}
