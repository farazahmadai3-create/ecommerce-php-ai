<?php
namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\ProductQAService;
use App\Services\AuthService;
use App\Middlewares\RateLimiter;

class QAController
{
    public function __construct(private array $app)
    {
        $this->db=$app['db'];
        $this->qa=new ProductQAService($this->db);
        $this->auth=new AuthService($this->db);
    }

    public function ask(Request $req): Response
{
    if (RateLimiter::tooManyRequests('ask',5,60)) 
        return new Response('Slow down',429);

    $pid = (int)$req->request->get('product_id');
    $q   = trim($req->request->get('question',''));
    if ($q === '') return new Response('Invalid',400);

    $uid   = $this->auth->id();
    $guest = $uid ? null : trim($req->request->get('guest_name','Guest'));

    // Save question
    $this->qa->addQuestion($pid,$uid,$guest,$q);

    // ✅ Fetch slug correctly
    $st = $this->db->prepare("SELECT slug FROM products WHERE id = :id LIMIT 1");
    $st->execute(['id' => $pid]);     // ✅ correct variable
    $row  = $st->fetch();
    $slug = $row['slug'] ?? $pid;

    // ✅ Proper redirect
    return new Response('', 302, ["Location" => "/product/$slug#qa"]);
}


    public function answer(Request $req): Response
    {
        if (RateLimiter::tooManyRequests('ans',5,60)) 
            return new Response('Slow down',429);

        $qid=(int)$req->request->get('question_id');
        $ans=trim($req->request->get('answer',''));
        if ($ans==='') return new Response('Invalid',400);

        $uid=$this->auth->id();
        $guest= $uid ? null : trim($req->request->get('guest_name','Guest'));

        $this->qa->addAnswer($qid,$uid,$guest,$ans);
        return new Response('',302,['Location'=>$_SERVER['HTTP_REFERER'] ?? '/']);
    }

    public function vote(Request $req): Response
    {
        $type=$req->request->get('type'); // q|a
        $id=(int)$req->request->get('id');
        $uid=$this->auth->id();
        $ip=$_SERVER['REMOTE_ADDR'];

        $ok=$this->qa->vote($type,$id,$uid,$ip);
        return new Response(json_encode(['success'=>$ok]),200,['Content-Type'=>'application/json']);
    }
}
