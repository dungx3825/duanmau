<?php
class OrderModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection(); 
    }

    public function getAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM orders ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getFullOrderInformation($order_id)
    {
        $sql = "SELECT 
                oi.*, 
                p.name as product_name,
                p.image,
                o.created_at,
                o.customer_name,
                o.customer_phone,
                o.customer_address,
                o.total,
                o.payment_method
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.order_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$order_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function updateOrder($id, $customer_name, $total, $status)
    {
        $stmt = $this->db->prepare("UPDATE orders SET customer_name = ?, total = ?, status = ? WHERE id = ?");
        return $stmt->execute([$customer_name, $total, $status, $id]);
    }


    public function updateStatus($id, $newStatus)
{
    // Lấy trạng thái hiện tại
    $stmt = $this->db->prepare("
        SELECT status 
        FROM orders 
        WHERE id = ?
    ");
    $stmt->execute([$id]);

    $current = $stmt->fetchColumn();

    if (!$current) {
        return false;
    }

    // Đơn đã giao hoặc đã hủy thì không được thay đổi nữa
    if ($current === 'Đã giao' || $current === 'Đã hủy') {
        return false;
    }

    // Các trạng thái được phép chuyển
    $allowed = [
        'Chờ xử lý' => ['Đang giao', 'Đã hủy'],
        'Đang giao' => ['Đã giao', 'Đã hủy'],
    ];

    if (
        !isset($allowed[$current]) ||
        !in_array($newStatus, $allowed[$current])
    ) {
        return false;
    }

    // Chỉ cập nhật trạng thái
    // KHÔNG XÓA ĐƠN HÀNG
    $stmt = $this->db->prepare("
        UPDATE orders 
        SET status = ?
        WHERE id = ?
    ");

    return $stmt->execute([
        $newStatus,
        $id
    ]);
}
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM orders WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function autoUpdateDeliveredOrders()
    {
        $sql = "UPDATE orders 
            SET status = 'Đã giao' 
            WHERE status = 'Đang giao' 
              AND created_at <= DATE_SUB(NOW(), INTERVAL 2 DAY)";
        $this->db->query($sql);
    }
    public function getAllWithProducts()
    {
        $sql = "SELECT o.*, GROUP_CONCAT(p.name SEPARATOR ', ') as products
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.id
            GROUP BY o.id
            ORDER BY o.created_at DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getOrdersByUserId($user_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function updatePaid($orderId, $isPaid)
    {
        $stmt = $this->db->prepare("UPDATE orders SET is_paid = ? WHERE id = ?");
        return $stmt->execute([$isPaid, $orderId]);
    }
    public function getOrdersByStatus($status)
    {
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE status = ?");
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
