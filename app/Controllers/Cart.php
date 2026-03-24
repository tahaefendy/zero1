<?php
class Cart extends Controller
{
    public function __construct()
    {
        $this->productModel = $this->model('Product');
    }

    public function index()
    {
        $data = [
            'cartItems' => isset($_SESSION['cart']) ? $_SESSION['cart'] : [],
            'total' => 0
        ];

        // Calculate total
        foreach ($data['cartItems'] as $item) {
            $data['total'] += $item['price'] * $item['quantity'];
        }

        $this->view('cart/index', $data);
    }

    public function add()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Sanitize
            $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);

            $productId = $_POST['product_id'];
            $quantity = (int) $_POST['quantity'];

            $product = $this->productModel->getProductById($productId);

            if ($product) {
                $item = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'image' => $product->image,
                    'quantity' => $quantity
                ];

                // Check if cart session exists
                if (!isset($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }

                // Check if item already exists in cart
                if (isset($_SESSION['cart'][$productId])) {
                    $_SESSION['cart'][$productId]['quantity'] += $quantity;
                } else {
                    $_SESSION['cart'][$productId] = $item;
                }

                header('location: ' . BASE_URL . '/cart');
            }
        } else {
            header('location: ' . BASE_URL . '/products');
        }
    }

    public function remove($id)
    {
        if (isset($_SESSION['cart'][$id])) {
            unset($_SESSION['cart'][$id]);
        }
        header('location: ' . BASE_URL . '/cart');
    }

    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            foreach ($_POST['qty'] as $id => $qty) {
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$id]);
                } else {
                    $_SESSION['cart'][$id]['quantity'] = $qty;
                }
            }
        }
        header('location: ' . BASE_URL . '/cart');
    }
}
