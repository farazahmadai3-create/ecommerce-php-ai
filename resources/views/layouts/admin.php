 <!doctype html>
<html lang="en">
<head>
    <?php
// SAFE product variable guard
$product = $product ?? [];
?>
    <?php
    // Safe default meta for admin pages
    $meta = [
        'title' => $title ?? 'Admin Panel',
        'desc'  => 'Admin dashboard',
        'img'   => $_ENV['APP_URL'] . '/assets/img/default-og.jpg',
        'canonical' => $_ENV['APP_URL'] . $_SERVER['REQUEST_URI']
    ];
    ?>

    <meta charset="utf-8">
    <title><?= $this->e($title) ?> | Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="/assets/css/admin.css" rel="stylesheet">
</head>
<body style="font-family:system-ui; margin:0;">

<header style="background:#111; color:#fff; padding:16px;">
    <h2 style="margin:0;">Admin Panel</h2>
    <a href="/admin" style="color:#fff; margin-right:20px;">Dashboard</a>
    <a href="/admin/products" style="color:#fff; margin-right:20px;">Products</a>
    <a href="/admin/categories" style="color:#fff;">Categories</a>
</header>

<main style="padding:24px;">
    <?= $this->section('content') ?>
</main>

</body>
</html>

