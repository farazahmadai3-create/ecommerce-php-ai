<?php
namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class QAAdminController extends AdminBaseController
{
    public function questions(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);

        $rows=$this->db->query("
          SELECT q.*, p.name AS product_name
          FROM product_questions q
          JOIN products p ON p.id=q.product_id
          ORDER BY q.created_at DESC
        ")->fetchAll();

        return new Response($this->views->render('admin/qna/questions',['rows'=>$rows]));
    }

    public function approveQuestion(Request $req): Response
    {
        $id=(int)$req->request->get('id');
        $this->db->prepare("UPDATE product_questions SET approved=1 WHERE id=:id")->execute(['id'=>$id]);
        return new Response('',302,['Location'=>'/admin/qna/questions']);
    }

    public function deleteQuestion(Request $req): Response
    {
        $id=(int)$req->request->get('id');
        $this->db->prepare("DELETE FROM product_questions WHERE id=:id")->execute(['id'=>$id]);
        return new Response('',302,['Location'=>'/admin/qna/questions']);
    }

    public function answers(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req,'product.edit',$this->app);

        $rows=$this->db->query("
          SELECT a.*, q.question, p.name AS product_name
          FROM product_answers a
          JOIN product_questions q ON q.id=a.question_id
          JOIN products p ON p.id=q.product_id
          ORDER BY a.created_at DESC
        ")->fetchAll();

        return new Response($this->views->render('admin/qna/answers',['rows'=>$rows]));
    }

    public function approveAnswer(Request $req): Response
    {
        $id=(int)$req->request->get('id');
        $this->db->prepare("UPDATE product_answers SET approved=1 WHERE id=:id")->execute(['id'=>$id]);
        return new Response('',302,['Location'=>'/admin/qna/answers']);
    }

    public function deleteAnswer(Request $req): Response
    {
        $id=(int)$req->request->get('id');
        $this->db->prepare("DELETE FROM product_answers WHERE id=:id")->execute(['id'=>$id]);
        return new Response('',302,['Location'=>'/admin/qna/answers']);
    }
}
