<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\ReviewService;

class ReviewAdminController extends AdminBaseController
{
    public function index(Request $req): Response
    {
        $status = (string)$req->query->get('status','pending');
        $page = max(1,(int)$req->query->get('page',1));
        $limit= 20; $offset=($page-1)*$limit;

        $where='1=1'; $bind=[];
        if ($status!=='') { $where.=' AND r.status=:s'; $bind[':s']=$status; }

        $cnt = $this->db->prepare("SELECT COUNT(*) c FROM reviews r WHERE $where");
        foreach ($bind as $k=>$v) $cnt->bindValue($k,$v);
        $cnt->execute(); $total=(int)$cnt->fetch()['c']; $pages=max(1,(int)ceil($total/$limit)); $page=min($page,$pages); $offset=($page-1)*$limit;

        $sql = "
          SELECT r.id, r.product_id, r.rating, r.body, r.status, r.created_at, p.name AS product_name,
                 COALESCE(u.name, r.name) AS reviewer, COALESCE(u.email, r.email) AS email
          FROM reviews r
          LEFT JOIN users u ON u.id=r.user_id
          LEFT JOIN products p ON p.id=r.product_id
          WHERE $where
          ORDER BY r.id DESC
          LIMIT :lim OFFSET :off
        ";
        $st = $this->db->prepare($sql);
        foreach ($bind as $k=>$v) $st->bindValue($k,$v);
        $st->bindValue(':lim',$limit,\PDO::PARAM_INT);
        $st->bindValue(':off',$offset,\PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll();

        $html = $this->views->render('admin/reviews/index', [
            'rows'=>$rows,'status'=>$status,'page'=>$page,'pages'=>$pages,'total'=>$total
        ]);
        return new Response($html, 200);
    }

    public function approve(Request $req, array $vars): Response
    {
        $id=(int)$vars['id'];
        $row = $this->fetch($id); if (!$row) return new Response('Not found',404);

        $this->db->prepare("UPDATE reviews SET status='approved', updated_at=NOW() WHERE id=:id")->execute(['id'=>$id]);
        (new ReviewService($this->db))->recalcProduct((int)$row['product_id']);
        $GLOBALS['app']['cache']->flush();

        return new Response('',302,['Location'=>'/admin/reviews?status=pending']);
    }

    public function reject(Request $req, array $vars): Response
    {
        $id=(int)$vars['id'];
        $row = $this->fetch($id); if (!$row) return new Response('Not found',404);

        $this->db->prepare("UPDATE reviews SET status='rejected', updated_at=NOW() WHERE id=:id")->execute(['id'=>$id]);
        (new ReviewService($this->db))->recalcProduct((int)$row['product_id']);
        $GLOBALS['app']['cache']->flush();

        return new Response('',302,['Location'=>'/admin/reviews?status=pending']);
    }

    public function destroy(Request $req, array $vars): Response
    {
        $id=(int)$vars['id'];
        $row = $this->fetch($id); if (!$row) return new Response('Not found',404);

        $this->db->prepare("DELETE FROM reviews WHERE id=:id")->execute(['id'=>$id]);
        (new ReviewService($this->db))->recalcProduct((int)$row['product_id']);
        $GLOBALS['app']['cache']->flush();

        return new Response('',302,['Location'=>'/admin/reviews']);
    }

    private function fetch(int $id): ?array {
        $st=$this->db->prepare("SELECT id,product_id FROM reviews WHERE id=:id LIMIT 1");
        $st->execute(['id'=>$id]);
        $r=$st->fetch();
        return $r ?: null;
    }
}
