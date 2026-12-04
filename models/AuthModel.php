<?php

class AuthModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    /**
     * Tìm tài khoản đang hoạt động theo phone hoặc email, kèm hồ sơ nhân viên nếu có.
     */
    public function findByLogin(string $login): ?array
    {
        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;
        if (!$isEmail) {
            $login = preg_replace('/[\s().-]+/', '', $login);
        }

        $column = $isEmail ? 'u.email' : 'u.phone';

        $statement = $this->pdo->prepare(
            'SELECT
                u.id,
                u.full_name,
                u.phone,
                u.email,
                u.password_hash,
                u.avatar_url,
                u.role,
                u.status,
                sp.id AS staff_profile_id,
                sp.location_id
             FROM users AS u
             LEFT JOIN staff_profiles AS sp ON sp.user_id = u.id
             WHERE u.deleted_at IS NULL AND ' . $column . ' = :login
             LIMIT 1'
        );
        $statement->execute(['login' => $login]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    /**
     * Kiểm tra phone trên toàn bảng vì các hàng đã xóa mềm vẫn bị unique index chi phối.
     */
    public function phoneExists(string $phone): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE phone = :phone LIMIT 1');
        $statement->execute(['phone' => $phone]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Kiểm tra email trên toàn bảng vì các hàng đã xóa mềm vẫn bị unique index chi phối.
     */
    public function emailExists(string $email): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Tạo tài khoản khách hàng; role và status không được nhận từ request.
     */
    public function createCustomer(string $fullName, string $phone, ?string $email, string $password): int
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Không thể băm mật khẩu.');
        }

        $statement = $this->pdo->prepare(
            "INSERT INTO users (full_name, phone, email, password_hash, role, status)
             VALUES (:full_name, :phone, :email, :password_hash, 'customer', 'active')"
        );
        $statement->execute([
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
