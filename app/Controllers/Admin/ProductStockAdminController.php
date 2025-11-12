<?php
namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductStockAdminController extends AdminBaseController
{
    public function index(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);
        $pid=(int)$vars['id'];
        $p=$this->db->prepare("SELECT id,name FROM products WHERE id=:id"); $p->execute(['id'=>$pid]); $prod=$p->fetch();

        $rows=$this->db->prepare("
            SELECT ps.*, w.code, w.name FROM product_stocks ps
            JOIN warehouses w ON w.id=ps.warehouse_id
            WHERE ps.product_id=:p ORDER BY w.code
        "); $rows->execute(['p'=>$pid]); $stocks=$rows->fetchAll();

        $wh=$this->db->query("SELECT id,code,name FROM warehouses WHERE is_active=1 ORDER BY code")->fetchAll();

        return new Response($this->views->render('admin/products/stock',[
            'product'=>$prod,'stocks'=>$stocks,'warehouses'=>$wh
        ]));
    }

    public function add(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);
        (new \App\Services\StockService($this->db))
            ->add((int)$vars['id'], (int)$req->request->get('warehouse_id'), (int)$req->request->get('qty'), 'manual', null, 'admin add');
        return new Response('',302,['Location'=>"/admin/products/{$vars['id']}/stock"]);
    }

    public function out(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);
        (new \App\Services\StockService($this->db))
            ->deduct((int)$vars['id'], (int)$req->request->get('warehouse_id'), (int)$req->request->get('qty'), 'manual', null, 'admin deduct');
        return new Response('',302,['Location'=>"/admin/products/{$vars['id']}/stock"]);
    }

    public function transfer(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);
        $svc=new \App\Services\StockService($this->db);
        $svc->transfer((int)$vars['id'],
            (int)$req->request->get('from_warehouse'),
            (int)$req->request->get('to_warehouse'),
            (int)$req->request->get('qty'),
            'admin transfer'
        );
        return new Response('',302,['Location'=>"/admin/products/{$vars['id']}/stock"]);
    }
}
