<?php
require_once './app/Database/database.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getOrdersByUser($user_id)
    {
        $stmt = $this->db->prepare("
            SELECT * 
            FROM orders 
            WHERE user_id = ? 
            ORDER BY created_at DESC
        ");

        $stmt->execute([$user_id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAll()
    {
        $stmt = $this->db->query("
            SELECT 
                id,
                name,
                email,
                is_admin,
                role
            FROM users
            ORDER BY id ASC
        ");

        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as &$user) {

            // Nếu is_admin = 1 thì chắc chắn là admin
            if ((int)$user['is_admin'] === 1) {
                $user['role'] = 'admin';
            }

            elseif (isset($user['role']) && $user['role'] === 'shipper') {
                $user['role'] = 'shipper';
            }

            else {
                $user['role'] = 'user';
            }
        }

        return $users;
    }

    public function register($name, $email, $password, $is_admin = 0)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare("
            INSERT INTO users 
            (name, email, password, is_admin, role) 
            VALUES (?, ?, ?, ?, ?)
        ");

        return $stmt->execute([
            $name,
            $email,
            $hash,
            $is_admin,
            $is_admin ? 'admin' : 'user'
        ]);
    }

    public function login($email, $password)
    {
        $stmt = $this->db->prepare("
            SELECT * 
            FROM users 
            WHERE email = ?
        ");

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            unset($user['password']);

            // Đồng bộ quyền
            if ((int)$user['is_admin'] === 1) {
                $user['role'] = 'admin';
            } elseif (isset($user['role']) && $user['role'] === 'shipper') {
                $user['role'] = 'shipper';
            } else {
                $user['role'] = 'user';
            }

            return $user;
        }

        return false;
    }

    public function getAllUsers()
    {
        $stmt = $this->db->query("
            SELECT 
                id,
                name,
                email,
                is_admin,
                role
            FROM users
            ORDER BY id ASC
        ");

        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as &$user) {

            if ((int)$user['is_admin'] === 1) {
                $user['role'] = 'admin';
            } elseif (isset($user['role']) && $user['role'] === 'shipper') {
                $user['role'] = 'shipper';
            } else {
                $user['role'] = 'user';
            }
        }

        return $users;
    }

    public function emailExists($email)
    {
        $stmt = $this->db->prepare("
            SELECT id 
            FROM users 
            WHERE email = ?
        ");

        $stmt->execute([$email]);

        return $stmt->fetch() ? true : false;
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("
            SELECT 
                id,
                name,
                email,
                is_admin,
                role
            FROM users 
            WHERE id = ?
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $name, $email, $is_admin, $role)
{
    $stmt = $this->db->prepare("
        UPDATE users
        SET
            name = ?,
            email = ?,
            is_admin = ?,
            role = ?
        WHERE id = ?
    ");

    return $stmt->execute([
        $name,
        $email,
        $is_admin,
        $role,
        $id
    ]);
}

    public function delete($id)
    {
        $stmt = $this->db->prepare("
            DELETE FROM users 
            WHERE id = ?
        ");

        return $stmt->execute([$id]);
    }


    public function updateRole($id, $role)
    {
        if (!in_array($role, ['admin', 'shipper', 'user'])) {
            return false;
        }

        $is_admin = ($role === 'admin') ? 1 : 0;

        $stmt = $this->db->prepare("
            UPDATE users 
            SET 
                role = ?,
                is_admin = ?
            WHERE id = ?
        ");

        return $stmt->execute([
            $role,
            $is_admin,
            $id
        ]);
    }
}