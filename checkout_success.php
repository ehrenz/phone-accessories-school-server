<?php
require_once 'includes/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['order_id'] ?? '';

if ($order_id === '') {
    header('Location: products.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            o.order_id,
            o.status,
            o.delivery_method,
            o.subtotal,
            o.discount,
            o.total,
            o.placed_at,
            o.payment_expired_at,
            p.payment_method,
            p.payment_status,
            p.amount
        FROM orders o
        LEFT JOIN payments p ON o.order_id = p.order_id
        WHERE o.order_id = :order_id
        AND o.user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id
    ]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header('Location: products.php');
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT 
            oi.order_item_id,
            oi.product_id,
            oi.quantity,
            oi.unit_price,
            p.name
        FROM order_items oi
        INNER JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = :order_id
        ORDER BY p.name ASC
    ");

    $stmt->execute([':order_id' => $order_id]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Checkout Success Error: ' . $e->getMessage());
    header('Location: products.php');
    exit;
}

$page_title = 'Order Successful';
include 'includes/header.php';
?>

<div class="container">

    <div class="success">
        <h1>Order Placed Successfully!</h1>
        <p>Thank you. Your order has been saved in the database.</p>
    </div>

    <h2>Order Information</h2>

    <div class="card">
        <p><strong>Order ID:</strong> <?= e($order['order_id']) ?></p>
        <p><strong>Status:</strong> <?= e($order['status']) ?></p>
        <p><strong>Delivery Method:</strong> <?= e($order['delivery_method']) ?></p>
        <p><strong>Placed At:</strong> <?= e($order['placed_at']) ?></p>

        <p>
            <strong>Payment:</strong>
            <?= e($order['payment_method']) ?> /
            <?= e($order['payment_status']) ?>
        </p>

        <?php if (!empty($order['payment_expired_at'])): ?>
            <p style="color: #dc3545;">
                <strong>Payment Expired At:</strong>
                <?= e($order['payment_expired_at']) ?>
            </p>
        <?php endif; ?>
    </div>

    <h2>Order Items</h2>

    <table class="admin-table">
        <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Total</th>
        </tr>

        <?php foreach ($order_items as $item): ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= e($item['quantity']) ?></td>
                <td><?= format_money($item['unit_price']) ?></td>
                <td><?= format_money((float)$item['unit_price'] * (int)$item['quantity']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <div style="text-align: right; margin-bottom: 25px;">
        <p><strong>Subtotal:</strong> <?= format_money($order['subtotal']) ?></p>
        <p><strong>Discount:</strong> <?= format_money($order['discount']) ?></p>
        <h2>Total: <?= format_money($order['total']) ?></h2>
    </div>

    <p>
        <a href="orders.php" class="btn">
            View My Orders
        </a>

        <a href="products.php" class="btn" style="margin-left: 10px;">
            Continue Shopping
        </a>
    </p>

</div>

<?php include 'includes/footer.php'; ?>