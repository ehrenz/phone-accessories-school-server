<?php
require_once 'includes/init.php';

if (!isset($_SESSION['user_id'])) {
    $page_title = 'Shopping Cart';
    include 'includes/header.php';
    ?>

    <div class="container">
        <div class="login-required-card">
            <h1>Login Required</h1>
            <p>To view your cart, please log in first.</p>
            <button type="button" class="btn" data-login-open>Login Now</button>
            <a href="register.php" class="btn btn-secondary">Register</a>
        </div>
    </div>

    <?php
    include 'includes/footer.php';
    exit;
}

require_once 'includes/customer_auth.php';

$user_id = $_SESSION['user_id'];
$cart_items = [];
$subtotal = 0;
$message = '';
$error = '';

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') {
        $message = 'Product added to cart.';
    } elseif ($_GET['success'] === 'updated') {
        $message = 'Cart updated.';
    } elseif ($_GET['success'] === 'removed') {
        $message = 'Item removed from cart.';
    }
}

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'stock') {
        $error = 'Sorry, the quantity cannot exceed available stock.';
    } elseif ($_GET['error'] === 'csrf') {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $error = 'Cart action failed. Please try again.';
    }
}

try {
    // Initialize cart if not exists
    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $cart = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cart) {
        $cart_id = $cart['cart_id'];
    } else {
        function uuidv4_cart_page()
        {
            $data = random_bytes(16);
            $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
            $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        }

        $cart_id = uuidv4_cart_page();

        $stmt = $pdo->prepare("
            INSERT INTO carts (cart_id, user_id, created_at, updated_at)
            VALUES (:cart_id, :user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([
            ':cart_id' => $cart_id,
            ':user_id' => $user_id
        ]);
    }

    $cart_items = get_cart_items_with_promo_pricing($pdo, $cart_id, 0);
    $saved_items = get_cart_items_with_promo_pricing($pdo, $cart_id, 1);
    $subtotal = calculate_cart_subtotal($cart_items);

} catch (PDOException $e) {
    error_log('Cart Page Error: ' . $e->getMessage());
    $error = 'Unable to load cart.';
}

$page_title = 'Shopping Cart';
include 'includes/header.php';
?>

<div class="container">
    <h1>Shopping Cart</h1>

    <p>
        <a href="products.php">&larr; Continue Shopping</a>
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($message !== ''): ?>
        <div class="success">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="card">
            <p>Your cart is empty.</p>
            <a href="products.php" class="btn">
                Browse Products
            </a>
        </div>
    <?php else: ?>
        <table class="admin-table">
            <tr>
                <th>Image</th>
                <th>Product</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Quantity</th>
                <th>Total</th>
                <th>Action</th>
            </tr>

            <?php foreach ($cart_items as $item): ?>
                <tr>
                    <td style="width: 90px;">
                        <?php if (!empty($item['image_url'])): ?>
                            <img src="<?= e($item['image_url']) ?>" width="70" alt="<?= e($item['name']) ?>">
                        <?php else: ?>
                            No image
                        <?php endif; ?>
                    </td>

                    <td>
                        <strong><?= e($item['name']) ?></strong><br>
                        <a href="product_detail.php?id=<?= e($item['product_id']) ?>">View Product</a>

                        <?php if ($item['status'] !== 'active'): ?>
                            <p style="color: #dc3545;">This product is currently unavailable.</p>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($item['has_promo']): ?>
                            <del style="color:#888; display:block;"><?= format_money($item['original_price']) ?></del>
                            <strong><?= format_money($item['promo_price']) ?></strong>
                        <?php else: ?>
                            <?= format_money($item['base_price']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ((int) $item['stock_quantity'] <= 0): ?>
                            <span class="stock-low">Out of stock</span>
                        <?php else: ?>
                            <?= e($item['stock_quantity']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <form method="POST" action="cart_action.php" style="display: flex; flex-direction: column; gap: 5px; align-items: center;">
                            <?php if (isset($_SESSION['csrf_token'])): ?>
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <?php endif; ?>

                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">

                            <div style="display: flex; align-items: stretch; gap: 8px;">
                                <input type="number" name="quantity" value="<?= e($item['quantity']) ?>" min="1"
                                    max="<?= e($item['stock_quantity']) ?>" data-stock="<?= e($item['stock_quantity']) ?>"
                                    oninput="checkStockLimit(this)" onclick="showStockWarningIfMax(this)"
                                    onfocus="showStockWarningIfMax(this)" 
                                    style="width: 70px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">

                                <button type="submit" class="btn" style="padding: 8px 16px; margin: 0;">Update</button>
                            </div>

                            <div class="stock-warning" style="color: #dc3545; font-size: 13px; display: none;">
                                Sorry, the quantity cannot exceed available stock.
                            </div>
                        </form>
                    </td>

                    <td><strong><?= format_money($item['line_total']) ?></strong></td>

                    <td>
                        <div style="display: flex; flex-direction: column; gap: 8px; align-items: stretch; min-width: 140px;">
                            <form method="POST" action="cart_action.php" style="margin: 0; width: 100%;">
                                <?php if (isset($_SESSION['csrf_token'])): ?>
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <?php endif; ?>

                                <input type="hidden" name="action" value="save_later">
                                <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">

                                <button type="submit" class="btn btn-secondary" style="background:#fff; border: 1px solid #6c757d; color:#6c757d; width: 100%; font-size: 11px; padding: 8px;">
                                    SAVE FOR LATER
                                </button>
                            </form>

                            <form method="POST" action="cart_action.php" onsubmit="return confirm('Remove this item from cart?');" style="margin: 0; width: 100%;">
                                <?php if (isset($_SESSION['csrf_token'])): ?>
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <?php endif; ?>

                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">

                                <button type="submit" class="btn btn-danger" style="width: 100%; font-size: 11px; padding: 8px;">
                                    REMOVE
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <div style="margin-top: 40px; text-align: center; border-top: 2px solid #eee; padding-top: 30px;">
            <h2 style="font-size: 36px; margin-bottom: 20px;">Subtotal: <?= format_money($subtotal) ?></h2>

            <a href="checkout.php" class="btn btn-success" style="display: inline-flex; align-items: center; justify-content: center; padding: 15px 40px; min-height: 54px; font-size: 16px; min-width: 250px;">
                PROCEED TO CHECKOUT
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
    function checkStockLimit(input) {
        const stock = parseInt(input.dataset.stock);
        const value = parseInt(input.value);
        const form = input.closest('form');
        const warning = form.querySelector('.stock-warning');

        if (value > stock) {
            input.value = stock;
            warning.style.display = 'block';
        } else {
            warning.style.display = 'none';
        }

        if (value < 1 || isNaN(value)) {
            input.value = 1;
        }
    }

    function showStockWarningIfMax(input) {
        const stock = parseInt(input.dataset.stock);
        const value = parseInt(input.value);
        const form = input.closest('form');
        const warning = form.querySelector('.stock-warning');

        if (value >= stock) {
            warning.style.display = 'block';
        }
    }
</script>

<hr style="margin: 40px 0;">

<h2>Saved for Later</h2>

<?php if (empty($saved_items)): ?>
    <p style="color:#666;">No saved items.</p>
<?php else: ?>
    <table class="admin-table">
        <tr>
            <th>Image</th>
            <th>Product</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Action</th>
        </tr>

        <?php foreach ($saved_items as $item): ?>
            <tr>
                <td>
                    <?php if (!empty($item['image_url'])): ?>
                        <img src="<?= e($item['image_url']) ?>" width="70" alt="Product Image">
                    <?php else: ?>
                        No image
                    <?php endif; ?>
                </td>

                <td>
                    <strong><?= e($item['name']) ?></strong>
                </td>

                <td>
                    <?php if ($item['has_promo']): ?>
                        <del style="color:#888; display:block;"><?= format_money($item['original_price']) ?></del>
                        <strong><?= format_money($item['promo_price']) ?></strong>
                    <?php else: ?>
                        <?= format_money($item['base_price']) ?>
                    <?php endif; ?>
                </td>

                <td><?= e($item['stock_quantity']) ?></td>

                <td>
                    <form method="POST" action="cart_action.php" style="display:inline;">
                        <?php if (isset($_SESSION['csrf_token'])): ?>
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <?php endif; ?>

                        <input type="hidden" name="action" value="move_to_cart">
                        <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">

                        <button type="submit" class="btn btn-success">
                            Move to Cart
                        </button>
                    </form>

                    <form method="POST" action="cart_action.php" style="display:inline;">
                        <?php if (isset($_SESSION['csrf_token'])): ?>
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <?php endif; ?>

                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">

                        <button type="submit" class="btn btn-danger">
                            Remove
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
