<?php

namespace App\Controllers\Web;

use App\Services\AuthService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AccountController
{
    protected array $app;
    protected \PDO $db;
    protected $views;
    protected AuthService $auth;

    public function __construct(array $app)
    {
        $this->app   = $app;
        $this->db    = $app['db'];
        $this->views = $app['views'];
        $this->auth  = new AuthService($this->db);
    }

    // --------- Auth Views ---------
    public function loginForm(Request $req): Response
    {
        if ($this->auth->check()) {
            return new Response('', 302, ['Location' => '/']);
        }
        $html = $this->views->render('account/login', ['error' => $req->query->get('error')]);
        return new Response($html, 200);
    }

    public function registerForm(Request $req): Response
    {
        if ($this->auth->check()) {
            return new Response('', 302, ['Location' => '/']);
        }
        $html = $this->views->render('account/register', ['error' => $req->query->get('error')]);
        return new Response($html, 200);
    }

    // --------- Actions ---------
    public function register(Request $req): Response
    {
        $name     = trim((string)$req->request->get('name'));
        $email    = trim((string)$req->request->get('email'));
        $password = (string)$req->request->get('password');

        // basic server-side validation (can extend later with Respect\Validation)
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            return new Response('', 302, ['Location' => '/register?error=invalid']);
        }

        try {
            $this->auth->register($name, $email, $password);
        } catch (\RuntimeException $e) {
            return new Response('', 302, ['Location' => '/register?error=email']);
        }

        // auto login after register (optional)
        $this->auth->attempt($email, $password);

        return new Response('', 302, ['Location' => '/']);
    }

    public function login(Request $req): Response
    {
        $email    = trim((string)$req->request->get('email'));
        $password = (string)$req->request->get('password');

        if (!$this->auth->attempt($email, $password)) {
            return new Response('', 302, ['Location' => '/login?error=1']);
        }

        return new Response('', 302, ['Location' => '/']);
    }

    public function logout(Request $req): Response
    {
        $this->auth->logout();
        return new Response('', 302, ['Location' => '/']);
    }

    // --------- Protected Page Example ---------
    public function orders(Request $req): Response
    {
        if (!$this->auth->check()) {
            return new Response('', 302, ['Location' => '/login']);
        }

        // Fetch orders for current user (placeholder)
        $stmt = $this->db->prepare("
            SELECT id, total_amount, status, created_at
            FROM orders WHERE user_id = :uid ORDER BY id DESC
        ");
        $stmt->execute(['uid' => $this->auth->id()]);
        $orders = $stmt->fetchAll();

        $html = $this->views->render('account/orders', ['orders' => $orders]);
        return new Response($html, 200);
    }
}

