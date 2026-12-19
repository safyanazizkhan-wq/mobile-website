<?php
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$msg = "";

// Handle Dispatch Order
if (isset($_GET['dispatch'])) {
    $id = intval($_GET['dispatch']);
    $stmt = $conn->prepare("UPDATE orders SET status = 'Dispatched' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $msg = "Order #$id marked as Dispatched.";
    }
    $stmt->close();
}

// Handle Delete Order
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $msg = "Order #$id deleted successfully.";
    }
    $stmt->close();
}

$orders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Mobile Store</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<nav class="navbar admin-navbar">
    <div class="logo">MobileStore Admin</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="categories.php">Categories</a>
        <a href="products.php">Products</a>
        <a href="orders.php" class="active">Orders</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="container">
    <h2 class="admin-title">Order Management</h2>

    <div class="card admin-card">
        <?php if ($msg): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Phone & Address</th>
                        <th>Items Ordered</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders->num_rows > 0): ?>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                            <?php
                            // Fetch items for this specific order
                            $oid = $order['id'];
                            $items_res = $conn->query("SELECT oi.quantity, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = $oid");
                            ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($order['phone']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($order['address']); ?></small>
                                </td>
                                <td>
                                    <?php while ($item = $items_res->fetch_assoc()): ?>
                                        <div><?php echo htmlspecialchars($item['name']); ?> (x<?php echo $item['quantity']; ?>)</div>
                                    <?php endwhile; ?>
                                </td>
                                <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                <td>
                                    <span class="badge <?php echo $order['status'] == 'Dispatched' ? 'badge-dispatched' : 'badge-pending'; ?>">
                                        <?php echo htmlspecialchars($order['status']); ?>
                                    </span>
                                </td>
                                <td class="admin-actions">
                                    <?php if ($order['status'] != 'Dispatched'): ?>
                                        <a href="orders.php?dispatch=<?php echo $order['id']; ?>" class="btn btn-success btn-sm">Dispatch</a>
                                    <?php endif; ?>
                                    <a href="orders.php?delete=<?php echo $order['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this order?');">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7">No orders placed yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>