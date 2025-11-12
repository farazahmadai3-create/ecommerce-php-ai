<?php

namespace App\Helpers;

class ResponseHelpers
{
    /**
     * Generate CSRF hidden input
     */
    public static function csrf(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(20));
        }

        $token = $_SESSION['csrf_token'];
        return '<input type="hidden" name="_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Return stored CSRF token
     */
    public static function token(): string
    {
        return $_SESSION['csrf_token'] ?? '';
    }
}
