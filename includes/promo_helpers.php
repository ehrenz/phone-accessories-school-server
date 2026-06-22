<?php

if (!function_exists('uuidv4_promo')) {
    function uuidv4_promo() {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

function get_active_promotion_for_product($pdo, $product_id, $category_id) {
    $stmt = $pdo->prepare("
        SELECT promotion_id, promotion_name, discount_percent, target_type
        FROM promotions
        WHERE is_active = 1
        AND start_date <= CURRENT_TIMESTAMP
        AND end_date >= CURRENT_TIMESTAMP
        AND (
            (target_type = 'product' AND target_id = :product_id)
            OR (target_type = 'category' AND target_id = :category_id)
        )
        ORDER BY
            CASE WHEN target_type = 'product' THEN 0 ELSE 1 END,
            discount_percent DESC,
            created_at DESC
        LIMIT 1
    ");
    $stmt->execute([
        ':product_id' => $product_id,
        ':category_id' => $category_id
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function apply_promo_pricing($pdo, $product) {
    $base_price = max(0, (float)$product['base_price']);
    $product['original_price'] = $base_price;
    $product['promo_price'] = $base_price;
    $product['promo_discount_percent'] = 0;
    $product['promotion_name'] = null;
    $product['has_promo'] = false;

    if (empty($product['product_id']) || empty($product['category_id'])) {
        return $product;
    }

    $promotion = get_active_promotion_for_product($pdo, $product['product_id'], $product['category_id']);

    if ($promotion) {
        $discount_percent = max(0, min(100, (float)$promotion['discount_percent']));
        $promo_price = $base_price * (1 - ($discount_percent / 100));

        $product['promo_price'] = max(0, $promo_price);
        $product['promo_discount_percent'] = $discount_percent;
        $product['promotion_name'] = $promotion['promotion_name'];
        $product['has_promo'] = $product['promo_price'] < $base_price;
    }

    return $product;
}

function get_cart_items_with_promo_pricing($pdo, $cart_id, $saved_for_later = 0) {
    $stmt = $pdo->prepare("
        SELECT
            ci.cart_item_id,
            ci.cart_id,
            ci.product_id,
            ci.quantity,
            ci.saved_for_later,
            p.category_id,
            p.name,
            p.base_price,
            p.status,
            COALESCE(i.quantity, 0) AS stock_quantity,
            pi.url AS image_url
        FROM cart_items ci
        INNER JOIN products p ON ci.product_id = p.product_id
        LEFT JOIN inventory i ON p.product_id = i.product_id
        LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
            AND pi.is_primary = 1
        WHERE ci.cart_id = :cart_id
        AND ci.saved_for_later = :saved_for_later
        ORDER BY p.name ASC
    ");
    $stmt->execute([
        ':cart_id' => $cart_id,
        ':saved_for_later' => $saved_for_later
    ]);

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as &$item) {
        $item = apply_promo_pricing($pdo, $item);
        $item['unit_price'] = $item['promo_price'];
        $item['line_total'] = (float)$item['unit_price'] * (int)$item['quantity'];
    }
    unset($item);

    return $items;
}

function calculate_cart_subtotal($cart_items) {
    $subtotal = 0;

    foreach ($cart_items as $item) {
        $subtotal += (float)$item['line_total'];
    }

    return $subtotal;
}

function get_voucher_settings($pdo) {
    $stmt = $pdo->query("
        SELECT *
        FROM voucher_settings
        ORDER BY setting_id ASC
        LIMIT 1
    ");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        $stmt = $pdo->prepare("
            INSERT INTO voucher_settings (spending_threshold, voucher_percent, max_stack_percent, min_purchase_amount, is_active)
            VALUES (2000, 5, 20, 0, 1)
        ");
        $stmt->execute();

        return [
            'setting_id' => $pdo->lastInsertId(),
            'spending_threshold' => 2000,
            'voucher_percent' => 5,
            'max_stack_percent' => 20,
            'min_purchase_amount' => 0,
            'min_purchase_1_voucher' => 500,
            'min_purchase_2_vouchers' => 1000,
            'min_purchase_3_vouchers' => 1500,
            'min_purchase_4_vouchers' => 2000,
            'is_active' => 1
        ];
    }

    return $settings;
}

function get_voucher_min_purchase_for_count($settings, $count) {
    $count = max(0, min(4, (int)$count));

    if ($count <= 0) {
        return 0;
    }

    $key = 'min_purchase_' . $count . ($count === 1 ? '_voucher' : '_vouchers');

    if (isset($settings[$key])) {
        return max(0, (float)$settings[$key]);
    }

    return max(0, (float)($settings['min_purchase_amount'] ?? 0));
}

function get_user_reward_summary($pdo, $user_id) {
    $settings = get_voucher_settings($pdo);
    $threshold = max(1, (float)$settings['spending_threshold']);

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0)
        FROM orders
        WHERE user_id = :user_id
        AND status = 'completed'
    ");
    $stmt->execute([':user_id' => $user_id]);
    $lifetime_spending = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS created_count,
            SUM(CASE WHEN is_used = 0 THEN 1 ELSE 0 END) AS available_count,
            SUM(CASE WHEN is_used = 1 THEN 1 ELSE 0 END) AS used_count
        FROM user_vouchers
        WHERE user_id = :user_id
    ");
    $stmt->execute([':user_id' => $user_id]);
    $voucher_counts = $stmt->fetch(PDO::FETCH_ASSOC);

    $earned_vouchers = (int)floor($lifetime_spending / $threshold);
    $created_vouchers = (int)($voucher_counts['created_count'] ?? 0);
    $available_vouchers = (int)($voucher_counts['available_count'] ?? 0);
    $used_vouchers = (int)($voucher_counts['used_count'] ?? 0);
    $claimable_vouchers = max(0, $earned_vouchers - $created_vouchers);
    $progress = fmod($lifetime_spending, $threshold);

    return [
        'settings' => $settings,
        'lifetime_spending' => $lifetime_spending,
        'earned_vouchers' => $earned_vouchers,
        'created_vouchers' => $created_vouchers,
        'available_vouchers' => $available_vouchers,
        'used_vouchers' => $used_vouchers,
        'claimable_vouchers' => $claimable_vouchers,
        'progress' => $progress,
        'remaining_to_next' => max(0, $threshold - $progress)
    ];
}

function claim_user_vouchers($pdo, $user_id) {
    $summary = get_user_reward_summary($pdo, $user_id);
    $claimable = (int)$summary['claimable_vouchers'];

    if ($claimable <= 0 || (int)$summary['settings']['is_active'] !== 1) {
        return 0;
    }

    $created = 0;
    $created_before = (int)$summary['created_vouchers'];
    $voucher_percent = (float)$summary['settings']['voucher_percent'];
    $threshold = (float)$summary['settings']['spending_threshold'];

    $stmt = $pdo->prepare("
        INSERT INTO user_vouchers (voucher_id, user_id, voucher_percent, is_used, earned_from_threshold)
        VALUES (:voucher_id, :user_id, :voucher_percent, 0, :earned_from_threshold)
    ");

    for ($i = 1; $i <= $claimable; $i++) {
        $stmt->execute([
            ':voucher_id' => uuidv4_promo(),
            ':user_id' => $user_id,
            ':voucher_percent' => $voucher_percent,
            ':earned_from_threshold' => ($created_before + $i) * $threshold
        ]);
        $created++;
    }

    return $created;
}

function calculate_voucher_discount($pdo, $user_id, $subtotal, $requested_count) {
    $settings = get_voucher_settings($pdo);
    $requested_count = max(0, (int)$requested_count);
    $voucher_percent = max(0, (float)$settings['voucher_percent']);
    $max_stack_percent = max(0, (float)$settings['max_stack_percent']);
    $min_purchase_amount = get_voucher_min_purchase_for_count($settings, $requested_count);

    if ((int)$settings['is_active'] !== 1 || $requested_count === 0) {
        return ['count' => 0, 'percent' => 0, 'amount' => 0, 'error' => ''];
    }

    if ($requested_count > 4) {
        return ['count' => 0, 'percent' => 0, 'amount' => 0, 'error' => 'You can use at most 4 vouchers per order.'];
    }

    if ($subtotal < $min_purchase_amount) {
        return ['count' => 0, 'percent' => 0, 'amount' => 0, 'error' => 'Order subtotal does not meet the voucher minimum purchase amount.'];
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM user_vouchers
        WHERE user_id = :user_id
        AND is_used = 0
    ");
    $stmt->execute([':user_id' => $user_id]);
    $available = (int)$stmt->fetchColumn();

    if ($requested_count > $available) {
        return ['count' => 0, 'percent' => 0, 'amount' => 0, 'error' => 'You do not have enough unused vouchers.'];
    }

    $discount_percent = min($max_stack_percent, $requested_count * $voucher_percent);

    if ($discount_percent > 20) {
        return ['count' => 0, 'percent' => 0, 'amount' => 0, 'error' => 'Voucher discount cannot exceed 20%.'];
    }

    $discount = min($subtotal, $subtotal * ($discount_percent / 100));

    return [
        'count' => $requested_count,
        'percent' => $discount_percent,
        'amount' => $discount,
        'error' => ''
    ];
}
