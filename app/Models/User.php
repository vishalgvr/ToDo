<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public static function countAll(): int
    {
        $stmt = Database::connection()->query('SELECT COUNT(*) FROM users');
        return (int) $stmt->fetchColumn();
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name, email, avatar, role, is_active, last_login_at, created_at, updated_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name, email, password_hash, avatar, role, is_active, last_login_at, created_at
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(string $name, string $email, string $password, string $role = 'user'): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, is_active)
             VALUES (:name, :email, :password_hash, :role, 1)'
        );
        $stmt->execute([
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role === 'admin' ? 'admin' : 'user',
        ]);
        $userId = (int) $pdo->lastInsertId();

        // Initialize default user settings row
        UserSetting::ensureExists($userId);

        return $userId;
    }

    public static function updateProfile(int $userId, string $name, string $email): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET name = :name, email = :email WHERE id = :id'
        );
        return $stmt->execute([
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'id' => $userId,
        ]);
    }

    public static function verifyPassword(int $userId, string $password): bool
    {
        $stmt = Database::connection()->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $hash = $stmt->fetchColumn();
        if (!is_string($hash)) {
            return false;
        }
        return password_verify($password, $hash);
    }

    public static function updatePassword(int $userId, string $newPassword): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET password_hash = :hash WHERE id = :id'
        );
        return $stmt->execute([
            'hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $userId,
        ]);
    }
}
