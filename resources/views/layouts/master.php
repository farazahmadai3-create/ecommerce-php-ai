 <!doctype html>
<html lang="en">
<head>
    <?php
// Default meta
$meta_title = $meta['title'] ?? ($title ?? 'Store');
$meta_desc  = $meta['desc']  ?? 'Buy top quality products at best prices.';
$meta_img   = $meta['img']   ?? ($_ENV['APP_URL'] . '/assets/img/default-og.jpg');
$canonical  = $meta['canonical'] ?? ($_ENV['APP_URL'] . $_SERVER['REQUEST_URI']);
?>
<meta name="description" content="<?= $this->e($meta_desc) ?>">
<link rel="canonical" href="<?= $this->e($canonical) ?>">

<!-- OpenGraph -->
<meta property="og:title" content="<?= $this->e($meta_title) ?>">
<meta property="og:description" content="<?= $this->e($meta_desc) ?>">
<meta property="og:image" content="<?= $this->e($meta_img) ?>">
<meta property="og:url" content="<?= $this->e($canonical) ?>">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= $this->e($meta_title) ?>">
<meta name="twitter:description" content="<?= $this->e($meta_desc) ?>">
<meta name="twitter:image" content="<?= $this->e($meta_img) ?>">

    <meta charset="utf-8">
    <title><?= $this->e($title ?? 'Ecommerce') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if (!empty($_ENV['STRIPE_KEY'])): ?>
<script>
    window.STRIPE_PUBLIC_KEY = "<?= $_ENV['STRIPE_KEY'] ?>";
</script>
<script src="https://js.stripe.com/v3/"></script>
<?php endif; ?>

<script src="/assets/js/payment.js"></script>


    <link href="/assets/css/app.css" rel="stylesheet">
    

    <style>
        /* Simple production-safe layout */
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto;
            background: #fafafa;
            color: #222;
        }
        header {
            background: #fff;
            padding: 16px 32px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
        }
        header a {
            color: #000;
            text-decoration: none;
            font-weight: 600;
        }
        .container {
            width: 100%;
            max-width: 1180px;
            margin: 0 auto;
            padding: 24px;
        }
    </style>
</head>

<body>


<header>
    <a href="/">Ecommerce</a>
    <nav>
        <a href="/products" style="margin-right:20px;">Products</a>
        <a href="/cart">Cart</a>
        <a href="/checkout" style="margin-left:20px;">Checkout</a>

    </nav>
  <?php
// Views me DB/service mat banayo. Controller se aayega; warna 0.
$count = isset($notifCount) ? (int)$notifCount : 0;
?>

<a href="/notifications" style="position:relative;">
  <img src="/assets/icons/bell.svg" style="width:20px;">
  <?php if($count>0): ?>
    <span style="
      position:absolute;
      top:-6px; right:-6px;
      background:#e00;
      color:#fff;
      font-size:11px;
      padding:2px 5px;
      border-radius:50%;
    "><?= $count ?></span>
  <?php endif; ?>
</a>

</header>

<main class="container">
    <?= $this->section('content') ?>
</main>

</body>
</html>

