<?php

namespace App\Middlewares;

final class RateLimiter
{
    // e.g. 10 requests / 60s per key
    public static function tooManyRequests(string $key, int $max = 10, int $perSeconds = 60): bool
    {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $k   = '_rate_' . sha1($ip . '|' . $key);

        if (!isset($_SESSION[$k])) {
            $_SESSION[$k] = [];
        }

        $now = time();
        // drop old
        $_SESSION[$k] = array_filter($_SESSION[$k], fn($ts) => ($now - $ts) < $perSeconds);

        if (count($_SESSION[$k]) >= $max) {
            return true;
        }

        // record
        $_SESSION[$k][] = $now;
        return false;
    }
}

