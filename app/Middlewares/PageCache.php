<?php
namespace App\Middlewares;

final class PageCache
{
    public static function key(string $uri, array $query = []): string
    {
        ksort($query);
        return 'page:' . $uri . '?' . http_build_query($query);
    }

    public static function shouldCache(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return false;
        // logged-in users avoid page cache (personalized)
        if (!empty($_SESSION['auth'])) return false;
        return true;
    }
}
