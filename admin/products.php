<?php
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$msg = "";
$error = "";
$edit_product = null;

// Handle Delete Product
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $msg = "Product deleted successfully.";
    } else {
        $error = "Could not delete product.";
    }
    $stmt->close();
}

// Handle Edit Click
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Handle Add or Update Product
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = intval($_POST['id']);
    $category_id = intval($_POST['category_id']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    $existing_image = $_POST['existing_image'] ?? '';

    $image_name = $existing_image;

    // Handle Image Upload if a new file was selected
    if (!empty($_FILES['image']['name'])) {
        $image_name = time() . "_" . basename($_FILES['image']['name']);
        $target_path = "../uploads/" . $image_name;
        move_uploaded_file($_FILES['image']['tmp_name'], $target_path);
    }

    if ($id > 0) {
        // Update Product
        $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, price=?, description=?, image=? WHERE id=?");
        $stmt->bind_param("isdssi", $category_id, $name, $price, $description, $image_name, $id);
        if ($stmt->execute()) {
            $msg = "Product updated successfully.";
            $edit_product = null;
        } else {
            $error = "Failed to update product.";
        }
        $stmt->close();
    } else {
        // Add Product
        $stmt = $conn->prepare("INSERT INTO products (category_id, name, price, description, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isdss", $category_id, $name, $price, $description, $image_name);
        if ($stmt->execute()) {
            $msg = "Product added successfully.";
        } else {
            $error = "Failed to add product.";
        }
        $stmt->close();
    }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$products = $conn->query("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Mobile Store</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<nav class="navbar admin-navbar">
    <div class="logo">MobileStore Admin</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="categories.php">Categories</a>
        <a href="products.php" class="active">Products</a>
        <a href="orders.php">Orders</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="container">
    <h2 class="admin-title">Product Management</h2>

    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Add / Update Form -->
    <div class="card admin-card">
        <h3 style="margin-bottom: 1rem;"><?php echo $edit_product ? 'Update Product' : 'Add New Mobile Product'; ?></h3>
        <form method="POST" action="products.php" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $edit_product['id'] ?? 0; ?>">
            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($edit_product['image'] ?? ''); ?>">

            <div class="form-group">
                <label>Category</label>
                <select name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo (isset($edit_product['category_id']) && $edit_product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="name" required value="<?php echo htmlspecialchars($edit_product['name'] ?? ''); ?>" placeholder="e.g., iPhone 15 Pro">
            </div>

            <div class="form-group">
                <label>Price ($)</label>
                <input type="number" step="0.01" name="price" required value="<?php echo htmlspecialchars($edit_product['price'] ?? ''); ?>" placeholder="e.g., 999.00">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3" required placeholder="Short specs (RAM, Storage, Camera)..."><?php echo htmlspecialchars($edit_product['description'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label>Product Image <?php echo $edit_product ? '(Leave blank to keep current image)' : ''; ?></label>
                <input type="file" name="image" accept="image/*" <?php echo $edit_product ? '' : 'required'; ?>>
            </div>

            <button type="submit" class="btn btn-primary">
                <?php echo $edit_product ? 'Update Product' : 'Add Product'; ?>
            </button>
            <?php if ($edit_product): ?>
                <a href="products.php" class="btn btn-warning">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Products List -->
    <div class="card admin-card">
        <h3>All Products</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($products->num_rows > 0): ?>
                        <?php while ($prod = $products->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if ($prod['image']): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($prod['image']); ?>" alt="<?php echo htmlspecialchars($prod['name']); ?>" class="admin-product-image">
                                    <?php else: ?>
                                        No Image
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($prod['name']); ?></td>
                                <td><?php echo htmlspecialchars($prod['category_name']); ?></td>
                                <td>$<?php echo number_format($prod['price'], 2); ?></td>
                                <td class="admin-actions">
                                    <a href="products.php?edit=<?php echo $prod['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="products.php?delete=<?php echo $prod['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this product?');">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No products found. Add a category first, then add products!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>