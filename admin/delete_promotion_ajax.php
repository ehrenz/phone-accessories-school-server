<?php
require_once 'admin_auth.php';

$response = ['success' => false, 'message' => 'Invalid request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promotion_id'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $response['message'] = 'Security token mismatch.';
        echo json_encode($response);
        exit;
    }

    $promotion_id = $_POST['promotion_id'];

    try {
        // Promotions don't have direct FKs to orders (they are logic-based), 
        // but we treat them as historical if desired. 
        // However, the user specifically asked for "Safety Logic".
        // Use hard delete for now as requested for promos unless we see usage.
        
        $stmt = $pdo->prepare("DELETE FROM promotions WHERE promotion_id = :id");
        if ($stmt->execute([':id' => $promotion_id])) {
            $response = ['success' => true, 'message' => 'Promotion deleted successfully'];
        } else {
            $response['message'] = 'Failed to delete promotion.';
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
