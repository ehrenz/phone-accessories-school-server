<?php
require_once 'includes/customer_auth.php';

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
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT o.status, p.payment_method, p.payment_status
        FROM orders o
        INNER JOIN payments p ON o.order_id = p.order_id
        WHERE o.order_id = :order_id
        AND o.user_id = :user_id
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id
    ]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order || $order['status'] !== 'shipped') {
        throw new Exception('Order cannot be finished yet.');
    }

    if ($order['payment_method'] === 'bank_transfer' && $order['payment_status'] !== 'paid') {
        throw new Exception('Bank transfer payment must be confirmed first.');
    }

    $stmt = $pdo->prepare("
        UPDATE orders
        SET status = 'completed'
        WHERE order_id = :order_id
        AND user_id = :user_id
    ");
    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id
    ]);

    if ($order['payment_method'] === 'cash_on_delivery' && $order['payment_status'] === 'pending') {
        $stmt = $pdo->prepare("
            UPDATE payments
            SET payment_status = 'paid',
                paid_at = COALESCE(paid_at, CURRENT_TIMESTAMP)
            WHERE order_id = :order_id
        ");
        $stmt->execute([':order_id' => $order_id]);
    }

    $pdo->commit();

    header('Location: orders.php?success=' . urlencode('Order finished successfully. You can now write a review.'));
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Finish Order Error: ' . $e->getMessage());
    $message = $e instanceof PDOException ? 'Unable to finish order.' : $e->getMessage();
    header('Location: orders.php?error=' . urlencode($message));
    exit;
}
