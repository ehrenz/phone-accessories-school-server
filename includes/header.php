<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title><?= isset($page_title) ? e($page_title) : 'Phone Accessories Shop' ?></title>
    
    <link rel="stylesheet" href="/phone_accessories/assets/css/style.css">
</head>
<body>

<?php
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = $is_logged_in && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
?>

    <header>
        <nav>
            <strong>📱 Phone Accessories Shop</strong>

            <div>
                <?php if ($is_admin): ?>
                    <a href="/phone_accessories/admin/index.php">Admin Dashboard</a>
                    <a href="/phone_accessories/admin/products.php">Products</a>
                    <a href="/phone_accessories/admin/categories.php">Categories</a>
                    <a href="/phone_accessories/admin/inventory.php">Inventory</a>
                    <a href="/phone_accessories/admin/orders.php">Orders</a>
                    <a href="/phone_accessories/admin/reviews.php">Reviews</a>
                    <a href="/phone_accessories/admin/users.php">Users</a>
                    <a href="/phone_accessories/index.php">Shop</a>
                    <a href="/phone_accessories/logout.php">Logout</a>

                <?php elseif ($is_logged_in): ?>
                    <a href="/phone_accessories/index.php">Home</a>
                    <a href="/phone_accessories/orders.php">Orders</a>
                    <a href="/phone_accessories/products.php">Products</a>
                    <a href="/phone_accessories/cart.php">Cart</a>
                    <a href="/phone_accessories/profile.php">Profile</a>
                    <a href="/phone_accessories/logout.php">Logout</a>

                <?php else: ?>
                    <a href="/phone_accessories/index.php">Home</a>
                    <a href="/phone_accessories/products.php">Products</a>
                    <a href="/phone_accessories/cart.php">Cart</a>
                    <a href="/phone_accessories/register.php">Register</a>
                    <a href="/phone_accessories/login.php">Login</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main class="container">