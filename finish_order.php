<?php
require_once 'includes/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}

if (isset($_SESSION['csrf_token'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        header('Location: orders.php?error=' . urlencode('Security token mismatch.'));
        exit;
    }
}

$user_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? '';

if ($order_id === '') {
    header('Location: orders.php?error=' . urlencode('Invalid order.'));
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE orders
        SET status = 'completed'
        WHERE order_id = :order_id
        AND user_id = :user_id
        AND status = 'shipped'
    ");

    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id
    ]);

    if ($stmt->rowCount() === 0) {
        header('Location: orders.php?error=' . urlencode('Order cannot be finished yet.'));
        exit;
    }

    header('Location: orders.php?success=' . urlencode('Order finished successfully. You can now write a review.'));
    exit;

} catch (PDOException $e) {
    error_log('Finish Order Error: ' . $e->getMessage());
    header('Location: orders.php?error=' . urlencode('Unable to finish order.'));
    exit;
}