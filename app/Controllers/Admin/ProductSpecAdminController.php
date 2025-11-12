<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductSpecAdminController extends AdminBaseController
{
    public function index(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);

        $id = (int)$vars['id'];

        $p = $this->db->prepare("SELECT id,name FROM products WHERE id=:id");
        $p->execute(['id'=>$id]);
        $product = $p->fetch(); if (!$product) return new Response('Not Found',404);

        $st = $this->db->prepare("
          SELECT id, group_name, spec_key, spec_value, sort_order
          FROM product_specs WHERE product_id=:id
          ORDER BY group_name ASC, sort_order ASC, spec_key ASC
        ");
        $st->execute(['id'=>$id]);
        $rows = $st->fetchAll();

        $html = $this->views->render('admin/products/specs', [
            'product' => $product,
            'rows' => $rows
        ]);
        return new Response($html,200);
    }

    public function save(Request $req, array $vars): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);
        $id = (int)$vars['id'];

        // We receive arrays: gid[], group_name[], key[], value[], sort[]
        $keys = $req->request->all('spec_key') ?? [];
        $vals = $req->request->all('spec_value') ?? [];
        $grps = $req->request->all('group_name') ?? [];
        $sort = $req->request->all('sort_order') ?? [];
        $rowIds = $req->request->all('row_id') ?? [];
        $delIds = $req->request->all('delete') ?? []; // checkbox for delete

        // delete marked
        if (!empty($delIds)) {
            $in = implode(',', array_map('intval', $delIds));
            $this->db->exec("DELETE FROM product_specs WHERE id IN ($in) AND product_id=$id");
        }

        // upsert rows
        $count = max(count($keys), count($vals), count($grps), count($sort));
        $ins = $this->db->prepare("
          INSERT INTO product_specs (id, product_id, group_name, spec_key, spec_value, sort_order)
          VALUES (:id, :pid, :g, :k, :v, :s)
          ON DUPLICATE KEY UPDATE group_name=VALUES(group_name), spec_key=VALUES(spec_key),
                                  spec_value=VALUES(spec_value), sort_order=VALUES(sort_order)
        ");

        for ($i=0; $i<$count; $i++) {
            $k = trim($keys[$i] ?? '');
            $v = trim($vals[$i] ?? '');
            if ($k === '' && $v === '') continue;

            $ins->execute([
                'id'  => (int)($rowIds[$i] ?? 0) ?: null,
                'pid' => $id,
                'g'   => trim($grps[$i] ?? '') ?: null,
                'k'   => $k,
                'v'   => $v,
                's'   => (int)($sort[$i] ?? 0),
            ]);
        }

        $this->app['cache']->flush(); // specs affect compare/detail cache
        return new Response('',302,['Location'=>"/admin/products/$id/specs"]);
    }
}
