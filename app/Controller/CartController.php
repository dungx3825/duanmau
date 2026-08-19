<?php

require_once 'app/Model/CartModel.php';

class CartController
{
    private $cartModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
    }

    private function checkLogin()
    {
        if (!isset($_SESSION['user'])) {
            header("Location: ?action=login");
            exit;
        }
    }

    public function view()
    {
        $this->checkLogin();

        $user_id = $_SESSION['user']['id'];
        $cart = $this->cartModel->getCartByUserId($user_id);
        $items = $this->cartModel->getItems($cart['id']);

        include 'views/user/cart.php';
    }

    public function add()
    {
        $this->checkLogin();
        $user_id = $_SESSION['user']['id'];
        $product_id = $_GET['product_id'] ?? $_POST['product_id'] ?? null;
        $quantity = $_POST['quantity'] ?? 1;

        // Lấy hoặc tạo giỏ hàng cho user
        $cart = $this->cartModel->getCartByUserId($user_id);

        // Thêm sản phẩm vào giỏ hàng (database)
        $this->cartModel->addItem($cart['id'], $product_id, $quantity);

        // Chuyển hướng về giỏ hàng
        header('Location: index.php?action=cart');
        exit;
    }

    public function update()
    {
        $this->checkLogin();

        $items = $_POST['items'] ?? [];
        foreach ($items as $item_id => $qty) {
            $this->cartModel->updateItem($item_id, intval($qty));
        }
        header("Location: ?action=cart");
    }

    public function remove()
    {
        $this->checkLogin();

        $item_id = $_GET['item_id'] ?? null;
        if ($item_id) {
            $this->cartModel->removeItem($item_id);
        }
        header("Location: ?action=cart");
    }
    public function checkout()
{
    $this->checkLogin();

    $user_id = $_SESSION['user']['id'];

    // =========================
    // GET: HIỂN THỊ TRANG CHECKOUT
    // =========================
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        $cart = $this->cartModel->getCartByUserId($user_id);

        if (!$cart) {
            die("Không tìm thấy giỏ hàng.");
        }

        $items = $this->cartModel->getItems($cart['id']);

        if (empty($items)) {
            die("Giỏ hàng đang trống.");
        }

        include 'views/user/checkout.php';
        return;
    }

    // =========================
    // POST: TẠO ĐƠN HÀNG
    // =========================

    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';

    if (
        empty($customer_name) ||
        empty($customer_phone) ||
        empty($customer_address) ||
        empty($payment_method)
    ) {
        die("Vui lòng nhập đầy đủ thông tin.");
    }

    $db = Database::getConnection();

    try {

        // Bắt đầu transaction NGAY TỪ ĐÂY
        $db->beginTransaction();

        // ==================================================
        // KHÓA GIỎ HÀNG CỦA USER
        // ==================================================

        $stmtCart = $db->prepare("
            SELECT *
            FROM carts
            WHERE user_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $stmtCart->execute([$user_id]);

        $cart = $stmtCart->fetch(PDO::FETCH_ASSOC);

        if (!$cart) {
            throw new Exception("Không tìm thấy giỏ hàng.");
        }

        // ==================================================
        // LẤY SẢN PHẨM TRONG GIỎ SAU KHI ĐÃ KHÓA CART
        // ==================================================

        $stmtItems = $db->prepare("
            SELECT 
                ci.*,
                p.name,
                p.price,
                p.image
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.cart_id = ?
            FOR UPDATE
        ");

        $stmtItems->execute([$cart['id']]);

        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        // ==================================================
        // NẾU REQUEST THỨ 2 VÀO SAU REQUEST THỨ 1
        // THÌ GIỎ ĐÃ BỊ XÓA -> DỪNG LẠI
        // ==================================================

        if (empty($items)) {

            $db->rollBack();

            die("Đơn hàng đã được đặt trước đó hoặc giỏ hàng đang trống.");
        }

        // ==================================================
        // TÍNH TỔNG TIỀN
        // ==================================================

        $total = 0;

        foreach ($items as $item) {

            $quantity = max(1, (int)$item['quantity']);
            $price = (float)$item['price'];

            $total += $price * $quantity;
        }

        // ==================================================
        // TẠO 1 ĐƠN HÀNG DUY NHẤT
        // ==================================================

        $stmtOrder = $db->prepare("
            INSERT INTO orders
            (
                user_id,
                total,
                customer_name,
                customer_phone,
                customer_address,
                payment_method,
                status,
                is_paid
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmtOrder->execute([
            $user_id,
            $total,
            $customer_name,
            $customer_phone,
            $customer_address,
            $payment_method,
            'Chờ xử lý',
            0
        ]);

        $order_id = $db->lastInsertId();

        // ==================================================
        // TẠO ORDER ITEMS
        // ==================================================

        $stmtItem = $db->prepare("
            INSERT INTO order_items
            (
                order_id,
                product_id,
                quantity,
                price
            )
            VALUES (?, ?, ?, ?)
        ");

        foreach ($items as $item) {

            $stmtItem->execute([
                $order_id,
                (int)$item['product_id'],
                max(1, (int)$item['quantity']),
                (float)$item['price']
            ]);
        }

        // ==================================================
        // XÓA GIỎ HÀNG
        // ==================================================

        $stmtDelete = $db->prepare("
            DELETE FROM cart_items
            WHERE cart_id = ?
        ");

        $stmtDelete->execute([
            $cart['id']
        ]);

        // ==================================================
        // HOÀN TẤT
        // ==================================================

        $db->commit();

        header(
            "Location: index.php?action=order_status&id=" . $order_id
        );
        exit;

    } catch (Exception $e) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        die(
            "Đặt hàng thất bại: " .
            htmlspecialchars($e->getMessage())
        );
    }
}
}
