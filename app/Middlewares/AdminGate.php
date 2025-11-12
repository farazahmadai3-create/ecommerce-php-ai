<?php

namespace App\Middlewares;

use Symfony\Component\HttpFoundation\Request;

final class AdminGate
{
    public static function allow(Request $req, string $permission, array $app): void
    {
        $auth = new \App\Services\AuthService($app['db']);
        $uid = $auth->id();
        if (!$uid) {
            header('Location: /admin/login');
            exit;
        }

        // super fallback: old is_admin accepts Admin only
        if ($auth->user()['is_admin'] == 1) return;

        $perm = new \App\Services\PermissionService($app['db']);
        if (!$perm->has($uid, $permission)) {
            http_response_code(403);
            echo "403 Forbidden – No permission: $permission";
            exit;
        }
    }
}
