<?php
namespace App\Helpers;

use Symfony\Component\HttpFoundation\Response;

final class Json {
    public static function ok(array $data = [], int $code = 200): Response {
        return new Response(json_encode(['success'=>true] + $data), $code, [
            'Content-Type' => 'application/json'
        ]);
    }
    public static function err(string $message, int $code = 400, array $meta=[]): Response {
        return new Response(json_encode(['success'=>false, 'error'=>$message] + $meta), $code, [
            'Content-Type' => 'application/json'
        ]);
    }
}
