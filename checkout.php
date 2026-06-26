<?php
require_once 'includes/customer_auth.php';

$user_id = $_SESSION['user_id'];
$errors = [];
$cart_items = [];
$addresses = [];
$subtotal = 0;
$discount = 0;
$total = 0;
$voucher_count = isset($_GET['voucher_count']) ? (int)$_GET['voucher_count'] : 0;
$voucher_summary = null;
$voucher_result = ['count' => 0, 'percent' => 0, 'amount' => 0, 'error' => ''];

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

    $cart_items = get_cart_items_with_promo_pricing($pdo, $cart_id, 0);

    if (empty($cart_items)) {
        header('Location: cart.php');
        exit;
    }

    $subtotal = calculate_cart_subtotal($cart_items);

    // Get saved addresses only
    $stmt = $pdo->prepare("
        SELECT *
        FROM addresses
        WHERE user_id = :user_id
        ORDER BY is_default DESC, label ASC
    ");
    $stmt->execute([':user_id' => $user_id]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $voucher_summary = get_user_reward_summary($pdo, $user_id);
    $voucher_result = calculate_voucher_discount($pdo, $user_id, $subtotal, $voucher_count);

    if ($voucher_result['error'] !== '') {
        $errors[] = $voucher_result['error'];
        $voucher_count = 0;
        $voucher_result = ['count' => 0, 'percent' => 0, 'amount' => 0, 'error' => ''];
    }

    $discount = $voucher_result['amount'];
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
                <td>
                    <?php if ($item['has_promo']): ?>
                        <del style="color:#888; display:block;"><?= format_money($item['original_price']) ?></del>
                        <strong><?= format_money($item['promo_price']) ?></strong>
                    <?php else: ?>
                        <?= format_money($item['base_price']) ?>
                    <?php endif; ?>
                </td>
                <td><?= e($item['quantity']) ?></td>
                <td><?= format_money($item['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <div style="text-align: right; margin-bottom: 25px;">
        <p><strong>Subtotal:</strong> <span id="summary-subtotal"><?= format_money($subtotal) ?></span></p>
        <p><strong>Voucher Discount<span id="summary-discount-percent"><?= $voucher_result['percent'] > 0 ? ' (' . e($voucher_result['percent']) . '%)' : '' ?></span>:</strong> <span id="summary-discount-amount"><?= format_money($discount) ?></span></p>
        <h2 class="price">Total: <span id="summary-total"><?= format_money($total) ?></span></h2>
    </div>

    <div class="card" style="margin-bottom: 25px;">
        <h2 style="margin-top: 0;">Loyalty Vouchers</h2>
        
        <?php
            $available_vouchers = $voucher_summary ? (int)$voucher_summary['available_vouchers'] : 0;
            $voucher_percent = $voucher_summary ? (float)$voucher_summary['settings']['voucher_percent'] : 5;
        ?>

        <div class="voucher-selector-container">
            <p style="margin-bottom: 15px;">Available Vouchers: <strong id="available-count"><?= e($available_vouchers) ?></strong></p>
            
            <div class="voucher-tiles">
                <?php for ($i = 0; $i <= $available_vouchers && $i <= 4; $i++): ?>
                    <?php 
                        $min_p = get_voucher_min_purchase_for_count($voucher_summary['settings'], $i);
                    ?>
                    <div class="voucher-tile <?= $i === $voucher_count ? 'active' : '' ?>" 
                         onclick="selectVoucher(<?= $i ?>, <?= $min_p ?>, false)">
                        <div class="voucher-tile-count"><?= $i ?></div>
                        <div class="voucher-tile-label"><?= $i === 0 ? 'None' : ($i * $voucher_percent . '% OFF') ?></div>
                        <?php if ($i > 0 && $min_p > 0): ?>
                            <div class="voucher-tile-min">Min: <?= format_money($min_p) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
            
            <p id="voucher-status-msg" style="margin-top: 15px; font-size: 0.9em; color: #666;">
                <?php if ($voucher_count > 0): ?>
                    Using <?= $voucher_count ?> voucher<?= $voucher_count > 1 ? 's' : '' ?> for <?= $voucher_result['percent'] ?>% discount.
                <?php else: ?>
                    Select a voucher option to apply a discount.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let currentSubtotal = <?= (float)$subtotal ?>;
        let currentVoucherCount = <?= (int)$voucher_count ?>;
        let availableTotal = <?= (int)$available_vouchers ?>;

        function selectVoucher(count, minPurchase, isDisabled) {
            if (currentSubtotal < minPurchase) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Minimum Order Not Met',
                    text: `This option requires a minimum purchase of ${formatMoney(minPurchase)}. Your subtotal is ${formatMoney(currentSubtotal)}.`,
                    confirmButtonColor: '#3498db'
                });
                return;
            }

            // Update UI immediately (Active class)
            document.querySelectorAll('.voucher-tile').forEach((tile, idx) => {
                if (idx === count) {
                    tile.classList.add('active');
                } else {
                    tile.classList.remove('active');
                }
            });

            // AJAX to calculate and update totals
            fetch(`apply_voucher_ajax.php?count=${count}&subtotal=${currentSubtotal}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.error,
                            confirmButtonColor: '#3498db'
                        });
                        return;
                    }

                    // Update values
                    currentVoucherCount = data.count;
                    
                    // Update Summary
                    document.getElementById('summary-discount-percent').textContent = data.percent > 0 ? ` (${data.percent}%)` : '';
                    document.getElementById('summary-discount-amount').textContent = formatMoney(data.amount);
                    document.getElementById('summary-total').textContent = formatMoney(data.new_total);
                    
                    // Update hidden input in POST form
                    document.getElementById('hidden-voucher-count').value = data.count;
                    
                    // Update available display (subtract from owned as requested)
                    document.getElementById('available-count').textContent = availableTotal - data.count;
                    
                    // Update status message
                    const msg = document.getElementById('voucher-status-msg');
                    if (data.count > 0) {
                        msg.textContent = `Using ${data.count} voucher${data.count > 1 ? 's' : ''} for ${data.percent}% discount.`;
                        msg.style.color = '#27ae60';
                    } else {
                        msg.textContent = 'Select a voucher option to apply a discount.';
                        msg.style.color = '#666';
                    }
                });
        }

        function formatMoney(amount) {
            return new Intl.NumberFormat('en-US').format(Math.round(amount)) + ' TWD';
        }
    </script>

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

            <input type="hidden" name="voucher_count" id="hidden-voucher-count" value="<?= e($voucher_result['count']) ?>">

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
                <select name="payment_method" id="payment-method-select" onchange="toggleCreditCardFields()">
                    <option value="cash_on_delivery">Cash on Delivery</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="credit_card">Credit Card</option>
                </select>
            </div>

            <div id="credit-card-fields" class="card" style="display: none; margin-top: 15px; padding: 20px; max-width: 450px; background-color: #fcfcfc; border: 1px solid #ddd; border-radius: 4px;">
                <h3 style="margin-top: 0; color: #333;">Credit Card Information</h3>

                <div class="form-row" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Cardholder Name</label>
                    <input type="text" name="card_name" id="card_name" placeholder="" style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>

                <div class="form-row" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Card Number</label>
                    <input type="text" name="card_number" id="card_number" placeholder="xxxx xxxx xxxx xxxx" maxlength="19" style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>

                <div style="display: flex; gap: 15px;">
                    <div class="form-row" style="flex: 1;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Expiration Date</label>
                        <input type="text" name="card_expiry" id="card_expiry" placeholder="MM/YY" maxlength="5" style="width: 100%; padding: 8px; box-sizing: border-box;">
                    </div>
                    <div class="form-row" style="flex: 1;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">CVV</label>
                        <input type="password" name="card_cvv" id="card_cvv" placeholder="xxx" maxlength="3" style="width: 100%; padding: 8px; box-sizing: border-box;">
                    </div>
                </div>
            </div>

            <script>
            function toggleCreditCardFields() {
                const select = document.getElementById('payment-method-select');
                const fieldsBlock = document.getElementById('credit-card-fields');

                const cardName = document.getElementById('card_name');
                const cardNumber = document.getElementById('card_number');
                const cardExpiry = document.getElementById('card_expiry');
                const cardCvv = document.getElementById('card_cvv');

                if (select.value === 'credit_card') {
                    fieldsBlock.style.display = 'block';
                    cardName.required = true;
                    cardNumber.required = true;
                    cardExpiry.required = true;
                    cardCvv.required = true;
                } else {
                    fieldsBlock.style.display = 'none';
                    cardName.required = false;
                    cardNumber.required = false;
                    cardExpiry.required = false;
                    cardCvv.required = false;
                }
            }
            </script>

            <button type="submit" class="btn btn-success" style="margin-top: 20px;">
                Place Order
            </button>
            </form>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
