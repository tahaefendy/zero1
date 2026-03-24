<?php
class Order
{
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function addOrder($data)
    {
        $this->db->query('INSERT INTO orders (user_id, total_amount) VALUES(:user_id, :total_amount)');
        $this->db->bind(':user_id', $data['user_id']);
        $this->db->bind(':total_amount', $data['total_amount']);

        if ($this->db->execute()) {
            // Get last insert ID
            $this->db->query('SELECT LAST_INSERT_ID() as id');
            $row = $this->db->single();
            return $row->id;
        } else {
            return false;
        }
    }

    public function addOrderItem($order_id, $product_id, $quantity, $price)
    {
        $this->db->query('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES(:order_id, :product_id, :quantity, :price)');
        $this->db->bind(':order_id', $order_id);
        $this->db->bind(':product_id', $product_id);
        $this->db->bind(':quantity', $quantity);
        $this->db->bind(':price', $price);

        if ($this->db->execute()) {
            return true;
        } else {
            return false;
        }
    }
}
