<?php
declare(strict_types=1);

namespace Blog\Models;

use Blog\Core\Model;

final class UserModel extends Model
{
    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function create(string $username, string $email, string $password): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO users (username, email, password_hash, role, is_active)
             VALUES (:username, :email, :password_hash, 'USER', 1)"
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $username, string $email, ?string $newPassword): void
    {
        if ($newPassword === null) {
            $statement = $this->db->prepare('UPDATE users SET username = :username, email = :email WHERE id = :id');
            $statement->execute(['username' => $username, 'email' => $email, 'id' => $id]);
            return;
        }

        $statement = $this->db->prepare(
            'UPDATE users SET username = :username, email = :email, password_hash = :password_hash WHERE id = :id'
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $id,
        ]);
    }

    public function all(): array
    {
        $statement = $this->db->prepare(
            'SELECT id, username, email, role, is_active, created_at FROM users ORDER BY created_at DESC, id DESC'
        );
        $statement->execute();
        return $statement->fetchAll();
    }

    public function updateRoleAndStatus(int $id, string $role, bool $isActive): void
    {
        $statement = $this->db->prepare('UPDATE users SET role = :role, is_active = :is_active WHERE id = :id');
        $statement->execute(['role' => $role, 'is_active' => (int) $isActive, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM users');
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    public function countActiveAdmins(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = :role AND is_active = :is_active');
        $statement->execute(['role' => 'ADMIN', 'is_active' => 1]);
        return (int) $statement->fetchColumn();
    }

    public function emailOrUsernameInUse(string $email, string $username, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE (email = :email OR username = :username)';
        $params = ['email' => $email, 'username' => $username];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
            $params['except_id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn() > 0;
    }
}
