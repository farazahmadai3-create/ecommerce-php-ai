<?php
namespace App\Middlewares;

use Symfony\Component\HttpFoundation\Request;

final class ApiAuth
{
    public static function userIdOrNull(Request $req): ?int {
        $hdr = $req->headers->get('Authorization', '');
        if (!str_starts_with($hdr, 'Bearer ')) return null;
        $token = trim(substr($hdr, 7));
        try {
            $claims = \App\Services\Jwt::parse($token);
            return isset($claims['uid']) ? (int)$claims['uid'] : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function require(Request $req): int {
        $uid = self::userIdOrNull($req);
        if (!$uid) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success'=>false, 'error'=>'Unauthorized']);
            exit;
        }
        return $uid;
    }
}
