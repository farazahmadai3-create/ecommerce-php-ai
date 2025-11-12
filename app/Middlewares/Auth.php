<?php
namespace App\Middlewares;

class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['auth']['id']);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header("Location: /login", true, 302);
            exit;
        }
    }
}

