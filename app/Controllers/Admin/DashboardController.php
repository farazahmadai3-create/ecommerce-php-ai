<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class DashboardController extends AdminBaseController
{
    public function index(Request $req): Response
    {
        $html = $this->views->render('admin/dashboard', []);
        return new Response($html, 200);
    }
}

