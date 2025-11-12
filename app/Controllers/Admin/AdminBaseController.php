<?php

namespace App\Controllers\Admin;

use App\Middlewares\AdminOnly;

class AdminBaseController
{
    protected $app;
    protected $db;
    protected $views;

    public function __construct(array $app)
    {
        AdminOnly::check(); // protect entire admin area

        $this->app   = $app;
        $this->db    = $app['db'];
        $this->views = $app['views'];
    }
}
