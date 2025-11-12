<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\TicketService;

class ContactController
{
    public function __construct(private array $app)
    {
        $this->db = $app['db'];
        $this->views = $app['views'];
        $this->auth = new \App\Services\AuthService($this->db);
        $this->tickets = new TicketService($this->db);
    }

    public function form(Request $req): Response
    {
        return new Response($this->views->render('contact/form'));
    }

    public function submit(Request $req): Response
    {
        if (\App\Middlewares\RateLimiter::tooManyRequests('contact-form', 5, 60)) {
            return new Response('',302,['Location'=>'/contact?error=rate']);
        }

        $name = trim($req->request->get('name',''));
        $email = trim($req->request->get('email',''));
        $subject = trim($req->request->get('subject',''));
        $msg = trim($req->request->get('message',''));

        if ($name==='' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject==='' || $msg==='') {
            return new Response('',302,['Location'=>'/contact?error=invalid']);
        }

        $uid = $this->auth->id();
        $this->tickets->createTicket($uid, $name, $email, $subject, $msg);

        return new Response('',302,['Location'=>'/contact?sent=1']);
    }
}
