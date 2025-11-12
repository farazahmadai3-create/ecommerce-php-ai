<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CurrencyController
{
    public function __construct(private array $app)
    {
        $this->db = $app['db'];
    }

    public function set(Request $req): Response
    {
        $code = strtoupper(trim($req->request->get('currency','INR')));
        $st = $this->db->prepare("SELECT code FROM currencies WHERE code=:c AND active=1");
        $st->execute(['c'=>$code]);
        if ($st->fetch()) {
            $_SESSION['currency'] = $code;
        }
        return new Response('',302,['Location'=>$req->headers->get('referer','/')]);
    }
}
