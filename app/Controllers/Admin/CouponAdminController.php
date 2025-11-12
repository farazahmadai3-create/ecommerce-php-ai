<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CouponAdminController extends AdminBaseController
{
    public function index(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);

        $rows = $this->db->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();
        return new Response($this->views->render('admin/coupons/index', ['rows'=>$rows]));
    }

    public function create(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);
        return new Response($this->views->render('admin/coupons/form', ['row'=>null]));
    }

    public function store(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);

        $d = $req->request;
        $st = $this->db->prepare("
          INSERT INTO coupons (code,type,value,min_subtotal,max_discount,usage_limit,per_user_limit,starts_at,ends_at,active)
          VALUES (:code,:type,:value,:min,:maxd,:ul,:pul,:start,:end,:active)
        ");
        $st->execute([
          'code'=>strtoupper(trim($d->get('code'))),
          'type'=>$d->get('type'),
          'value'=>(float)$d->get('value'),
          'min'=>(float)$d->get('min_subtotal',0),
          'maxd'=>$d->get('max_discount') !== '' ? (float)$d->get('max_discount') : null,
          'ul'=>$d->get('usage_limit') !== '' ? (int)$d->get('usage_limit') : null,
          'pul'=>$d->get('per_user_limit') !== '' ? (int)$d->get('per_user_limit') : null,
          'start'=>$d->get('starts_at') ?: null,
          'end'=>$d->get('ends_at') ?: null,
          'active'=>(int)$d->get('active',1),
        ]);

        $this->app['cache']->flush();
        return new Response('', 302, ['Location'=>'/admin/coupons']);
    }

    public function edit(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);

        $id=(int)$vars['id'];
        $st=$this->db->prepare("SELECT * FROM coupons WHERE id=:id"); $st->execute(['id'=>$id]);
        $row=$st->fetch(); if(!$row) return new Response('Not found',404);

        return new Response($this->views->render('admin/coupons/form',['row'=>$row]));
    }

    public function update(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);

        $id=(int)$vars['id']; $d=$req->request;
        $up=$this->db->prepare("
          UPDATE coupons SET code=:code,type=:type,value=:value,min_subtotal=:min,max_discount=:maxd,
                             usage_limit=:ul,per_user_limit=:pul,starts_at=:start,ends_at=:end,active=:active
          WHERE id=:id
        ");
        $up->execute([
          'id'=>$id,
          'code'=>strtoupper(trim($d->get('code'))),
          'type'=>$d->get('type'),
          'value'=>(float)$d->get('value'),
          'min'=>(float)$d->get('min_subtotal',0),
          'maxd'=>$d->get('max_discount') !== '' ? (float)$d->get('max_discount') : null,
          'ul'=>$d->get('usage_limit') !== '' ? (int)$d->get('usage_limit') : null,
          'pul'=>$d->get('per_user_limit') !== '' ? (int)$d->get('per_user_limit') : null,
          'start'=>$d->get('starts_at') ?: null,
          'end'=>$d->get('ends_at') ?: null,
          'active'=>(int)$d->get('active',1),
        ]);

        $this->app['cache']->flush();
        return new Response('', 302, ['Location'=>'/admin/coupons']);
    }

    public function destroy(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);

        $id=(int)$vars['id'];
        $this->db->prepare("DELETE FROM coupons WHERE id=:id")->execute(['id'=>$id]);
        $this->app['cache']->flush();
        return new Response('', 302, ['Location'=>'/admin/coupons']);
    }
}
