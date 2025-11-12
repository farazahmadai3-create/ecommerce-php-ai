<?php

namespace App\Controllers\SEO;

use Symfony\Component\HttpFoundation\Response;

class SitemapController
{
    private \PDO $db;

    public function __construct($app)
    {
        $this->db = $app['db'];
    }

    public function index(): Response
    {
        $base = $_ENV['APP_URL'];

        // products
        $prod = $this->db->query("
            SELECT slug, UNIX_TIMESTAMP(updated_at) AS u
            FROM products
        ")->fetchAll();

        // categories
        $cats = $this->db->query("
            SELECT id, name, slug, UNIX_TIMESTAMP(updated_at) AS u
            FROM categories
        ")->fetchAll();

        ob_start();
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?= $base ?>/</loc>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>

  <?php foreach ($cats as $c): ?>
  <url>
    <loc><?= $base ?>/category/<?= htmlspecialchars($c['slug']) ?></loc>
    <lastmod><?= date('c', $c['u']) ?></lastmod>
    <changefreq>weekly</changefreq>
  </url>
  <?php endforeach; ?>

  <?php foreach ($prod as $p): ?>
  <url>
    <loc><?= $base ?>/product/<?= htmlspecialchars($p['slug']) ?></loc>
    <lastmod><?= date('c', $p['u']) ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.9</priority>
  </url>
  <?php endforeach; ?>
</urlset>
<?php

        $xml = ob_get_clean();
        return new Response($xml, 200, ['Content-Type'=>'application/xml']);
    }
}
