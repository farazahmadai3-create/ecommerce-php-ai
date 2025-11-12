<?php
namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class RmaController
{
    public function __construct(private array $app)
    {
        $this->db=$app['db']; $this->views=$app['views'];
        $this->auth = new \App\Services\AuthService($this->db);
        $this->rma  = new \App\Services\RmaService($this->db);
    }

    public function index(Request $req): Response
    {
        $uid=$this->auth->require();
        $list=$this->rma->listForUser($uid);
        return new Response($this->views->render('account/rma/index',['rows'=>$list]));
    }

    public function create(Request $req, array $vars): Response
    {
        $uid=$this->auth->require();
        $orderId=(int)$vars['orderId'];

        // fetch order with items (only user's)
        $st=$this->db->prepare("SELECT * FROM orders WHERE id=:o AND user_id=:u LIMIT 1");
        $st->execute(['o'=>$orderId,'u'=>$uid]); $order=$st->fetch();
        if(!$order) return new Response('Not found',404);

        $it=$this->db->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE order_id=:o");
        $it->execute(['o'=>$orderId]); $items=$it->fetchAll();

        return new Response($this->views->render('account/rma/create',['order'=>$order,'items'=>$items]));
    }

    public function store(Request $req): Response
    {
        $uid=$this->auth->require();

        $orderId = (int)$req->request->get('order_id');
        $reason  = trim($req->request->get('reason',''));
        $res     = $req->request->get('resolution','refund'); // refund|store_credit|exchange
        $note    = trim($req->request->get('note',''));

        // lines format: order_item_id[], product_id[], qty[], condition[]
        $lines = [];
        $oi = $req->request->all('order_item_id') ?? [];
        $pd = $req->request->all('product_id') ?? [];
        $qt = $req->request->all('qty') ?? [];
        $cn = $req->request->all('condition') ?? [];

        for ($i=0;$i<count($oi);$i++) {
            $q = (int)($qt[$i] ?? 0);
            if ($q <= 0) continue;
            $lines[] = [
                'order_item_id' => (int)$oi[$i],
                'product_id'    => (int)$pd[$i],
                'qty'           => $q,
                'condition'     => $cn[$i] ?? 'opened'
            ];
        }

        $addr = [
          'name'=>$req->request->get('name',''),
          'phone'=>$req->request->get('phone',''),
          'address'=>$req->request->get('address',''),
          'city'=>$req->request->get('city',''),
          'state'=>$req->request->get('state',''),
          'pincode'=>$req->request->get('pincode','')
        ];

        $id=$this->rma->create($orderId,$uid,$lines,$reason,$res,$note,$addr);

        // notify
        (new \App\Services\NotificationService($this->db))
            ->push($uid,'rma','Return requested',"We received your return request #$id","/account/rma/$id");

        return new Response('',302,['Location'=>"/account/rma/$id"]);
    }

    public function show(Request $req, array $vars): Response
    {
        $uid=$this->auth->require();
        $id=(int)$vars['id'];
        $rma=$this->rma->get($id); if(!$rma || (int)$rma['user_id']!==$uid) return new Response('Not found',404);
        $msgs=$this->rma->messages($id);
        return new Response($this->views->render('account/rma/show',['rma'=>$rma,'msgs'=>$msgs]));
    }

    public function message(Request $req, array $vars): Response
    {
        $uid=$this->auth->require();
        $id=(int)$vars['id']; $msg=trim($req->request->get('message','')); if($msg==='') return new Response('',302,['Location'=>"/account/rma/$id"]);
        $this->rma->addMessage($id,'user',$msg);
        return new Response('',302,['Location'=>"/account/rma/$id"]);
    }
}
