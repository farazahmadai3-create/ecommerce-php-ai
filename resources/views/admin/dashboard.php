 <?php $this->layout('layouts/admin', ['title' => 'Dashboard']) ?>

<h1>Admin Dashboard</h1>

<p>Welcome, <?= htmlspecialchars($_SESSION['auth']['name']) ?> 👋</p>

<ul style="margin-top:20px;">
    <li><a href="/admin/products">Manage Products</a></li>
    <li><a href="/admin/categories">Manage Categories</a></li>
    <li><a href="/admin/orders">Manage Orders</a></li>
</ul>

