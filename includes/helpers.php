<?php

# function: contains all helper functions for the project

if(!function_exists('e')) {
    function e($value) {
        # if the value is null, return an empty string to prevent PHP 8.x warnings
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

# function to format the price and amount (for example, 1000 becomes 1,000 TWD)
if (!function_exists('format_money')) {
    function format_money($amount) {
        return number_format($amount, 0, ',', ',') . ' TWD';
    }
}

# function to quicly debug data by printing it in a readable format
if(!function_exists('dd')) {
    function dd($data) {
        echo '<pre style="background-color: #111; padding: 15px; border: 1px solid #0f0; border-radius: 5px;">';
        print_r($data);
        echo '</pre>';
        die();
    }
}
function expire_unpaid_orders($pdo) {
    try {
        $pdo->beginTransaction();

        // Find expired unpaid orders
        $stmt = $pdo->prepare("
            SELECT 
                o.order_id
            FROM orders o
            INNER JOIN payments p ON o.order_id = p.order_id
            WHERE o.payment_expired_at IS NOT NULL
            AND o.payment_expired_at < CURRENT_TIMESTAMP
            AND p.payment_status = 'pending'
            AND o.status IN ('pending', 'processing')
            FOR UPDATE
        ");

        $stmt->execute();
        $expired_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($expired_orders as $expired_order) {
            $order_id = $expired_order['order_id'];

            // Restore inventory
            $stmt = $pdo->prepare("
                SELECT product_id, quantity
                FROM order_items
                WHERE order_id = :order_id
            ");
            $stmt->execute([':order_id' => $order_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $stmt = $pdo->prepare("
                    UPDATE inventory
                    SET quantity = quantity + :quantity,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE product_id = :product_id
                ");
                $stmt->execute([
                    ':quantity' => $item['quantity'],
                    ':product_id' => $item['product_id']
                ]);
            }

            // Mark payment as failed
            $stmt = $pdo->prepare("
                UPDATE payments
                SET payment_status = 'failed'
                WHERE order_id = :order_id
                AND payment_status = 'pending'
            ");
            $stmt->execute([':order_id' => $order_id]);

            // Mark order as cancelled
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = 'cancelled'
                WHERE order_id = :order_id
                AND status IN ('pending', 'processing')
            ");
            $stmt->execute([':order_id' => $order_id]);

            $stmt = $pdo->prepare("
                UPDATE user_vouchers
                SET is_used = 0,
                    used_at = NULL,
                    order_id_used = NULL
                WHERE order_id_used = :order_id
            ");
            $stmt->execute([':order_id' => $order_id]);
        }

        $pdo->commit();

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Expire Unpaid Orders Error: ' . $e->getMessage());
    }
}


