<?php
require_once 'includes/customer_auth.php';

function uuidv4() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

if (isset($_SESSION['csrf_token'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        header('Location: checkout.php?error=' . urlencode('Security token mismatch. Please refresh and try again.'));
        exit;
    }
}

$user_id = $_SESSION['user_id'];
$address_id = $_POST['address_id'] ?? '';
$delivery_method = $_POST['delivery_method'] ?? 'standard';
$payment_method = $_POST['payment_method'] ?? 'cash_on_delivery';
$voucher_count = isset($_POST['voucher_count']) ? (int)$_POST['voucher_count'] : 0;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id]);
    $cart = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cart) {
        throw new Exception('Cart not found.');
    }

    $cart_id = $cart['cart_id'];

    if ($address_id === '') {
        throw new Exception('Please select a shipping address.');
    }

    $stmt = $pdo->prepare("
        SELECT address_id
        FROM addresses
        WHERE address_id = :address_id
        AND user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([
        ':address_id' => $address_id,
        ':user_id' => $user_id
    ]);
    $address = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$address) {
        throw new Exception('Invalid shipping address.');
    }

    if (!in_array($delivery_method, ['standard', 'pickup'])) {
        throw new Exception('Invalid delivery method.');
    }

    if (!in_array($payment_method, ['cash_on_delivery', 'bank_transfer', 'credit_card'])) {
        throw new Exception('Invalid payment method.');
    }

    $stmt = $pdo->prepare("
        SELECT 
            ci.cart_item_id,
            ci.product_id,
            ci.quantity,
            p.category_id,
            p.name,
            p.base_price,
            p.status,
            i.quantity AS stock_quantity
        FROM cart_items ci
        INNER JOIN products p ON ci.product_id = p.product_id
        INNER JOIN inventory i ON p.product_id = i.product_id
        WHERE ci.cart_id = :cart_id
        AND ci.saved_for_later = 0
        FOR UPDATE
    ");
    $stmt->execute([':cart_id' => $cart_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cart_items)) {
        throw new Exception('Cart is empty.');
    }

    foreach ($cart_items as &$item) {
        $item = apply_promo_pricing($pdo, $item);
        $item['unit_price'] = $item['promo_price'];
        $item['line_total'] = (float)$item['unit_price'] * (int)$item['quantity'];
    }
    unset($item);

    $subtotal = 0;
    foreach ($cart_items as $item) {
        if ($item['status'] !== 'active') {
            throw new Exception($item['name'] . ' is not available.');
        }

        if ((int)$item['quantity'] < 1) {
            throw new Exception('Invalid quantity for ' . $item['name'] . '.');
        }

        if ((int)$item['stock_quantity'] < (int)$item['quantity']) {
            throw new Exception($item['name'] . ' does not have enough stock.');
        }

        $subtotal += (float)$item['line_total'];
    }

    $coupon_id = null;
    $voucher_result = calculate_voucher_discount($pdo, $user_id, $subtotal, $voucher_count);

    if ($voucher_result['error'] !== '') {
        throw new Exception($voucher_result['error']);
    }

    $discount = $voucher_result['amount'];
    $total = $subtotal - $discount;

    $payment_expired_at = null;
    if ($payment_method === 'bank_transfer') {
        $payment_expired_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
    }

    $payment_status = 'pending'; 
    $transaction_id = null;
    $paid_at = null;
    $order_status = 'pending';

    if ($payment_method === 'credit_card') {
        $card_name = $_POST['card_name'] ?? '';
        $card_number = $_POST['card_number'] ?? '';
        $card_expiry = $_POST['card_expiry'] ?? '';
        $card_cvv = $_POST['card_cvv'] ?? '';

        $clean_card_num = preg_replace('/\s+/', '', $card_number);
        
        if (strlen($clean_card_num) >= 15 && strlen($card_cvv) === 3) {
            $payment_status = 'completed';
            $transaction_id = 'TXN-' . strtoupper(substr(md5(uniqid()), 0, 12));
            $paid_at = date('Y-m-d H:i:s'); 
            $order_status = 'paid';
        } else {
            throw new Exception('Invalid credit card details entered.');
        }
    }

    $order_id = uuidv4();

    $stmt = $pdo->prepare("
        INSERT INTO orders
        (
            order_id,
            user_id,
            address_id,
            coupon_id,
            status,
            delivery_method,
            subtotal,
            discount,
            total,
            visible_to_user,
            payment_expired_at
        )
        VALUES
        (
            :order_id,
            :user_id,
            :address_id,
            :coupon_id,
            :status,
            :delivery_method,
            :subtotal,
            :discount,
            :total,
            1,
            :payment_expired_at
        )
    ");
    $stmt->execute([
        ':order_id' => $order_id,
        ':user_id' => $user_id,
        ':address_id' => $address_id,
        ':coupon_id' => $coupon_id,
        ':status' => $order_status,
        ':delivery_method' => $delivery_method,
        ':subtotal' => $subtotal,
        ':discount' => $discount,
        ':total' => $total,
        ':payment_expired_at' => $payment_expired_at
    ]);

    if ((int)$voucher_result['count'] > 0) {
        $stmt = $pdo->prepare("
            SELECT voucher_id
            FROM user_vouchers
            WHERE user_id = :user_id
            AND is_used = 0
            ORDER BY created_at ASC
            LIMIT " . (int)$voucher_result['count'] . "
            FOR UPDATE
        ");
        $stmt->execute([':user_id' => $user_id]);
        $selected_vouchers = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($selected_vouchers) !== (int)$voucher_result['count']) {
            throw new Exception('Unable to reserve selected vouchers.');
        }

        $stmt = $pdo->prepare("
            UPDATE user_vouchers
            SET is_used = 1,
                used_at = CURRENT_TIMESTAMP,
                order_id_used = :order_id
            WHERE voucher_id = :voucher_id
            AND user_id = :user_id
            AND is_used = 0
        ");

        foreach ($selected_vouchers as $voucher_id) {
            $stmt->execute([
                ':order_id' => $order_id,
                ':voucher_id' => $voucher_id,
                ':user_id' => $user_id
            ]);
        }
    }

    foreach ($cart_items as $item) {
        $stmt = $pdo->prepare("
            INSERT INTO order_items
            (
                order_item_id,
                order_id,
                product_id,
                quantity,
                unit_price
            )
            VALUES
            (
                :order_item_id,
                :order_id,
                :product_id,
                :quantity,
                :unit_price
            )
        ");
        $stmt->execute([
            ':order_item_id' => uuidv4(),
            ':order_id' => $order_id,
            ':product_id' => $item['product_id'],
            ':quantity' => $item['quantity'],
            ':unit_price' => $item['unit_price']
        ]);

        $stmt = $pdo->prepare("
            UPDATE inventory
            SET quantity = quantity - :quantity,
                updated_at = CURRENT_TIMESTAMP
            WHERE product_id = :product_id
            AND quantity >= :quantity
        ");
        $stmt->execute([
            ':quantity' => $item['quantity'],
            ':product_id' => $item['product_id']
        ]);

        if ($stmt->rowCount() === 0) {
            throw new Exception($item['name'] . ' inventory update failed.');
        }
    }

    $payment_id = uuidv4();

    $stmt = $pdo->prepare("
        INSERT INTO payments
        (
            payment_id,
            order_id,
            payment_method,
            payment_status,
            amount,
            transaction_id,
            paid_at,
            refund_amount,
            refund_at
        )
        VALUES
        (
            :payment_id,
            :order_id,
            :payment_method,
            :payment_status,
            :amount,
            :transaction_id,
            :paid_at,
            0,
            NULL
        )
    ");
    $stmt->execute([
        ':payment_id' => $payment_id,
        ':order_id' => $order_id,
        ':payment_method' => $payment_method,
        ':payment_status' => $payment_status,
        ':amount' => $total,
        ':transaction_id' => $transaction_id,
        ':paid_at' => $paid_at
    ]);

    $stmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE cart_id = :cart_id
        AND saved_for_later = 0
    ");
    $stmt->execute([':cart_id' => $cart_id]);

    $stmt = $pdo->prepare("
        UPDATE carts
        SET updated_at = CURRENT_TIMESTAMP
        WHERE cart_id = :cart_id
    ");
    $stmt->execute([':cart_id' => $cart_id]);

    $pdo->commit();

    header('Location: checkout_success.php?order_id=' . urlencode($order_id));
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Process Order Error: ' . $e->getMessage());

    header('Location: checkout.php?error=' . urlencode($e->getMessage()));
    exit;
}