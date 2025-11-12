<?php
namespace App\Services;

use App\Services\PriceService;
use App\Services\MailQueue;

final class AbandonedCartService
{
    public function __construct(private \PDO $db) {}

    public function track(?int $userId, string $sessionId, array $cartItems): void
    {
        if (empty($cartItems)) return;

        // build cart_data + value
        $subtotalINR = 0;
        foreach ($cartItems as $item) {
            $subtotalINR += ((float)$item['price']) * ((int)$item['qty']);
        }

        $currency = $_SESSION['currency'] ?? 'INR';
        $email = null;

        if ($userId) {
            $q = $this->db->prepare("SELECT email FROM users WHERE id=:u");
            $q->execute(['u'=>$userId]);
            $email = $q->fetch()['email'] ?? null;
        }

        // find existing abandoned cart for this session
        $st = $this->db->prepare("SELECT id FROM abandoned_carts WHERE session_id=:s LIMIT 1");
        $st->execute(['s'=>$sessionId]);
        $row = $st->fetch();

        $data = json_encode($cartItems, JSON_UNESCAPED_UNICODE);

        if ($row) {
            $upd = $this->db->prepare("
              UPDATE abandoned_carts
              SET user_id=:u, email=IFNULL(:e,email), cart_data=:d, cart_value=:v, currency=:c, last_seen=NOW()
              WHERE session_id=:s
            ");
            $upd->execute([
                'u'=>$userId ?: null, 'e'=>$email, 'd'=>$data, 'v'=>$subtotalINR,
                'c'=>$currency, 's'=>$sessionId
            ]);
        } else {
            $token = bin2hex(random_bytes(32));
            $ins = $this->db->prepare("
              INSERT INTO abandoned_carts (session_id,user_id,email,cart_data,cart_value,currency,recovery_token,last_seen)
              VALUES (:s,:u,:e,:d,:v,:c,:t,NOW())
            ");
            $ins->execute([
                's'=>$sessionId,'u'=>$userId ?: null,'e'=>$email,'d'=>$data,
                'v'=>$subtotalINR,'c'=>$currency,'t'=>$token
            ]);
        }
    }

    /**
     * Check pending abandoned carts and produce email jobs.
     */
    public function process(): int
    {
        $mq = new MailQueue($this->db);
        $now = new \DateTime();

        $count = 0;

        // STEP 1: first reminder after 1 hour
        $step1 = $this->db->query("
            SELECT * FROM abandoned_carts
            WHERE recovered=0 AND step=0
              AND last_seen <= (NOW() - INTERVAL 1 HOUR)
            LIMIT 100
        ")->fetchAll();

        foreach ($step1 as $c) {
            if (!$c['email']) continue;
            $mq->enqueue(
                $c['email'], 
                "Forget something? Your cart is waiting!",
                $this->emailTemplate($c, 1),
                '',
                ['cart_id'=>$c['id'],'step'=>1]
            );
            $this->markStep($c['id'],1);
            $count++;
        }

        // STEP 2: second reminder after 24 hours
        $step2 = $this->db->query("
            SELECT * FROM abandoned_carts
            WHERE recovered=0 AND step=1
              AND last_seen <= (NOW() - INTERVAL 24 HOUR)
            LIMIT 100
        ")->fetchAll();

        foreach ($step2 as $c) {
            if (!$c['email']) continue;
            $mq->enqueue(
                $c['email'], 
                "Still thinking? Your items might sell out!",
                $this->emailTemplate($c, 2),
                '',
                ['cart_id'=>$c['id'],'step'=>2]
            );
            $this->markStep($c['id'],2);
            $count++;
        }

        // STEP 3: final reminder + optional coupon after 72 hrs
        $step3 = $this->db->query("
            SELECT * FROM abandoned_carts
            WHERE recovered=0 AND step=2
              AND last_seen <= (NOW() - INTERVAL 72 HOUR)
            LIMIT 100
        ")->fetchAll();

        foreach ($step3 as $c) {
            if (!$c['email']) continue;

            $coupon = $this->generateSmartCoupon($c);

            $mq->enqueue(
                $c['email'], 
                "Last chance: Here's a discount on your cart!",
                $this->emailTemplate($c, 3, $coupon),
                '',
                ['cart_id'=>$c['id'],'step'=>3,'coupon'=>$coupon]
            );
            $this->markStep($c['id'],3);
            $count++;
        }

        return $count;
    }

    private function markStep(int $cartId, int $step): void
    {
        $st=$this->db->prepare("UPDATE abandoned_carts SET step=:s, updated_at=NOW() WHERE id=:id");
        $st->execute(['s'=>$step,'id'=>$cartId]);
    }

    private function generateSmartCoupon(array $cart): ?string
    {
        // OPTIONAL FEATURE — smart coupon on final email
        $minValue = 500;  // min cart for coupon
        if ($cart['cart_value'] < $minValue) return null;

        $code = 'SAVE' . rand(1000,9999);

        $ins = $this->db->prepare("
          INSERT INTO coupons (code,discount_percent,active,expires_at)
          VALUES (:c, 10, 1, DATE_ADD(NOW(), INTERVAL 7 DAY))
        ");
        $ins->execute(['c'=>$code]);

        return $code;
    }

    private function emailTemplate(array $c, int $step, ?string $coupon=null): string
    {
        $items = json_decode($c['cart_data'], true);
        $list = '';
        foreach ($items as $i) {
            $list .= "<li>{$i['name']} × {$i['qty']}</li>";
        }

        $url = ($_ENV['APP_URL'] ?? '') . "/recover/{$c['recovery_token']}";

        $msg = [
            1 => "<p>We saved your cart for you.</p>",
            2 => "<p>Your favourites are still waiting!</p>",
            3 => "<p>Final reminder — your cart might expire soon!</p>"
        ][$step];

        $couponHtml = $coupon ? "<p><strong>Use code: {$coupon} for 10% off!</strong></p>" : '';

        return "
          <h2>Hey, your cart is still here! 🛒</h2>
          {$msg}
          <ul>{$list}</ul>
          {$couponHtml}
          <p><a href='{$url}' style='background:#000;color:#fff;padding:10px 16px;border-radius:6px;'>Resume Checkout</a></p>
        ";
    }
}
