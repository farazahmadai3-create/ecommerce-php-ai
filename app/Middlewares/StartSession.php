<?php

namespace App\Middlewares;

class StartSession
{
    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}

