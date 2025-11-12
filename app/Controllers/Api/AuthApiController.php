<?php
namespace App\Controllers\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\Json;
use App\Services\Jwt;
use App\Middlewares\RateLimiter;

class AuthApiController
{
    public function __construct(private array $app) {}

    public function register(Request $req): Response
    {
        $db = $this->app['db'];
        $name = trim((string)$req->request->get('name',''));
        $email= trim((string)$req->request->get('email',''));
        $pass = (string)$req->request->get('password','');

        if ($name==='' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass)<6) {
            return Json::err('Invalid input', 422);
        }

        $st = $db->prepare("SELECT id FROM users WHERE email=:e LIMIT 1");
        $st->execute(['e'=>$email]);
        if ($st->fetch()) return Json::err('Email already in use', 409);

        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $ins = $db->prepare("INSERT INTO users (name,email,password,is_admin,created_at,updated_at) VALUES (:n,:e,:p,0,NOW(),NOW())");
        $ins->execute(['n'=>$name,'e'=>$email,'p'=>$hash]);

        $uid = (int)$db->lastInsertId();
        $access  = Jwt::make(['uid'=>$uid, 'type'=>'access']);
        $refresh = Jwt::make(['uid'=>$uid, 'type'=>'refresh'], true);

        return Json::ok(['token'=>$access,'refresh_token'=>$refresh,'user'=>['id'=>$uid,'name'=>$name,'email'=>$email]], 201);
    }

    public function login(Request $req): Response
    {
        if (RateLimiter::tooManyRequests('api-login', 10, 60)) {
            return Json::err('Too many attempts', 429);
        }

        $db = $this->app['db'];
        $email= trim((string)$req->request->get('email',''));
        $pass = (string)$req->request->get('password','');

        $st = $db->prepare("SELECT id,name,email,password FROM users WHERE email=:e LIMIT 1");
        $st->execute(['e'=>$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($pass, $u['password'])) {
            return Json::err('Invalid credentials', 401);
        }

        $access  = Jwt::make(['uid'=>(int)$u['id'], 'type'=>'access']);
        $refresh = Jwt::make(['uid'=>(int)$u['id'], 'type'=>'refresh'], true);

        return Json::ok([
            'token'=>$access,
            'refresh_token'=>$refresh,
            'user'=>['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email']]
        ]);
    }

    public function refresh(Request $req): Response
    {
        $token = (string)$req->request->get('refresh_token','');
        if ($token==='') return Json::err('Missing token', 400);
        try {
            $claims = \App\Services\Jwt::parse($token);
            if (($claims['type'] ?? '') !== 'refresh') return Json::err('Invalid token', 401);
            $uid = (int)$claims['uid'];
            $access  = Jwt::make(['uid'=>$uid,'type'=>'access']);
            $refresh = Jwt::make(['uid'=>$uid,'type'=>'refresh'], true);
            return Json::ok(['token'=>$access,'refresh_token'=>$refresh]);
        } catch (\Throwable $e) {
            return Json::err('Invalid token', 401);
        }
    }
}
