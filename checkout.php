<?php
require_once 'includes/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$cart_items = [];
$addresses = [];
$subtotal = 0;
$discount = 0;
$total = 0;
$coupon = null;
$coupon_code = trim($_GET['coupon_code'] ?? '');

if (isset($_GET['error']) && $_GET['error'] !== '') {
    $errors[] = $_GET['error'];
}

try {
    // Get cart
    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $cart = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cart) {
        header('Location: cart.php');
        exit;
    }

    $cart_id = $cart['cart_id'];

    // Get cart items from view
    $stmt = $pdo->prepare("
        SELECT *
        FROM v_cart_items
        WHERE cart_id = :cart_id
        AND saved_for_later = 0
    ");
    $stmt->execute([':cart_id' => $cart_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cart_items)) {
        header('Location: cart.php');
        exit;
    }

    // Calculate subtotal using SQL aggregation
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantity * base_price), 0) AS subtotal
        FROM v_cart_items
        WHERE cart_id = :cart_id
        AND saved_for_later = 0
    ");
    $stmt->execute([':cart_id' => $cart_id]);
    $subtotal = (float)$stmt->fetchColumn();

    // Get saved addresses only
    $stmt = $pdo->prepare("
        SELECT *
        FROM addresses
        WHERE user_id = :user_id
        ORDER BY is_default DESC, label ASC
    ");
    $stmt->execute([':user_id' => $user_id]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Coupon preview
    if ($coupon_code !== '') {
        $stmt = $pdo->prepare("
            SELECT *
            FROM coupons
            WHERE code = :code
            AND active = 1
            AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)
            LIMIT 1
        ");
        $stmt->execute([':code' => $coupon_code]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($coupon) {
            if ($coupon['discount_type'] === 'percent') {
                $discount = $subtotal * ((float)$coupon['discount_value'] / 100);
            } else {
                $discount = (float)$coupon['discount_value'];
            }

            if ($discount > $subtotal) {
                $discount = $subtotal;
            }
        } else {
            $errors[] = 'Invalid or expired coupon.';
        }
    }

    $total = $subtotal - $discount;

} catch (PDOException $e) {
    error_log('Checkout Error: ' . $e->getMessage());
    $errors[] = 'Unable to load checkout page.';
}

$page_title = 'Checkout';
include 'includes/header.php';
?>

<div class="container">
    <h1>Checkout</h1>

    <p><a href="cart.php">&larr; Back to Cart</a></p>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <h2>Order Summary</h2>

    <table class="admin-table">
        <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Total</th>
        </tr>

        <?php foreach ($cart_items as $item): ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= format_money($item['base_price']) ?></td>
                <td><?= e($item['quantity']) ?></td>
                <td><?= format_money($item['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <div style="text-align: right; margin-bottom: 25px;">
        <p><strong>Subtotal:</strong> <?= format_money($subtotal) ?></p>
        <p><strong>Discount:</strong> <?= format_money($discount) ?></p>
        <h2 class="price">Total: <?= format_money($total) ?></h2>
    </div>

    <h2>Coupon</h2>

    <form method="GET" action="checkout.php" class="filter-form" style="margin-bottom: 25px;">
        <div style="flex: 1;">
            <input 
                type="text" 
                name="coupon_code" 
                value="<?= e($coupon_code) ?>" 
                placeholder="Enter coupon code"
            >
        </div>
        <button type="submit" class="btn">Apply Coupon</button>
    </form>

    <?php if (empty($addresses)): ?>
        <div style="background: #fff3cd; color: #856404; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
            You need to add a shipping address before placing an order.
        </div>

        <p>
            <a href="addresses.php" class="btn">
                Add Address
            </a>
        </p>
    <?php else: ?>

        <form method="POST" action="process_order.php">
            <?php if (isset($_SESSION['csrf_token'])): ?>
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <?php endif; ?>

            <?php if ($coupon): ?>
                <input type="hidden" name="coupon_code" value="<?= e($coupon['code']) ?>">
            <?php endif; ?>

            <h2>Shipping Address</h2>

            <?php foreach ($addresses as $address): ?>
                <label class="card" style="margin-bottom: 10px;">
                    <input 
                        type="radio" 
                        name="address_id" 
                        value="<?= e($address['address_id']) ?>" 
                        <?= (int)$address['is_default'] === 1 ? 'checked' : '' ?>
                        required
                    >

                    <strong><?= e($address['label'] ?: 'Address') ?></strong>
                    <?php if ((int)$address['is_default'] === 1): ?>
                        <span class="stock-ok">(Default)</span>
                    <?php endif; ?>

                    <br>
                    <?= e($address['street']) ?>,
                    <?= e($address['city']) ?>,
                    <?= e($address['country']) ?>
                    <?= e($address['postal_code']) ?>
                </label>
            <?php endforeach; ?>

            <p>
                <a href="addresses.php">Manage Addresses</a>
            </p>

            <h2>Delivery Method</h2>

            <div class="form-row">
                <select name="delivery_method">
                    <option value="standard">Standard Delivery</option>
                    <option value="pickup">Pickup</option>
                </select>
            </div>

            <h2>Payment Method</h2>

            <div class="form-row">
                <select name="payment_method">
                    <option value="cash_on_delivery">Cash on Delivery</option>
                    <option value="bank_transfer">Bank Transfer</option>
                </select>
            </div>

            <button type="submit" class="btn btn-success">
                Place Order
            </button>
        </form>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>