<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title><?= isset($page_title) ? e($page_title) : 'Phone Accessories Shop' ?></title>
    
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header style="background: #f8f9fa; padding: 15px; border-bottom: 1px solid #ddd; font-family: sans-serif;">
        <nav style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between;">
            <strong>📱 Phone Accessories Shop</strong>
            <div>
                <a href="index.php" style="margin-right: 15px; text-decoration: none; color: #333;">Home</a>
                <a href="products.php" style="margin-right: 15px; text-decoration: none; color: #333;">Products</a>
                <a href="cart.php" style="margin-right: 15px; text-decoration: none; color: #333;">Cart</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" style="margin-right: 15px; text-decoration: none; color: #333;">Profile</a>
                    <a href="logout.php" style="text-decoration: none; color: #333;">Logout</a>
                <?php else: ?>
                    <a href="register.php" style="margin-right: 15px; text-decoration: none; color: #333;">Register</a>
                    <a href="login.php" style="text-decoration: none; color: #333;">Login</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main style="max-width: 1200px; margin: 0 auto; padding: 20px;">