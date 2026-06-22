<?php
require_once 'admin_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header('Location: products.php?error=csrf');
    exit;
}

$product_id = $_POST['product_id'] ?? '';

if ($product_id === '') {
    header('Location: products.php');
    exit;
}

try {
    // Safety Check: If product is in any orders, do not delete permanently
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = :id");
    $stmt->execute([':id' => $product_id]);
    $order_count = (int)$stmt->fetchColumn();

    if ($order_count > 0) {
        // Soft delete/deactivate if it has history
        $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE product_id = :id");
        $stmt->execute([':id' => $product_id]);
        header('Location: products.php?msg=' . urlencode('Product marked as inactive because it has order history.'));
    } else {
        // Safe to soft delete as "deleted" (current pattern) or permanent if preferred.
        // The project currently uses status='deleted' to hide from admin list as well.
        $stmt = $pdo->prepare("UPDATE products SET status = 'deleted' WHERE product_id = :id");
        $stmt->execute([':id' => $product_id]);
        header('Location: products.php?deleted=1');
    }
    exit;

} catch (PDOException $e) {
    error_log('Delete Product Error: ' . $e->getMessage());
    header('Location: products.php?error=delete_failed&msg=' . urlencode($e->getMessage()));
    exit;
}
