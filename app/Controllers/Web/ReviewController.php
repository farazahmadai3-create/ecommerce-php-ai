<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AuthService;
use App\Services\ReviewService;
use App\Middlewares\RateLimiter;

class ReviewController
{
    private \PDO $db;
    private AuthService $auth;
    private ReviewService $reviews;

    public function __construct(array $app)
    {
        $this->db = $app['db'];
        $this->auth = new AuthService($this->db);
        $this->reviews = new ReviewService($this->db);
    }

    public function store(Request $req, array $vars): Response
    {
        // rate-limit to avoid spam
        if (RateLimiter::tooManyRequests('review-post', 5, 60)) {
            return new Response('Too many attempts', 429);
        }

        $slug   = $vars['slug'];
        $rating = (int)$req->request->get('rating', 0);
        $body   = trim((string)$req->request->get('body',''));
        $name   = trim((string)$req->request->get('name',''));
        $email  = trim((string)$req->request->get('email',''));

        // find product
        $p = $this->db->prepare("SELECT id FROM products WHERE slug=:s LIMIT 1");
        $p->execute(['s'=>$slug]);
        $product = $p->fetch();
        if (!$product) return new Response('', 302, ['Location'=>'/products']);

        $pid = (int)$product['id'];
        $uid = $this->auth->id();

        // validation
        if ($rating < 1 || $rating > 5) {
            return new Response('', 302, ['Location'=>"/product/$slug?err=rating"]);
        }
        // (optional) require text if rating <= 3 to get context
        if ($rating <= 3 && $body === '') {
            $body = 'No comment';
        }

        // prevent duplicate by same user on same product
        if ($uid) {
            $chk = $this->db->prepare("SELECT id FROM reviews WHERE product_id=:p AND user_id=:u LIMIT 1");
            $chk->execute(['p'=>$pid,'u'=>$uid]);
            if ($chk->fetch()) {
                return new Response('', 302, ['Location'=>"/product/$slug?err=dup"]);
            }
        }

        // insert as pending (moderation)
        $ins = $this->db->prepare("
  INSERT INTO reviews (product_id,user_id,reviewer,email,rating,body,status,created_at,updated_at)
  VALUES (:pid,:uid,:reviewer,:email,:rating,:body,'pending',NOW(),NOW())
");

$ins->execute([
    'pid'       => $pid,
    'uid'       => $uid ?: null,
    'reviewer'  => $uid ? null : ($name ?: null),
    'email'     => $uid ? null : ($email ?: null),
    'rating'    => $rating,
    'body'      => $body ?: null
]);


        // clear caches (listing/detail might cache)
        $GLOBALS['app']['cache']->flush();

        return new Response('', 302, ['Location'=>"/product/$slug?ok=1"]);
    }
}
