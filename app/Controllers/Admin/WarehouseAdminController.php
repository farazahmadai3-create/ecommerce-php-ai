<?php
namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class WarehouseAdminController extends AdminBaseController
{
    public function index(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req,'settings.manage',$this->app);
        $rows=$this->db->query("SELECT * FROM warehouses ORDER BY code")->fetchAll();
        return new Response($this->views->render('admin/warehouses/index',['rows'=>$rows]));
    }
    public function create(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req,'settings.manage',$this->app);
        return new Response($this->views->render('admin/warehouses/form',['row'=>null]));
    }
    public function store(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req,'settings.manage',$this->app);
        $d=$req->request;
        $st=$this->db->prepare("INSERT INTO warehouses(code,name,country,state,city,address,is_active) VALUES(:c,:n,:co,:s,:ci,:a,:ia)");
        $st->execute([
            'c'=>trim($d->get('code')),'n'=>trim($d->get('name')),
            'co'=>trim($d->get('country','IN')),'s'=>$d->get('state') ?: null,
            'ci'=>$d->get('city') ?: null,'a'=>$d->get('address') ?: null,
            'ia'=>(int)$d->get('is_active',1)
        ]);
        return new Response('',302,['Location'=>'/admin/warehouses']);
    }
    public function edit(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'settings.manage',$this->app);
        $id=(int)$vars['id'];
        $st=$this->db->prepare("SELECT * FROM warehouses WHERE id=:id"); $st->execute(['id'=>$id]);
        $row=$st->fetch() ?: null;
        return new Response($this->views->render('admin/warehouses/form',['row'=>$row]));
    }
    public function update(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'settings.manage',$this->app);
        $id=(int)$vars['id']; $d=$req->request;
        $st=$this->db->prepare("UPDATE warehouses SET code=:c,name=:n,country=:co,state=:s,city=:ci,address=:a,is_active=:ia WHERE id=:id");
        $st->execute([
            'id'=>$id,'c'=>trim($d->get('code')),'n'=>trim($d->get('name')),
            'co'=>trim($d->get('country','IN')),'s'=>$d->get('state') ?: null,
            'ci'=>$d->get('city') ?: null,'a'=>$d->get('address') ?: null,'ia'=>(int)$d->get('is_active',1)
        ]);
        return new Response('',302,['Location'=>'/admin/warehouses']);
    }
}
