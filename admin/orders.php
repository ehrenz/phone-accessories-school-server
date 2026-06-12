<?php
require_once '../includes/init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

expire_unpaid_orders($pdo);

$errors = [];
$success_message = '';

// Update order/payment status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SESSION['csrf_token'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = 'Security token mismatch. Please refresh and try again.';
        }
    }

    $order_id = $_POST['order_id'] ?? '';
    $order_status = $_POST['order_status'] ?? '';
    $payment_status = $_POST['payment_status'] ?? '';

    $allowed_order_statuses = [
        'pending',
        'processing',
        'shipped',
        'completed',
        'cancelled'
    ];

    $allowed_payment_statuses = [
        'pending',
        'paid',
        'failed',
        'refunded'
    ];

    if ($order_id === '') {
        $errors[] = 'Invalid order.';
    }

    if (!in_array($order_status, $allowed_order_statuses)) {
        $errors[] = 'Invalid order status.';
    }

    if (!in_array($payment_status, $allowed_payment_statuses)) {
        $errors[] = 'Invalid payment status.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = :status
                WHERE order_id = :order_id
            ");
            $stmt->execute([
                ':status' => $order_status,
                ':order_id' => $order_id
            ]);

            if ($payment_status === 'paid') {
                $stmt = $pdo->prepare("
                    UPDATE payments
                    SET payment_status = :payment_status,
                        paid_at = COALESCE(paid_at, CURRENT_TIMESTAMP)
                    WHERE order_id = :order_id
                ");
            } elseif ($payment_status === 'refunded') {
                $stmt = $pdo->prepare("
                    UPDATE payments
                    SET payment_status = :payment_status,
                        refund_at = COALESCE(refund_at, CURRENT_TIMESTAMP),
                        refund_amount = amount
                    WHERE order_id = :order_id
                ");
            } else {
                $stmt = $pdo->prepare("
                    UPDATE payments
                    SET payment_status = :payment_status
                    WHERE order_id = :order_id
                ");
            }

            $stmt->execute([
                ':payment_status' => $payment_status,
                ':order_id' => $order_id
            ]);

            $pdo->commit();

            $success_message = 'Order updated successfully.';

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Admin Order Update Error: ' . $e->getMessage());
            $errors[] = 'Unable to update order.';
        }
    }
}

// Fetch all orders
try {
    $stmt = $pdo->query("
        SELECT
            o.order_id,
            o.status AS order_status,
            o.delivery_method,
            o.subtotal,
            o.discount,
            o.total,
            o.placed_at,
            o.payment_expired_at,
            u.email,
            u.full_name,
            a.label AS address_label,
            a.street,
            a.city,
            a.country,
            a.postal_code,
            p.payment_method,
            p.payment_status,
            p.amount,
            p.paid_at,
            p.refund_amount,
            p.refund_at,
            COUNT(oi.order_item_id) AS item_count
        FROM orders o
        INNER JOIN users u ON o.user_id = u.user_id
        INNER JOIN addresses a ON o.address_id = a.address_id
        LEFT JOIN payments p ON o.order_id = p.order_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        GROUP BY
            o.order_id,
            o.status,
            o.delivery_method,
            o.subtotal,
            o.discount,
            o.total,
            o.placed_at,
            o.payment_expired_at,
            u.email,
            u.full_name,
            a.label,
            a.street,
            a.city,
            a.country,
            a.postal_code,
            p.payment_method,
            p.payment_status,
            p.amount,
            p.paid_at,
            p.refund_amount,
            p.refund_at
        ORDER BY o.placed_at DESC
    ");

    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Admin Orders Fetch Error: ' . $e->getMessage());
    $orders = [];
    $errors[] = 'Unable to load orders.';
}

$page_title = 'Admin Orders';
include '../includes/header.php';
?>

<div class="container">
    <h1>Admin Order Management</h1>

    <p>
        <a href="index.php">&larr; Back to Dashboard</a>
    </p>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success_message !== ''): ?>
        <div class="success">
            <?= e($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <p>No orders found.</p>
    <?php else: ?>
        <table class="admin-table">
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Address</th>
                <th>Items</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status Update</th>
            </tr>

            <?php foreach ($orders as $order): ?>
                <tr>
                    <td>
                        <strong><?= e($order['order_id']) ?></strong><br>
                        <small><?= e($order['placed_at']) ?></small><br>
                        Delivery: <?= e($order['delivery_method']) ?>

                        <?php if (!empty($order['payment_expired_at'])): ?>
                            <br>
                            <small class="stock-low">
                                Expires: <?= e($order['payment_expired_at']) ?>
                            </small>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= e($order['full_name'] ?: 'No name') ?><br>
                        <?= e($order['email']) ?>
                    </td>

                    <td>
                        <?= e($order['address_label'] ?: 'Address') ?><br>
                        <?= e($order['street']) ?>,<br>
                        <?= e($order['city']) ?>,
                        <?= e($order['country']) ?><br>
                        <?= e($order['postal_code']) ?>
                    </td>

                    <td><?= e($order['item_count']) ?></td>

                    <td>
                        Subtotal: <?= format_money($order['subtotal']) ?><br>
                        Discount: <?= format_money($order['discount']) ?><br>
                        <strong class="price">Total: <?= format_money($order['total']) ?></strong>
                    </td>

                    <td>
                        Method: <?= e($order['payment_method']) ?><br>
                        Status: <strong><?= e($order['payment_status']) ?></strong><br>

                        <?php if (!empty($order['paid_at'])): ?>
                            Paid: <?= e($order['paid_at']) ?><br>
                        <?php endif; ?>

                        <?php if (!empty($order['refund_at'])): ?>
                            Refunded: <?= e($order['refund_at']) ?><br>
                            Refund Amount: <?= format_money($order['refund_amount']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <form method="POST" action="orders.php">
                            <?php if (isset($_SESSION['csrf_token'])): ?>
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <?php endif; ?>

                            <input type="hidden" name="order_id" value="<?= e($order['order_id']) ?>">

                            <label>Order Status</label><br>
                            <select name="order_status" style="margin-bottom: 8px;">
                                <?php foreach (['pending', 'processing', 'shipped', 'completed', 'cancelled'] as $status): ?>
                                    <option value="<?= e($status) ?>" <?= $order['order_status'] === $status ? 'selected' : '' ?>>
                                        <?= e($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <label>Payment Status</label><br>
                            <select name="payment_status" style="margin-bottom: 8px;">
                                <?php foreach (['pending', 'paid', 'failed', 'refunded'] as $status): ?>
                                    <option value="<?= e($status) ?>" <?= $order['payment_status'] === $status ? 'selected' : '' ?>>
                                        <?= e($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <button type="submit" class="btn">
                                Update
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>