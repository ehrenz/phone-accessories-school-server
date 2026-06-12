<?php
require_once '../includes/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$product_id = $_GET['id'] ?? '';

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