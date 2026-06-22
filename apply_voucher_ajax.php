<?php
require_once 'includes/init.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$voucher_count = isset($_GET['count']) ? (int)$_GET['count'] : 0;
$subtotal = isset($_GET['subtotal']) ? (float)$_GET['subtotal'] : 0;

try {
    require_once 'includes/promo_helpers.php';
    
    $voucher_result = calculate_voucher_discount($pdo, $user_id, $subtotal, $voucher_count);
    
    if ($voucher_result['error'] !== '') {
        echo json_encode(['error' => $voucher_result['error']]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'count' => $voucher_result['count'],
        'percent' => $voucher_result['percent'],
        'amount' => $voucher_result['amount'],
        'new_total' => $subtotal - $voucher_result['amount']
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
