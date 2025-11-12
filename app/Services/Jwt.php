<?php
namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class JwtService
{
    public static function make(array $claims, bool $isRefresh = false): string {
        $now = time();
        $ttl = (int)($_ENV[$isRefresh ? 'JWT_REFRESH_TTL_MIN' : 'JWT_TTL_MIN'] ?? ($isRefresh ? 43200 : 60));

        $payload = [
            'iss' => $_ENV['APP_URL'] ?? 'http://localhost',
            'iat' => $now,
            'exp' => $now + ($ttl * 60),
        ] + $claims;

        return JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }

    public static function parse(string $token): array {
        $data = JWT::decode($token, new Key($_ENV['JWT_SECRET'], 'HS256'));
        return (array)$data;
    }
}
