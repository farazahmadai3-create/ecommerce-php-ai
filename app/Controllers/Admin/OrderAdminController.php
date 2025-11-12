<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Mailer;

class OrderAdminController extends AdminBaseController
{
    /**
     * LIST ORDERS + FILTER
     */
    public function index(Request $req): Response
    {
        // ✅ READ FILTERS SAFELY
        $status = trim((string)$req->query->get('status', ''));
        $email  = trim((string)$req->query->get('email', ''));
        $from   = trim((string)$req->query->get('from', ''));
        $to     = trim((string)$req->query->get('to', ''));
        $page   = (int)$req->query->get('page', 1);

        // 🔍 QUERY BUILD
        $where = ["1=1"];
        $bind  = [];

        if ($status !== '') {
            $where[] = "o.order_status = :status";
            $bind[':status'] = $status;
        }
        if ($email !== '') {
            $where[] = "u.email LIKE :email";
            $bind[':email'] = "%$email%";
        }
        if ($from !== '') {
            $where[] = "DATE(o.created_at) >= :from";
            $bind[':from'] = $from;
        }
        if ($to !== '') {
            $where[] = "DATE(o.created_at) <= :to";
            $bind[':to'] = $to;
        }

        // ✅ FIXED PROPER JOIN
        $sql = "
            SELECT 
                o.id,
                o.order_no,
                u.name AS customer_name,
                u.email AS customer_email,
                o.total_amount,
                o.payment_status,
                o.order_status,
                o.created_at
            FROM orders o
            LEFT JOIN users u ON u.id = o.user_id
            WHERE " . implode(" AND ", $where) . "
            ORDER BY o.id DESC
            LIMIT 200
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($bind as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $orders = $stmt->fetchAll();

        return new Response(
            $this->views->render('admin/orders/index', [
                'orders' => $orders,
                'status' => $status,
                'email'  => $email,
                'from'   => $from,
                'to'     => $to,
                'page'   => $page,
                'pages'  => 1   // Pagination later
            ])
        );
    }

    /**
     * UPDATE ORDER STATUS
     */
    public function updateStatus(Request $req, array $vars): Response
    {
        $id     = (int)$vars['id'];
        $status = (string)$req->request->get('status');
        $track  = trim((string)$req->request->get('tracking_number', ''));

        $stmt = $this->db->prepare("
            SELECT o.id, u.email, o.order_status 
            FROM orders o
            LEFT JOIN users u ON u.id = o.user_id
            WHERE o.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $order = $stmt->fetch();

        if (!$order) return new Response('Not found', 404);

        $current = $order['order_status'];

        // ✅ Valid transitions
        $allowedMap = [
            'pending'    => ['processing','cancelled'],
            'processing' => ['shipped','cancelled'],
            'shipped'    => ['delivered'],
            'delivered'  => [],
            'cancelled'  => [],
        ];

        if (!in_array($status, $allowedMap[$current] ?? [], true)) {
            return new Response('Invalid transition', 422);
        }

        $upd = $this->db->prepare("
            UPDATE orders
            SET order_status=:s, tracking_number=:t, updated_at=NOW()
            WHERE id=:id
        ");
        $upd->execute([
            's'  => $status,
            't'  => $track ?: null,
            'id' => $id
        ]);

        // ✅ Send email notification (basic)
        (new Mailer())->send(
            (string)$order['email'],
            "Order #$id status updated",
            "<p>Your order <strong>#$id</strong> is now: 
             <strong>".ucfirst($status)."</strong></p>" .
             ($track ? "<p>Tracking: <strong>$track</strong></p>" : "")
        );

        return new Response('', 302, ['Location' => "/admin/orders/$id"]);
    }

    /**
     * EXPORT CSV
     */
    public function exportCsv(Request $req): Response
    {
        $status = trim((string)$req->request->get('status', ''));
        $from   = trim((string)$req->request->get('from', ''));
        $to     = trim((string)$req->request->get('to', ''));

        $where = ["1=1"];
        $bind  = [];

        if ($status !== '') {
            $where[] = "o.order_status = :status";
            $bind[':status'] = $status;
        }
        if ($from !== '') {
            $where[] = "DATE(o.created_at) >= :from";
            $bind[':from'] = $from;
        }
        if ($to !== '') {
            $where[] = "DATE(o.created_at) <= :to";
            $bind[':to'] = $to;
        }

        // ✅ FIXED & CLEAN QUERY
        $sql = "
            SELECT 
                o.id,
                o.order_no,
                u.name AS customer_name,
                u.email AS email,
                o.total_amount,
                o.payment_status,
                o.order_status,
                o.created_at
            FROM orders o
            LEFT JOIN users u ON u.id = o.user_id
            WHERE " . implode(" AND ", $where) . "
            ORDER BY o.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($bind as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        // ✅ CSV Creation
        $filename = "orders_export_" . date("Ymd_His") . ".csv";
        $path = PUBLIC_PATH . "/uploads/" . $filename;

        $fp = fopen($path, "w");
        fputcsv($fp, [
            "ID", "Order No", "Customer Name", "Email",
            "Total Amount", "Payment Status", "Order Status", "Created At"
        ]);

        foreach ($rows as $r) {
            fputcsv($fp, [
                $r['id'], $r['order_no'], $r['customer_name'], $r['email'],
                $r['total_amount'], $r['payment_status'], $r['order_status'], $r['created_at']
            ]);
        }

        fclose($fp);

        return new Response('', 302, ['Location' => "/uploads/$filename"]);
    }
}
