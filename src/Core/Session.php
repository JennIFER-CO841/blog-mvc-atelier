<?php
declare(strict_types=1);

namespace Blog\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function csrfToken(): string
    {
        self::start();
        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(?string $token): void
    {
        if (!is_string($token) || !hash_equals(self::csrfToken(), $token)) {
            throw new HttpException(419, 'Le formulaire a expiré. Rechargez la page et réessayez.');
        }
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
    }

    public static function consumeFlashes(): array
    {
        self::start();
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return $flashes;
    }

    public static function user(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        self::refreshUser($user);
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function refreshUser(array $user): void
    {
        self::start();
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
}
