<?php
include 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Verify the password using password_verify()
        $valid_password = password_verify($password, $row['password']);

        // Upgrade older plain-text setup accounts after a successful login.
        if (!$valid_password && hash_equals($row['password'], $password)) {
            $valid_password = true;
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $upgrade = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upgrade->bind_param("si", $new_hash, $row['id']);
            $upgrade->execute();
            $upgrade->close();
        }

        if ($valid_password) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Invalid email or password.";
    }
    $stmt->close();
}
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - MobileStore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">Mobile<span>Store</span></div>
    <div class="nav-links">
        <a href="index.php">Shop</a>
        <a href="cart.php">Cart <span class="cart-count"><?php echo $cart_count; ?></span></a>
        <a href="login.php" class="active">Login</a>
    </div>
</nav>

<div class="auth-wrapper">
    <div class="auth-box">
        <h2>Welcome Back</h2>
        <p class="auth-subtitle">Sign in to your customer account to continue</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="user@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>

        <p class="auth-footer-link">Don't have an account? <a href="signup.php">Sign up here</a></p>
    </div>
</div>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> MobileStore. All rights reserved.
</footer>

</body>
</html>