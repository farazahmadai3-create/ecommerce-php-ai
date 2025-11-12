<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleAdminController extends AdminBaseController
{
    public function index(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'user.manage', $this->app);

        $roles = $this->db->query("SELECT id,name FROM roles ORDER BY id")->fetchAll();
        $html = $this->views->render('admin/roles/index',['roles'=>$roles]);
        return new Response($html,200);
    }

    public function edit(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'user.manage', $this->app);

        $id = (int)$vars['id'];
        $r = $this->db->prepare("SELECT id,name FROM roles WHERE id=:id");
        $r->execute(['id'=>$id]);
        $role = $r->fetch();

        $perms = $this->db->query("SELECT id,name FROM permissions ORDER BY name")->fetchAll();

        $rp = $this->db->prepare("SELECT permission_id FROM role_permissions WHERE role_id=:id");
        $rp->execute(['id'=>$id]);
        $existing = array_column($rp->fetchAll(), 'permission_id');

        $html = $this->views->render('admin/roles/edit',[
            'role'=>$role,'perms'=>$perms,'existing'=>$existing
        ]);
        return new Response($html,200);
    }

    public function update(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'user.manage', $this->app);

        $id = (int)$vars['id'];
        $selected = $req->request->all('perms') ?? [];

        $this->db->prepare("DELETE FROM role_permissions WHERE role_id=:id")->execute(['id'=>$id]);

        $ins = $this->db->prepare("INSERT INTO role_permissions(role_id,permission_id) VALUES (:r,:p)");
        foreach ($selected as $pid) {
            $ins->execute(['r'=>$id,'p'=>$pid]);
        }

        return new Response('',302,['Location'=>"/admin/roles/$id"]);
    }
}
