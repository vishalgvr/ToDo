<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $provided): bool
    {
        $stored = Session::get(self::SESSION_KEY);
        if (!is_string($stored) || !is_string($provided) || $provided === '') {
            return false;
        }
        return hash_equals($stored, $provided);
    }

    public static function verifyRequest(Request $request): bool
    {
        $token = $request->header('X-CSRF-Token')
            ?? $request->input('_csrf')
            ?? null;
        return self::verify(is_string($token) ? $token : null);
    }
}
