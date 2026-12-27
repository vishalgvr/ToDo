<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const USER_KEY = '_auth_user_id';
    private static ?array $cachedUser = null;

    public static function id(): ?int
    {
        $id = Session::get(self::USER_KEY);
        return is_int($id) && $id > 0 ? $id : null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function user(): ?array
    {
        $id = self::id();
        if ($id === null) {
            return null;
        }
        if (self::$cachedUser !== null && (int) self::$cachedUser['id'] === $id) {
            return self::$cachedUser;
        }

        $stmt = Database::connection()->prepare(
            'SELECT id, name, email, avatar, role, is_active, last_login_at, created_at
             FROM users WHERE id = :id AND is_active = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        if (!$user) {
            self::logout();
            return null;
        }

        self::$cachedUser = $user;
        return $user;
    }

    public static function login(int $userId): void
    {
        Session::regenerate();
        Session::set(self::USER_KEY, $userId);
        self::$cachedUser = null;

        $stmt = Database::connection()->prepare(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['id' => $userId]);
    }

    public static function logout(): void
    {
        self::$cachedUser = null;
        Session::destroy();
    }

    public static function requireWeb(): int
    {
        $id = self::id();
        if ($id === null || self::user() === null) {
            Response::redirect('/login');
        }
        return $id;
    }

    public static function requireApi(): int
    {
        $id = self::id();
        if ($id === null || self::user() === null) {
            Response::json([
                'success' => false,
                'message' => 'Authentication required. Please sign in again.',
            ], 401);
        }
        return $id;
    }
}
