<?php
include '../db.php';

// Protect this page: only logged-in admins can view it
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Count total categories, products, and orders
$cat_count = $conn->query("SELECT COUNT(*) AS total FROM categories")->fetch_assoc()['total'];
$prod_count = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch_assoc()['total'];
$order_count = $conn->query("SELECT COUNT(*) AS total FROM orders")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Mobile Store</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<nav class="navbar admin-navbar">
    <div class="logo">MobileStore Admin</div>
    <div class="nav-links">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="categories.php">Categories</a>
        <a href="products.php">Products</a>
        <a href="orders.php">Orders</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="container">
    <h2 class="admin-title">Welcome, <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span></h2>

    <div class="stats-grid admin-stats">
        <div class="stat-card">
            <h3>Total Categories</h3>
            <p><?php echo $cat_count; ?></p>
        </div>
        <div class="stat-card">
            <h3>Total Products</h3>
            <p><?php echo $prod_count; ?></p>
        </div>
        <div class="stat-card">
            <h3>Total Orders</h3>
            <p><?php echo $order_count; ?></p>
        </div>
    </div>

    <div class="card admin-card">
        <h3 style="margin-bottom: 1rem;">Quick Management</h3>
        <div class="quick-actions">
            <a href="categories.php" class="btn btn-primary">Manage Categories</a>
            <a href="products.php" class="btn btn-primary">Manage Products</a>
            <a href="orders.php" class="btn btn-primary">Manage Orders</a>
        </div>
    </div>
</div>

</body>
</html>