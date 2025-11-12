<?php
namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class RecoverCartController
{
    public function __construct(private array $app)
    {
        $this->db=$app['db'];
        $this->cart=new \App\Services\CartService($this->db);
    }

    public function recover(Request $req, array $vars): Response
    {
        $token=$vars['token'];

        $st=$this->db->prepare("SELECT * FROM abandoned_carts WHERE recovery_token=:t LIMIT 1");
        $st->execute(['t'=>$token]);
        $row=$st->fetch();

        if(!$row) return new Response("Invalid link",404);

        // restore cart
        $items=json_decode($row['cart_data'],true);
        $this->cart->clear();
        foreach ($items as $i) {
            $this->cart->add($i['product_id'], $i['qty']);
        }

        // mark recovered
        $upd=$this->db->prepare("UPDATE abandoned_carts SET recovered=1 WHERE id=:id");
        $upd->execute(['id'=>$row['id']]);

        return new Response('',302,['Location'=>'/checkout']);
    }
}
