<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AuthService;
use App\Services\NotificationService;

class HomeController
{
    protected $app;
    protected $db;
    protected $views;
    protected $auth;

    public function __construct(array $app)
    {
        $this->app    = $app;
        $this->db     = $app['db'];
        $this->views  = $app['views'];
        $this->auth   = new AuthService($this->db);
    }

    public function index(Request $req): Response
    {
        // Get latest products
        $stmt = $this->db->query("
            SELECT id, name, slug, price, thumbnail 
            FROM products 
            ORDER BY created_at DESC 
            LIMIT 12
        ");
        $products = $stmt->fetchAll();

        // Notification count
        $uid = $this->auth->id();
        $notifCount = $uid
            ? (new NotificationService($this->db))->unreadCount($uid)
            : 0;

        // Render home page
        $html = $this->views->render('home/index', [
            'products'    => $products,
            'notifCount'  => $notifCount,
        ]);

        return new Response($html, 200);
    }
}
