<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function cleanString(?string $value, int $maxLength = 255): string
    {
        $clean = trim((string) ($value ?? ''));
        if ($maxLength > 0 && mb_strlen($clean) > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength);
        }
        return $clean;
    }

    public static function validDate(?string $date): ?string
    {
        if ($date === null || trim($date) === '') {
            return null;
        }
        $date = trim($date);
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($dt === false || $dt->format('Y-m-d') !== $date) {
            return null;
        }
        return $date;
    }

    public static function validTime(?string $time): ?string
    {
        if ($time === null || trim($time) === '') {
            return null;
        }
        $time = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            $time .= ':00';
        }
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $time)) {
            return null;
        }
        return $time;
    }

    public static function validDateTime(?string $dateTime): ?string
    {
        if ($dateTime === null || trim($dateTime) === '') {
            return null;
        }
        $raw = str_replace('T', ' ', trim($dateTime));
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) {
            $raw .= ':00';
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $raw);
        if ($dt === false || $dt->format('Y-m-d H:i:s') !== $raw) {
            return null;
        }
        return $raw;
    }

    public static function validEmail(string $email): bool
    {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validHexColor(?string $color, string $fallback = '#0C383B'): string
    {
        $color = trim((string) ($color ?? ''));
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return strtoupper($color);
        }
        return $fallback;
    }

    public static function enumValue(mixed $value, array $allowed, string $default): string
    {
        $val = is_string($value) ? strtolower(trim($value)) : '';
        return in_array($val, $allowed, true) ? $val : $default;
    }
}
