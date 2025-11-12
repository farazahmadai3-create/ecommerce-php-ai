<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\TicketService;
use App\Middlewares\AdminGate;

class SupportAdminController extends AdminBaseController
{
    public function index(Request $req): Response
    {
        AdminGate::allow($req,'user.manage',$this->app); // managers can also manage, optional

        $tickets = (new TicketService($this->db))->listTickets();

        return new Response(
            $this->views->render('admin/support/index',['tickets'=>$tickets])
        );
    }

    public function show(Request $req, array $vars): Response
    {
        AdminGate::allow($req,'user.manage',$this->app);

        $id = (int)$vars['id'];
        $ts = new TicketService($this->db);

        $ticket = $ts->getTicket($id);
        if (!$ticket) return new Response('Not found',404);

        $messages = $ts->getMessages($id);

        return new Response(
            $this->views->render('admin/support/show',[
                'ticket'=>$ticket,
                'messages'=>$messages
            ])
        );
    }

    public function reply(Request $req, array $vars): Response
    {
        AdminGate::allow($req,'user.manage',$this->app);

        $id = (int)$vars['id'];
        $reply = trim($req->request->get('message',''));

        if ($reply!=='') {
            $ts = new TicketService($this->db);
            $ts->addMessage($id, 'admin', $reply);
        }

        return new Response('',302,['Location'=>"/admin/support/$id"]);
    }

    public function close(Request $req, array $vars): Response
    {
        AdminGate::allow($req,'user.manage',$this->app);

        $id = (int)$vars['id'];
        (new TicketService($this->db))->close($id);

        return new Response('',302,['Location'=>"/admin/support"]);
    }
}
