<?php
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit();
}

$cart_items = [];
$total = 0;
$ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
$res = $conn->query("SELECT * FROM products WHERE id IN ($ids)");
while ($row = $res->fetch_assoc()) {
    $qty = $_SESSION['cart'][$row['id']];
    $subtotal = $row['price'] * $qty;
    $total += $subtotal;
    $row['qty'] = $qty;
    $cart_items[] = $row;
}

$order_placed = false;
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = trim($_POST['customer_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $user_id = $_SESSION['user_id'];

    if ($customer_name == "" || $phone == "" || $address == "") {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO orders (user_id, customer_name, address, phone, total_amount) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isssd", $user_id, $customer_name, $address, $phone, $total);

        if ($stmt->execute()) {
            $order_id = $stmt->insert_id;

            $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($cart_items as $item) {
                $item_stmt->bind_param("iiid", $order_id, $item['id'], $item['qty'], $item['price']);
                $item_stmt->execute();
            }
            $item_stmt->close();

            $_SESSION['cart'] = [];
            $order_placed = true;
        } else {
            $error = "Failed to place order. Please try again.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - MobileStore</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">Mobile<span>Store</span></div>
    <div class="nav-links">
        <a href="index.php">Shop</a>
        <a href="cart.php">Cart</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="container" style="max-width: 720px;">
    <h2 class="page-title">Checkout</h2>

    <?php if ($order_placed): ?>
        <div class="card" style="text-align: center; padding: 2.5rem;">
            <div class="alert alert-success">
                Your order has been placed successfully! Thank you for shopping with MobileStore.
            </div>
            <a href="index.php" class="btn btn-primary">Back to Shop</a>
        </div>
    <?php else: ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card">
            <h3 style="margin-bottom: 0.75rem;">Order Summary</h3>
            <p style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">
                Total Payable: $<?php echo number_format($total, 2); ?>
            </p>
        </div>

        <div class="card">
            <h3 style="margin-bottom: 1.25rem;">Shipping Details</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="customer_name" required value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" required placeholder="e.g., 0300-1234567">
                </div>
                <div class="form-group">
                    <label>Delivery Address</label>
                    <textarea name="address" rows="3" required placeholder="Enter your full street address and city"></textarea>
                </div>
                <button type="submit" class="btn btn-success btn-block">Place Order</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> MobileStore. All rights reserved.
</footer>

</body>
</html>