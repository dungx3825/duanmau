<?php
require_once './app/Database/database.php';

class Product {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }


    public function getAll($order = 'ASC')
    {
        $order = strtoupper($order);

        if (!in_array($order, ['ASC', 'DESC'])) {
            $order = 'ASC';
        }

        $stmt = $this->db->query("SELECT * FROM products ORDER BY id $order");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    public function add($name, $description, $price, $image) {
        $stmt = $this->db->prepare("INSERT INTO products (name, description, price, image) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$name, $description, $price, $image]);
    }


    public function update($id, $name, $description, $price, $image) {
        $stmt = $this->db->prepare("UPDATE products SET name=?, description=?, price=?, image=? WHERE id=?");
        return $stmt->execute([$name, $description, $price, $image, $id]);
    }


    public function delete($id)
    {
        // Kiểm tra sản phẩm đã có trong đơn hàng chưa
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
        $stmt->execute([$id]);

        if ($stmt->fetchColumn() > 0) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$id]);
    }


    public function searchByName($keyword) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE name LIKE ?");
        $stmt->execute(['%' . $keyword . '%']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByPriceRange($min, $max) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE price BETWEEN ? AND ? ORDER BY price ASC");
        $stmt->execute([$min, $max]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}