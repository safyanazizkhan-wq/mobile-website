<?php
include 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['remove'])) {
    $id = intval($_GET['remove']);
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit();
}

$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
    $res = $conn->query("SELECT * FROM products WHERE id IN ($ids)");
    while ($row = $res->fetch_assoc()) {
        $qty = $_SESSION['cart'][$row['id']];
        $subtotal = $row['price'] * $qty;
        $total += $subtotal;
        $row['qty'] = $qty;
        $row['subtotal'] = $subtotal;
        $cart_items[] = $row;
    }
}

$cart_count = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - MobileStore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">Mobile<span>Store</span></div>
    <div class="nav-links">
        <a href="index.php">Shop</a>
        <a href="cart.php" class="active">Cart <span class="cart-count"><?php echo $cart_count; ?></span></a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="color: #94a3b8; font-size: 0.9rem; padding: 0 0.5rem;">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary btn-sm">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <h2 class="page-title">Your Shopping Cart</h2>

    <div class="card cart-card">
        <?php if (count($cart_items) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['qty']; ?></td>
                                <td><strong>$<?php echo number_format($item['subtotal'], 2); ?></strong></td>
                                <td>
                                    <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-summary">
                <div>
                    <span class="cart-total-label">Grand Total</span>
                    <h3 class="cart-total">$<?php echo number_format($total, 2); ?></h3>
                </div>
                <div class="cart-actions">
                    <a href="index.php" class="btn btn-outline">Continue Shopping</a>
                    <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <p>Your shopping cart is currently empty.</p>
                <a href="index.php" class="btn btn-primary">Browse Mobiles</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> MobileStore. All rights reserved.
</footer>

</body>
</html>