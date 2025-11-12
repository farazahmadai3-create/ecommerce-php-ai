<?php
namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\MailQueue;

class MailQueueAdminController extends AdminBaseController
{
    public function process(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);
        $count = (new MailQueue($this->db))->process(50);
        return new Response("Processed $count emails", 200);
    }
}
