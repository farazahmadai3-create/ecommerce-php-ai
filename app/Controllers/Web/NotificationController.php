<?php
namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\NotificationService;
use App\Services\AuthService;

class NotificationController
{
    public function __construct(private array $app)
    {
        $this->db=$app['db'];
        $this->view=$app['views'];
        $this->auth=new AuthService($this->db);
        $this->noti=new NotificationService($this->db);
    }

    public function index(Request $req): Response
    {
        $uid=$this->auth->require();
        $page=(int)$req->query->get('page',1);

        [$rows,$total]=$this->noti->all($uid,$page,20);

        $html=$this->view->render('notifications/index',[
            'rows'=>$rows,'total'=>$total,'page'=>$page
        ]);
        return new Response($html,200);
    }

    public function markAll(Request $req): Response
    {
        $uid=$this->auth->require();
        $this->noti->markAllRead($uid);
        return new Response('',302,['Location'=>'/notifications']);
    }

    public function markOne(Request $req): Response
    {
        $uid=$this->auth->require();
        $id=(int)$req->request->get('id');
        $this->noti->markRead($id,$uid);
        return new Response('ok',200);
    }
}
