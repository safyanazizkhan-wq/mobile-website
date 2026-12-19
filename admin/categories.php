<?php
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$msg = "";
$error = "";
$edit_id = 0;
$edit_name = "";

// Handle Delete Category
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $msg = "Category deleted successfully.";
    } else {
        $error = "Could not delete category.";
    }
    $stmt->close();
}

// Handle Edit Click (Load existing category into form)
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $edit_name = $row['name'];
    }
    $stmt->close();
}

// Handle Add or Update Category
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $id = intval($_POST['id']);

    if ($name == "") {
        $error = "Category name cannot be empty.";
    } else {
        if ($id > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $id);
            if ($stmt->execute()) {
                $msg = "Category updated successfully.";
                $edit_id = 0;
                $edit_name = "";
            } else {
                $error = "Category name already exists or update failed.";
            }
            $stmt->close();
        } else {
            // Add
            $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                $msg = "Category added successfully.";
            } else {
                $error = "Category already exists.";
            }
            $stmt->close();
        }
    }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Mobile Store</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<nav class="navbar admin-navbar">
    <div class="logo">MobileStore Admin</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="categories.php" class="active">Categories</a>
        <a href="products.php">Products</a>
        <a href="orders.php">Orders</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="container">
    <h2 class="admin-title">Category Management</h2>

    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Add / Update Form -->
    <div class="card admin-card">
        <h3 style="margin-bottom: 1rem;"><?php echo $edit_id ? 'Update Category' : 'Add New Category'; ?></h3>
        <form method="POST" action="categories.php">
            <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
            <div class="form-group">
                <label>Category Name (e.g., Samsung, Apple, Xiaomi)</label>
                <input type="text" name="name" required value="<?php echo htmlspecialchars($edit_name); ?>" placeholder="Enter category name">
            </div>
            <button type="submit" class="btn btn-primary">
                <?php echo $edit_id ? 'Update Category' : 'Add Category'; ?>
            </button>
            <?php if ($edit_id): ?>
                <a href="categories.php" class="btn btn-warning">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Categories List -->
    <div class="card admin-card">
        <h3>All Categories</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($categories->num_rows > 0): ?>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $cat['id']; ?></td>
                                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td class="admin-actions">
                                    <a href="categories.php?edit=<?php echo $cat['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="categories.php?delete=<?php echo $cat['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category and its products?');">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3">No categories found. Add one above!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>