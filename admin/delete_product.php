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
    $stmt = $pdo->prepare("
        UPDATE products
        SET status = 'deleted'
        WHERE product_id = :product_id
    ");

    $stmt->execute([
        ':product_id' => $product_id
    ]);

    header('Location: products.php?deleted=1');
    exit;

} catch (PDOException $e) {
    error_log('Delete Product Error: ' . $e->getMessage());
    header('Location: products.php?error=delete_failed');
    exit;
}
