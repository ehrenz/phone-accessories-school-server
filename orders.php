<?php
require_once 'includes/customer_auth.php';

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

                            <button type="button" class="btn btn-success" data-finish-order-open data-order-id="<?= e($order['order_id']) ?>" style="font-size: 12px; padding: 6px 10px;">
                                Finish Order
                            </button>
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

<div class="finish-order-modal" id="finish-order-modal" aria-hidden="true">
    <div class="finish-order-panel" role="dialog" aria-modal="true" aria-labelledby="finish-order-title">
        <h2 id="finish-order-title">Finish Order?</h2>
        <p>Confirm that you have received this order. After this, you can write a review.</p>

        <form method="POST" action="finish_order.php" id="finish-order-form">
            <?php if (isset($_SESSION['csrf_token'])): ?>
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <?php endif; ?>
            <input type="hidden" name="order_id" id="finish-order-id" value="">

            <div class="finish-order-actions">
                <button type="submit" class="btn btn-success">Finish Order</button>
                <button type="button" class="btn btn-secondary" data-finish-order-close>Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
    .finish-order-modal {
        align-items: center;
        background: rgba(0, 0, 0, 0.55);
        display: none;
        inset: 0;
        justify-content: center;
        padding: 20px;
        position: fixed;
        z-index: 10000;
    }

    .finish-order-modal.is-open {
        display: flex;
    }

    .finish-order-panel {
        background: #fff;
        border: 1px solid #111;
        max-width: 420px;
        padding: 26px;
        width: 100%;
    }

    .finish-order-panel h2 {
        margin: 0 0 10px;
    }

    .finish-order-panel p {
        color: #555;
        line-height: 1.5;
        margin: 0 0 22px;
    }

    .finish-order-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('finish-order-modal');
    const orderInput = document.getElementById('finish-order-id');

    function openFinishModal(orderId) {
        orderInput.value = orderId;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeFinishModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        orderInput.value = '';
    }

    document.addEventListener('click', function (event) {
        const openButton = event.target.closest('[data-finish-order-open]');
        if (openButton) {
            openFinishModal(openButton.dataset.orderId || '');
        }

        if (event.target.closest('[data-finish-order-close]') || event.target === modal) {
            closeFinishModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeFinishModal();
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
