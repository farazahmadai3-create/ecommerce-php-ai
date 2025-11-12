<?php
namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\PriceAlertService;
use App\Services\PriceService; // for converting user currency targets to INR
use App\Services\AuthService;

class PriceAlertController
{
    public function __construct(private array $app)
    {
        $this->db = $app['db'];
        $this->auth = new AuthService($this->db);
        $this->alerts = new PriceAlertService($this->db);
    }

    public function subscribe(Request $req): Response
    {
        if (\App\Middlewares\RateLimiter::tooManyRequests('price-alert-sub', 10, 60)) {
            return new Response('',302,['Location'=>$req->headers->get('referer','/').'?err=rate']);
        }

        $productId = (int)$req->request->get('product_id',0);
        $target    = trim((string)$req->request->get('target_price',''));  // user currency
        $percent   = trim((string)$req->request->get('percent_drop',''));  // %
        $notifyOnce= (int)$req->request->get('notify_once',1) === 1;
        $email     = null;

        $uid = $this->auth->id();
        if (!$uid) {
            $email = trim((string)$req->request->get('email',''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return new Response('',302,['Location'=>$req->headers->get('referer','/').'?err=email']);
            }
        }

        // Normalize target to INR if provided
        $targetInINR = null;
        if ($target !== '' && is_numeric($target)) {
            // user entered in current session currency; convert back to INR
            $price = new PriceService($this->db);
            $rateReflector = new \ReflectionClass($price);
            // We don't have reverse() method; convert back by dividing current rate.
            // Quick fetch current currency & rate:
            $st = $this->db->prepare("SELECT exchange_rate FROM currencies WHERE code=:c");
            $st->execute(['c' => $_SESSION['currency'] ?? 'INR']);
            $r = $st->fetch(); $rate = (float)($r['exchange_rate'] ?? 1.0);
            $targetInINR = round(((float)$target) / max(0.000001,$rate), 2);
        }

        $percentVal = ($percent !== '' && is_numeric($percent)) ? max(0.0,min(100.0,(float)$percent)) : null;

        $this->alerts->subscribe($productId, $uid ?: null, $email, $targetInINR, $percentVal, $notifyOnce);

        return new Response('',302,['Location'=>$req->headers->get('referer','/').'?ok=1']);
    }

    public function unsubscribe(Request $req): Response
    {
        $alertId   = (int)$req->request->get('alert_id',0);
        $productId = (int)$req->request->get('product_id',0);

        $uid = $this->auth->id();
        $email = $uid ? null : trim((string)$req->request->get('email',''));

        $this->alerts->unsubscribe($alertId, $productId, $uid ?: null, $email ?: null);

        return new Response('',302,['Location'=>$req->headers->get('referer','/').'?unsub=1']);
    }
}
