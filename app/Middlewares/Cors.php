<?php
namespace App\Middlewares;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class Cors {
    public static function handlePreflight(Request $req): ?Response {
        if ($req->getMethod() === 'OPTIONS' && str_starts_with($req->getPathInfo(), '/api/')) {
            $res = new Response('', 204);
            self::apply($res);
            return $res;
        }
        return null;
    }
    public static function apply(Response $res): void {
        $res->headers->set('Access-Control-Allow-Origin', $_ENV['APP_URL'] ?? '*');
        $res->headers->set('Access-Control-Allow-Methods', 'GET,POST,PUT,PATCH,DELETE,OPTIONS');
        $res->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        $res->headers->set('Access-Control-Max-Age', '86400');
    }
}
