<?php
require_once 'admin_auth.php';

$page_title = 'Admin Dashboard';
include '../includes/header.php';
?>

<div style="max-width: 900px; margin: 40px auto; font-family: sans-serif;">
    <h1>Admin Dashboard</h1>
    <p>Welcome to the backend management area.</p>

    <div style="display: flex; flex-wrap: wrap; gap: 20px; margin-top: 30px;">
        <a href="products.php" style="background: #007bff; color: white; padding: 15px 20px; text-decoration: none; border-radius: 5px;">
            Manage Products
        </a>

        <a href="inventory.php" style="background: #ffc107; color: #111; padding: 15px 20px; text-decoration: none; border-radius: 5px;">
            Inventory Warnings
        </a>

        <a href="orders.php" style="background: #17a2b8; color: white; padding: 15px 20px; text-decoration: none; border-radius: 5px;">
            Manage Orders
        </a>

        <a href="reviews.php" style="background: #6f42c1; color: white; padding: 15px 20px; text-decoration: none; border-radius: 5px;">
            Review Moderation
        </a>

        <a href="../index.php" style="background: #6c757d; color: white; padding: 15px 20px; text-decoration: none; border-radius: 5px;">
            Back to Shop
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>