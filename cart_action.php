<?php
require_once 'includes/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

function uuidv4()
{
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

if (isset($_SESSION['csrf_token'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        header('Location: cart.php?error=csrf');
        exit;
    }
}

$action = $_POST['action'] ?? '';

try {
    $pdo->beginTransaction();

    // Initialize cart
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
        $cart_id = uuidv4();

        $stmt = $pdo->prepare("
            INSERT INTO carts (cart_id, user_id, created_at, updated_at)
            VALUES (:cart_id, :user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([
            ':cart_id' => $cart_id,
            ':user_id' => $user_id
        ]);
    }

    // ADD TO CART
    if ($action === 'add') {
        $product_id = trim($_POST['product_id'] ?? '');
        $quantity = $_POST['quantity'] ?? 1;

        if ($product_id === '' || !ctype_digit((string) $quantity) || (int) $quantity < 1) {
            throw new Exception('Invalid product or quantity.');
        }

        $quantity = (int) $quantity;

        // Check stock
        $stmt = $pdo->prepare("
            SELECT 
                p.product_id,
                p.status,
                COALESCE(i.quantity, 0) AS stock_quantity
            FROM products p
            LEFT JOIN inventory i ON p.product_id = i.product_id
            WHERE p.product_id = :product_id
            LIMIT 1
        ");
        $stmt->execute([':product_id' => $product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product || $product['status'] !== 'active') {
            throw new Exception('Product is not available.');
        }

        if ($quantity > (int) $product['stock_quantity']) {
            $pdo->rollBack();
            header('Location: product_detail.php?id=' . urlencode($product_id) . '&error=stock');
            exit;
        }

        /*
            Requires:
            UNIQUE KEY unique_cart_product (cart_id, product_id)
        */
        $stmt = $pdo->prepare("
            INSERT INTO cart_items 
            (cart_item_id, cart_id, product_id, quantity, saved_for_later)
            VALUES 
            (:cart_item_id, :cart_id, :product_id, :quantity, 0)
            ON DUPLICATE KEY UPDATE 
                quantity = quantity + VALUES(quantity),
                saved_for_later = 0
        ");

        $stmt->execute([
            ':cart_item_id' => uuidv4(),
            ':cart_id' => $cart_id,
            ':product_id' => $product_id,
            ':quantity' => $quantity
        ]);

        // Prevent final quantity from exceeding stock
        $stmt = $pdo->prepare("
            SELECT quantity
            FROM cart_items
            WHERE cart_id = :cart_id
            AND product_id = :product_id
            LIMIT 1
        ");
        $stmt->execute([
            ':cart_id' => $cart_id,
            ':product_id' => $product_id
        ]);
        $cart_item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cart_item && (int) $cart_item['quantity'] > (int) $product['stock_quantity']) {
            $stmt = $pdo->prepare("
                UPDATE cart_items
                SET quantity = :stock_quantity
                WHERE cart_id = :cart_id
                AND product_id = :product_id
            ");
            $stmt->execute([
                ':stock_quantity' => (int) $product['stock_quantity'],
                ':cart_id' => $cart_id,
                ':product_id' => $product_id
            ]);
        }

        $stmt = $pdo->prepare("
            UPDATE carts
            SET updated_at = CURRENT_TIMESTAMP
            WHERE cart_id = :cart_id
        ");
        $stmt->execute([':cart_id' => $cart_id]);

        $pdo->commit();

        header('Location: cart.php?success=added');
        exit;
    }

    // UPDATE CART ITEM
    if ($action === 'update') {
        $cart_item_id = $_POST['cart_item_id'] ?? '';
        $quantity = $_POST['quantity'] ?? '';

        if ($cart_item_id === '' || !ctype_digit((string) $quantity) || (int) $quantity < 1) {
            throw new Exception('Invalid quantity.');
        }

        $quantity = (int) $quantity;

        $stmt = $pdo->prepare("
            SELECT 
                ci.cart_item_id,
                ci.product_id,
                COALESCE(i.quantity, 0) AS stock_quantity
            FROM cart_items ci
            LEFT JOIN inventory i ON ci.product_id = i.product_id
            WHERE ci.cart_item_id = :cart_item_id
            AND ci.cart_id = :cart_id
            LIMIT 1
        ");
        $stmt->execute([
            ':cart_item_id' => $cart_item_id,
            ':cart_id' => $cart_id
        ]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            throw new Exception('Cart item not found.');
        }

        if ($quantity > (int) $item['stock_quantity']) {
            $pdo->rollBack();
            header('Location: cart.php?error=stock');
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE cart_items
            SET quantity = :quantity
            WHERE cart_item_id = :cart_item_id
            AND cart_id = :cart_id
        ");
        $stmt->execute([
            ':quantity' => $quantity,
            ':cart_item_id' => $cart_item_id,
            ':cart_id' => $cart_id
        ]);

        $stmt = $pdo->prepare("
            UPDATE carts
            SET updated_at = CURRENT_TIMESTAMP
            WHERE cart_id = :cart_id
        ");
        $stmt->execute([':cart_id' => $cart_id]);

        $pdo->commit();

        header('Location: cart.php?success=updated');
        exit;
    }

    // REMOVE CART ITEM
    if ($action === 'remove') {
        $cart_item_id = $_POST['cart_item_id'] ?? '';

        if ($cart_item_id === '') {
            throw new Exception('Invalid cart item.');
        }

        $stmt = $pdo->prepare("
            DELETE FROM cart_items
            WHERE cart_item_id = :cart_item_id
            AND cart_id = :cart_id
        ");
        $stmt->execute([
            ':cart_item_id' => $cart_item_id,
            ':cart_id' => $cart_id
        ]);

        $stmt = $pdo->prepare("
            UPDATE carts
            SET updated_at = CURRENT_TIMESTAMP
            WHERE cart_id = :cart_id
        ");
        $stmt->execute([':cart_id' => $cart_id]);

        $pdo->commit();

        header('Location: cart.php?success=removed');
        exit;
    }

    if ($action === 'save_later') {
        $cart_item_id = $_POST['cart_item_id'] ?? '';

        if ($cart_item_id === '') {
            throw new Exception('Invalid cart item.');
        }

        $stmt = $pdo->prepare("
        UPDATE cart_items
        SET saved_for_later = 1
        WHERE cart_item_id = :cart_item_id
        AND cart_id = :cart_id
    ");

        $stmt->execute([
            ':cart_item_id' => $cart_item_id,
            ':cart_id' => $cart_id
        ]);

        $pdo->commit();
        header('Location: cart.php?success=saved_later');
        exit;
    }

    if ($action === 'move_to_cart') {
        $cart_item_id = $_POST['cart_item_id'] ?? '';

        if ($cart_item_id === '') {
            throw new Exception('Invalid cart item.');
        }

        $stmt = $pdo->prepare("
        UPDATE cart_items
        SET saved_for_later = 0
        WHERE cart_item_id = :cart_item_id
        AND cart_id = :cart_id
    ");

        $stmt->execute([
            ':cart_item_id' => $cart_item_id,
            ':cart_id' => $cart_id
        ]);

        $pdo->commit();
        header('Location: cart.php?success=moved_to_cart');
        exit;
    }

    throw new Exception('Invalid cart action.');

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Cart Action Error: ' . $e->getMessage());
    header('Location: cart.php?error=action');
    exit;
}