<?php
class User
{
    public const ROLES = ['tenant', 'landlord', 'admin'];

    public function __construct(private PDO $db) {}

    public function create(string $name, string $email, string $password, string $role = 'tenant'): int
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '') throw new InvalidArgumentException('Vui lòng nhập họ tên.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Email không hợp lệ.');
        if (strlen($password) < 8) throw new InvalidArgumentException('Mật khẩu phải từ 8 ký tự.');
        if (!in_array($role, ['tenant', 'landlord'], true)) throw new InvalidArgumentException('Vai trò không hợp lệ.');
        if ($this->findBy('email', $email)) throw new InvalidArgumentException('Email đã được đăng ký.');

        $this->db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        return (int) $this->db->lastInsertId();
    }

    private function findBy(string $column, $value): ?array
    {
        $st = $this->db->prepare("SELECT * FROM users WHERE $column = ?");
        $st->execute([$value]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(int $id): ?array { return $this->findBy('id', $id); }

    public function verify(string $email, string $password): ?array
    {
        $user = $this->findBy('email', strtolower(trim($email)));
        if (!$user || !password_verify($password, $user['password'])) return null;
        unset($user['password']);
        return $user;
    }

    public function updateProfile(int $id, string $name, string $phone): void
    {
        if (trim($name) === '') throw new InvalidArgumentException('Vui lòng nhập họ tên.');
        $this->db->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')
            ->execute([trim($name), trim($phone), $id]);
    }

    public function all(): array
    {
        return $this->db->query('SELECT id, name, email, role FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateRole(int $id, string $role): void
    {
        if (!in_array($role, self::ROLES, true)) throw new InvalidArgumentException('Vai trò không hợp lệ.');
        $this->db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
    }
}
