<?php
require_once 'includes/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$orders = [];
$success_message = $_GET['success'] ?? '';
$error_message = $_GET['error'] ?? '';

expire_unpaid_orders($pdo);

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
        COUNT(DISTINCT oi.order_item_id) AS item_count,
        COUNT(DISTINCT r.review_id) AS reviewed_count
    FROM orders o
    LEFT JOIN payments p ON o.order_id = p.order_id
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN reviews r 
        ON oi.order_item_id = r.order_item_id
        AND r.user_id = o.user_id
    WHERE o.user_id = :user_id
    AND o.visible_to_user = 1
    GROUP BY 
        o.order_id,
        o.status,
        o.delivery_method,
        o.subtotal,
        o.discount,
        o.total,
        o.placed_at,
        o.payment_expired_at,
        p.payment_method,
        p.payment_status
    ORDER BY o.placed_at DESC
    ");

    $stmt->execute([':user_id' => $user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Orders Page Error: ' . $e->getMessage());
}

$page_title = 'My Orders';
include 'includes/header.php';
?>

<div class="container">
    <h1>My Orders</h1>

    <p>
        <a href="products.php">&larr; Continue Shopping</a>
    </p>

    <?php if ($success_message !== ''): ?>
        <div class="success">
            <?= e($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message !== ''): ?>
        <div class="error">
            <?= e($error_message) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div style="padding: 20px; border: 1px solid #ddd; border-radius: 6px;">
            <p>You have no orders yet.</p>
            <a href="products.php" class="btn">Browse Products</a>
        </div>
    <?php else: ?>

        <table class="admin-table">
            <tr>
                <th>Order ID</th>
                <th>Status</th>
                <th>Items</th>
                <th>Total</th>
                <th>Delivery</th>
                <th>Payment</th>
                <th>Placed At</th>
                <th>Action</th>
            </tr>

            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= e($order['order_id']) ?></td>

                    <td>
                        <?php if ($order['status'] === 'pending'): ?>
                            <span style="color:#6c757d; font-weight:bold;">Pending</span>
                        <?php elseif ($order['status'] === 'processing'): ?>
                            <span style="color:#007bff; font-weight:bold;">Processing</span>
                        <?php elseif ($order['status'] === 'shipped'): ?>
                            <span style="color:#fd7e14; font-weight:bold;">Shipped / Waiting for Confirmation</span>
                        <?php elseif ($order['status'] === 'completed'): ?>
                            <span class="stock-ok">Completed</span>
                        <?php elseif ($order['status'] === 'cancelled'): ?>
                            <span class="stock-low">Cancelled</span>
                        <?php else: ?>
                            <?= e($order['status']) ?>
                        <?php endif; ?>
                    </td>

                    <td><?= e($order['item_count']) ?></td>

                    <td class="price"><?= format_money($order['total']) ?></td>

                    <td><?= e($order['delivery_method']) ?></td>

                    <td>
                        <?= e($order['payment_method']) ?> /
                        <?= e($order['payment_status']) ?>

                        <?php if (!empty($order['payment_expired_at'])): ?>
                            <br>
                            <small class="stock-low">
                                Expires: <?= e($order['payment_expired_at']) ?>
                            </small>
                        <?php endif; ?>
                    </td>

                    <td><?= e($order['placed_at']) ?></td>

                    <td>
                        <a href="checkout_success.php?order_id=<?= e($order['order_id']) ?>" class="btn" style="display: inline-block; font-size: 12px; padding: 6px 10px;">
                            View
                        </a>

                        <?php if ($order['status'] === 'shipped'): ?>
                            <br><br>

                            <form method="POST" action="finish_order.php"
                                onsubmit="return confirm('Confirm that you received this order?');">
                                <?php if (isset($_SESSION['csrf_token'])): ?>
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <?php endif; ?>

                                <input type="hidden" name="order_id" value="<?= e($order['order_id']) ?>">

                                <button type="submit" class="btn btn-success" style="font-size: 12px; padding: 6px 10px;">
                                    Finish Order
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($order['status'] === 'completed'): ?>
                            <br><br>

                            <?php if ((int) $order['reviewed_count'] >= (int) $order['item_count']): ?>
                                <a href="write_review.php?order_id=<?= e($order['order_id']) ?>"
                                    class="btn" style="background: #ffc107; color: #000; font-size: 12px; padding: 6px 10px;">
                                    Edit Review
                                </a>
                            <?php else: ?>
                                <a href="write_review.php?order_id=<?= e($order['order_id']) ?>"
                                    class="btn" style="font-size: 12px; padding: 6px 10px;">
                                    Write Review
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>