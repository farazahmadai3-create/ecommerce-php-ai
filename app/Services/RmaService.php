<?php
namespace App\Services;

final class RmaService
{
    public function __construct(private \PDO $db) {}

    public function create(int $orderId, int $userId, array $lines, string $reason, string $resolution, string $note='', ?array $address=null): int
    {
        $rmaNo = 'RMA-'.date('Y').'-'.str_pad((string)random_int(1,999999),6,'0',STR_PAD_LEFT);

        $st=$this->db->prepare("
          INSERT INTO rmas (rma_no,order_id,user_id,reason,resolution,customer_note,address_json)
          VALUES (:no,:o,:u,:rsn,:res,:note,:addr)
        ");
        $st->execute([
          'no'=>$rmaNo,'o'=>$orderId,'u'=>$userId,'rsn'=>$reason,'res'=>$resolution,
          'note'=>$note ?: null,'addr'=>$address?json_encode($address,JSON_UNESCAPED_UNICODE):null
        ]);
        $rmaId = (int)$this->db->lastInsertId();

        $ins = $this->db->prepare("
          INSERT INTO rma_items (rma_id,order_item_id,product_id,qty,condition)
          VALUES (:r,:oi,:p,:q,:c)
        ");
        foreach ($lines as $ln) {
            $ins->execute([
                'r'=>$rmaId,
                'oi'=>(int)$ln['order_item_id'],
                'p'=>(int)$ln['product_id'],
                'q'=>(int)$ln['qty'],
                'c'=>$ln['condition'] ?? 'opened'
            ]);
        }

        return $rmaId;
    }

    public function setStatus(int $rmaId, string $status, ?string $adminNote=null): void
    {
        $st=$this->db->prepare("UPDATE rmas SET status=:s, admin_note=IFNULL(:n,admin_note) WHERE id=:id");
        $st->execute(['s'=>$status,'n'=>$adminNote,'id'=>$rmaId]);
    }

    public function setLogistics(int $rmaId, ?int $warehouseId, ?string $courier, ?string $trackingNo, ?string $labelUrl): void
    {
        $st=$this->db->prepare("
          UPDATE rmas SET warehouse_id=:w, courier=:c, tracking_no=:t, shipping_label_url=:u WHERE id=:id
        ");
        $st->execute(['w'=>$warehouseId,'c'=>$courier,'t'=>$trackingNo,'u'=>$labelUrl,'id'=>$rmaId]);
    }

    public function listForUser(int $userId): array
    {
        $st=$this->db->prepare("SELECT * FROM rmas WHERE user_id=:u ORDER BY id DESC");
        $st->execute(['u'=>$userId]);
        return $st->fetchAll();
    }

    public function get(int $id): ?array
    {
        $r=$this->db->prepare("SELECT * FROM rmas WHERE id=:id"); $r->execute(['id'=>$id]);
        $head=$r->fetch() ?: null; if(!$head) return null;

        $it=$this->db->prepare("
           SELECT ri.*, oi.qty AS ordered_qty, oi.warehouse_id
           FROM rma_items ri JOIN order_items oi ON oi.id=ri.order_item_id
           WHERE ri.rma_id=:r
        "); $it->execute(['r'=>$id]); $items=$it->fetchAll();

        $head['items']=$items;
        return $head;
    }

    public function addMessage(int $rmaId, string $sender, string $message): void
    {
        $st=$this->db->prepare("INSERT INTO rma_messages (rma_id,sender,message) VALUES (:r,:s,:m)");
        $st->execute(['r'=>$rmaId,'s'=>$sender,'m'=>$message]);
    }

    public function messages(int $rmaId): array
    {
        $st=$this->db->prepare("SELECT * FROM rma_messages WHERE rma_id=:r ORDER BY id ASC");
        $st->execute(['r'=>$rmaId]);
        return $st->fetchAll();
    }

    /** After inspection: restock items and compute refundable amount */
    public function receiveAndInspect(int $rmaId, callable $refundCalculator): array
    {
        $rma=$this->get($rmaId); if(!$rma) throw new \RuntimeException('RMA not found');
        $stock=new \App\Services\StockService($this->db);

        // restock per item to its original warehouse (or default)
        foreach ($rma['items'] as $it) {
            $wh = (int)($it['warehouse_id'] ?? 0) ?: (int)($rma['warehouse_id'] ?? 0);
            if ($wh > 0) {
                // return increases available qty (no reservation)
                $stock->add((int)$it['product_id'], $wh, (int)$it['qty'], 'rma', $rma['order_id'], 'return received');
            }
        }

        // calculate refund (INR)
        $calculated = $refundCalculator($rma); // returns ['refund'=>..., 'restock_fee'=>...]
        $upd=$this->db->prepare("UPDATE rmas SET status='received', refund_amount=:amt, restock_fee=:fee WHERE id=:id");
        $upd->execute(['amt'=>$calculated['refund'] ?? 0.00, 'fee'=>$calculated['restock_fee'] ?? 0.00, 'id'=>$rmaId]);

        return $calculated;
    }
}
