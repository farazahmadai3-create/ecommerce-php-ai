<?php

namespace App\Middlewares;

class AdminOnly
{
    public static function check(): void
    {
        if (!isset($_SESSION['auth']) || $_SESSION['auth']['is_admin'] !== true) {
            header("Location: /login", true, 302);
            exit;
        }
    }
}

