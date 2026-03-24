<?php
class Product
{
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function getProducts()
    {
        $this->db->query('SELECT *,
                        products.id as productId,
                        users.id as userId,
                        products.created_at as productCreated,
                        users.created_at as userCreated
                        FROM products
                        INNER JOIN users
                        ON products.user_id = users.id
                        ORDER BY products.created_at DESC
                        ');
        // Note: In our strict schema we didn't link products to users (admins) but let's assume we fetch generic or link properly to categories.
        // Let's adjust to just fetch products for now or join categories.

        $this->db->query('SELECT 
                            products.id as productId,
                            products.name as productName,
                            products.description as productDescription,
                            products.price as productPrice,
                            products.image as productImage,
                            categories.name as categoryName
                          FROM products
                          LEFT JOIN categories ON products.category_id = categories.id
                          ORDER BY products.created_at DESC');

        return $this->db->resultSet();
    }

    public function getProductById($id)
    {
        $this->db->query('SELECT * FROM products WHERE id = :id');
        $this->db->bind(':id', $id);

        return $this->db->single();
    }
}
