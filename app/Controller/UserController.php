<?php

require_once 'app/Model/UserModel.php';

class UserController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    // Kiểm tra quyền Admin
    private function checkAdmin()
    {
        if (
            !isset($_SESSION['user']) ||
            $_SESSION['user']['is_admin'] != 1
        ) {
            echo "Bạn không có quyền truy cập!";
            exit;
        }
    }

    // =========================
    // QUẢN LÝ USER
    // =========================

    public function adminList()
    {
        $this->checkAdmin();

        $users = $this->userModel->getAll();

        include 'views/Admin/users.php';
    }

    // Form sửa user
    public function editForm()
    {
        $this->checkAdmin();

        $id = $_GET['id'] ?? 0;

        $user = $this->userModel->getById($id);

        if (!$user) {
            echo "Người dùng không tồn tại.";
            exit;
        }

        include 'views/Admin/edit_users.php';
    }

    // Xử lý sửa user
    public function edit()
    {
        $this->checkAdmin();

        $id = $_GET['id'] ?? 0;

        // Kiểm tra user tồn tại
        $user = $this->userModel->getById($id);

        if (!$user) {
            echo "Người dùng không tồn tại.";
            exit;
        }

        // Lấy dữ liệu từ form
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'user';

        // Chỉ cho phép 3 quyền
        if (!in_array($role, ['user', 'shipper', 'admin'])) {
            $role = 'user';
        }

        // Admin thì is_admin = 1
        // User và Shipper thì is_admin = 0
        $is_admin = ($role === 'admin') ? 1 : 0;

        // Cập nhật thông tin
        $this->userModel->update(
            $id,
            $name,
            $email,
            $is_admin,
            $role
        );

        header("Location: index.php?action=admin_users");
        exit;
    }

    // Xóa user
    public function deleteUser()
    {
        $this->checkAdmin();

        $id = $_GET['id'] ?? 0;

        $this->userModel->delete($id);

        header("Location: index.php?action=admin_users");
        exit;
    }

    // =========================
    // ĐĂNG KÝ
    // =========================

    public function registerForm()
    {
        include 'views/user/register.php';
    }

    public function register()
    {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if ($name && $email && $password) {

            // Kiểm tra email
            if ($this->userModel->emailExists($email)) {

                $error = "Email đã tồn tại!";

                include 'views/user/register.php';

                return;
            }

            $success = $this->userModel->register(
                $name,
                $email,
                $password
            );

            if ($success) {

                header("Location: ?action=login");

                exit;

            } else {

                $error = "Đăng ký thất bại.";

                include 'views/user/register.php';
            }

        } else {

            $error = "Vui lòng nhập đầy đủ thông tin.";

            include 'views/user/register.php';
        }
    }

    // =========================
    // ĐĂNG NHẬP
    // =========================

    public function loginForm()
    {
        $error = '';

        include 'views/user/login.php';
    }

    public function login()
    {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $user = $this->userModel->login(
            $email,
            $password
        );

        if ($user) {

            $_SESSION['user'] = $user;

            session_regenerate_id(true);

            header("Location: index.php");

            exit;

        } else {

            $error = "Đăng nhập thất bại. Email hoặc mật khẩu không đúng.";

            include 'views/user/login.php';
        }
    }

    // =========================
    // LỊCH SỬ ĐƠN HÀNG
    // =========================

    public function orderHistory()
{
    if (!isset($_SESSION['user'])) {
        header("Location: index.php?action=login");
        exit;
    }

    $user_id = $_SESSION['user']['id'];

    require_once 'app/Model/OrderModel.php';

    $orderModel = new OrderModel();

    // Lấy đúng danh sách đơn hàng của user
    $orders = $orderModel->getOrdersByUserId($user_id);

    // Lấy sản phẩm của từng đơn
    foreach ($orders as &$order) {
        $order['items'] = $orderModel->getFullOrderInformation($order['id']);
    }

    unset($order);

    include 'views/user/order_history.php';
}

    // =========================
    // ĐĂNG XUẤT
    // =========================

    public function logout()
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();

        header("Location: index.php");

        exit;
    }

    // =========================
    // ĐỔI QUYỀN RIÊNG
    // =========================

    public function changeRole()
    {
        $this->checkAdmin();

        $id = $_GET['id'] ?? 0;

        $role = $_POST['role'] ?? 'user';

        // Kiểm tra quyền
        if (!in_array($role, ['user', 'shipper', 'admin'])) {
            $role = 'user';
        }

        $this->userModel->updateRole(
            $id,
            $role
        );

        header("Location: index.php?action=admin_users");

        exit;
    }
}