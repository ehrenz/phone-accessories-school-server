<?php
require_once 'admin_auth.php';

$page_title = 'Admin Dashboard';
include '../includes/header.php';
?>

<div class="admin-dashboard">
    <section class="admin-hero">
        <p class="admin-eyebrow">PAS Backend</p>
        <h1>Admin Dashboard</h1>
        <p>Manage products, stock, orders, reviews, and customer access from one clean workspace.</p>
    </section>

    <section class="admin-action-grid">
        <a href="products.php" class="admin-action-card">
            <span>Products</span>
            <strong>Manage Products</strong>
        </a>

        <a href="categories.php" class="admin-action-card">
            <span>Categories</span>
            <strong>Category Management</strong>
        </a>

        <a href="billboards.php" class="admin-action-card">
            <span>Billboards</span>
            <strong>Billboard Management</strong>
        </a>

        <a href="promos.php" class="admin-action-card">
            <span>Promos</span>
            <strong>Promo Management</strong>
        </a>

        <a href="inventory.php" class="admin-action-card">
            <span>Inventory</span>
            <strong>Inventory Warnings</strong>
        </a>

        <a href="orders.php" class="admin-action-card">
            <span>Orders</span>
            <strong>Manage Orders</strong>
        </a>

        <a href="reviews.php" class="admin-action-card">
            <span>Reviews</span>
            <strong>Review Moderation</strong>
        </a>

        <a href="users.php" class="admin-action-card">
            <span>Users</span>
            <strong>Customer Management</strong>
        </a>

        <a href="database.php" class="admin-action-card admin-action-card-database">
            <span>Database Utility</span>
            <strong>Database Management</strong>
        </a>

        <a href="../index.php" class="admin-action-card admin-action-card-muted">
            <span>Storefront</span>
            <strong>Shop</strong>
        </a>

        <a href="../logout.php" class="admin-action-card admin-action-card-muted" data-logout-open>
            <span>Session</span>
            <strong>Logout</strong>
        </a>
    </section>
</div>

<?php include '../includes/footer.php'; ?>
