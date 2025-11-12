<?php
namespace App\Services;

final class PriceAlertService
{
    public function __construct(private \PDO $db) {}

    /** Normalize to base (INR). If UI took target in user currency, convert before calling. */
    public function subscribe($pid, $uid, $email, $target, $percent, $once)
{
    $sql = "
        INSERT INTO price_alerts 
        (product_id, user_id, email, guest_email, target_price, percent_drop, active, created_at, updated_at)
        VALUES 
        (:pid, :uid, :email, :guest_email, :target, :percent, :active, NOW(), NOW())
    ";

    $st = $this->db->prepare($sql);

    $st->execute([
        'pid'         => $pid,
        'uid'         => $uid,                  // NULL for guest
        'email'       => $uid ? null : $email,  // Logged-in => email=NULL
        'guest_email' => $uid ? null : $email,  // Guest => store guest email here also
        'target'      => $target,
        'percent'     => $percent,
        'active'      => $once ? 1 : 0
    ]);
}


    public function unsubscribe(int $alertId, int $productId, ?int $userId, ?string $email=null): void
    {
        if ($userId) {
            $st=$this->db->prepare("UPDATE price_alerts SET active=0 WHERE id=:id AND product_id=:p AND user_id=:u");
            $st->execute(['id'=>$alertId,'p'=>$productId,'u'=>$userId]);
        } else {
            $st=$this->db->prepare("UPDATE price_alerts SET active=0 WHERE id=:id AND product_id=:p AND email=:e");
            $st->execute(['id'=>$alertId,'p'=>$productId,'e'=>$email]);
        }
    }

    /** Call when product price changes (admin update) */
    public function onPriceChanged(int $productId, float $oldInINR, float $newInINR): int
    {
        if ($newInINR >= $oldInINR) return 0; // only drops
        $dropAbs = $oldInINR - $newInINR;
        $dropPct = $oldInINR > 0 ? ($dropAbs / $oldInINR) * 100.0 : 0.0;

        $st = $this->db->prepare("SELECT * FROM price_alerts WHERE product_id=:p AND active=1");
        $st->execute(['p'=>$productId]);
        $alerts = $st->fetchAll();

        if (!$alerts) return 0;

        // product info for email
        $p = $this->db->prepare("SELECT name, slug FROM products WHERE id=:id LIMIT 1");
        $p->execute(['id'=>$productId]);
        $prod = $p->fetch();
        $name = $prod['name'] ?? ('Product #'.$productId);
        $url  = ($_ENV['APP_URL'] ?? '').'/product/'.($prod['slug'] ?? $productId);

        $mq = new MailQueue($this->db);
        $notified = 0;

        foreach ($alerts as $a) {
            // dedupe guard: if already notified at this new price
            if ($a['last_notified_price'] !== null && (float)$a['last_notified_price'] <= $newInINR) continue;

            $matches = false;
            if ($a['target_price'] !== null && $newInINR <= (float)$a['target_price']) $matches = true;
            if ($a['percent_drop'] !== null && $dropPct >= (float)$a['percent_drop']) $matches = true;
            if ($a['target_price'] === null && $a['percent_drop'] === null) {
                // treat as "any drop" subscription
                $matches = true;
            }

            if (!$matches) continue;

            $to = $a['user_id'] ? $this->emailForUser((int)$a['user_id']) : ($a['email'] ?? null);
            if (!$to) continue;

            $html = $this->renderEmail($name, $url, $oldInINR, $newInINR);
            $mq->enqueue($to, "Price drop on {$name}", $html, '', [
                'product_id'=>$productId,'alert_id'=>$a['id'],'old'=>$oldInINR,'new'=>$newInINR
            ]);

            // update last_notified_price and optionally deactivate
            $upd = $this->db->prepare("
              UPDATE price_alerts
              SET last_notified_price=:np, active=IF(notify_once=1,0,active), updated_at=NOW()
              WHERE id=:id
            ");
            $upd->execute(['np'=>$newInINR,'id'=>$a['id']]);

            $notified++;
        }
        return $notified;
    }

    private function emailForUser(int $userId): ?string
    {
        $st=$this->db->prepare("SELECT email FROM users WHERE id=:id LIMIT 1");
        $st->execute(['id'=>$userId]);
        $r=$st->fetch();
        return $r['email'] ?? null;
    }

    private function renderEmail(string $productName, string $url, float $oldINR, float $newINR): string
    {
        $fmt = fn($v)=>'₹'.number_format($v,2);
        return "
          <h2>Good news! Price dropped 🎉</h2>
          <p><strong>{$productName}</strong> is now available at <strong>{$fmt($newINR)}</strong> (was {$fmt($oldINR)}).</p>
          <p><a href=\"{$url}\">View product &rarr;</a></p>
          <p style=\"color:#666;font-size:12px;\">You are receiving this because you subscribed to a price alert.</p>
        ";
    }
}
