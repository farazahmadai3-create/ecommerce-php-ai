<?php

namespace App\Controllers\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AnalyticsAdminController extends AdminBaseController
{
    public function index(Request $req): Response
    {
        \App\Middlewares\AdminGate::allow($req, 'settings.manage', $this->app);

        $days = max(1, (int)$req->query->get('days', 7));

        $analytics = new \App\Services\AnalyticsService($this->db);
        $top = $analytics->topViewed($days, 20);

        // quick sparkline data: views/day (last N days)
        $series = $this->db->prepare("
          SELECT DATE(created_at) d, COUNT(*) c
          FROM product_views
          WHERE created_at >= (NOW() - INTERVAL :d DAY)
          GROUP BY DATE(created_at)
          ORDER BY d ASC
        ");
        $series->bindValue(':d', $days, \PDO::PARAM_INT);
        $series->execute();
        $chart = $series->fetchAll();

        return new Response(
          $this->views->render('admin/analytics/index', [
              'days'=>$days,
              'top'=>$top,
              'chart'=>$chart
          ])
        );
    }
}
