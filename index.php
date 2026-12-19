<?php
include 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$msg = "";

if (isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    $msg = "Product added to your cart!";
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search !== '') {
    $like = "%" . $search . "%";
    $stmt = $conn->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.name LIKE ? OR c.name LIKE ? ORDER BY p.id DESC");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
}

$cart_count = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MobileStore - Online Mobile Shopping</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">Mobile<span>Store</span></div>
    <div class="nav-links">
        <a href="index.php" class="active">Shop</a>
        <a href="cart.php">Cart <span class="cart-count"><?php echo $cart_count; ?></span></a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="color: #94a3b8; font-size: 0.9rem; padding: 0 0.5rem;">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary btn-sm">Login</a>
        <?php endif; ?>
    </div>
</nav>

<section class="hero">
    <div class="hero-content">
        <h1>Find Your Next Smartphone</h1>
        <p>Browse the latest mobile phones from top brands with fast and reliable checkout.</p>
        <form method="GET" action="index.php" class="search-bar">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by phone name or brand...">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search !== ''): ?>
                <a href="index.php" class="btn btn-warning">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <h2 class="page-title">
        <?php echo $search !== '' ? 'Search Results for "' . htmlspecialchars($search) . '"' : 'Featured Mobiles'; ?>
    </h2>

    <div class="product-grid">
        <?php if ($products->num_rows > 0): ?>
            <?php while ($prod = $products->fetch_assoc()): ?>
                <div class="product-card">
                    <div class="product-img-wrap">
                        <?php if ($prod['image']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($prod['image']); ?>" alt="<?php echo htmlspecialchars($prod['name']); ?>">
                        <?php else: ?>
                            <span class="no-image">No Image</span>
                        <?php endif; ?>
                    </div>

                    <div class="product-info">
                        <div class="product-category"><?php echo htmlspecialchars($prod['category_name']); ?></div>
                        <div class="product-title"><?php echo htmlspecialchars($prod['name']); ?></div>
                        <div class="product-desc"><?php echo htmlspecialchars($prod['description']); ?></div>

                        <div class="product-footer">
                            <div class="product-price">$<?php echo number_format($prod['price'], 2); ?></div>
                            <form method="POST" action="">
                                <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card no-results">
                <p>No mobile phones found matching your search.</p>
                <a href="index.php" class="btn btn-primary">View All Mobiles</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> MobileStore. All rights reserved.
</footer>

</body>
</html>