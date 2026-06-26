<?php
require_once 'includes/init.php';
require_once 'admin/admin_auth.php';

header('Content-Type: application/json');

$category_id = $_POST['category_id'] ?? '';

if (empty($category_id)) {
    echo json_encode(['success' => false, 'series' => []]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT series
        FROM products
        WHERE category_id = :category_id
        AND series IS NOT NULL
        AND series != ''
        AND status = 'active'
        ORDER BY series ASC
    ");
    $stmt->execute([':category_id' => $category_id]);
    $series = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode(['success' => true, 'series' => $series]);
} catch (PDOException $e) {
    error_log("Get Series AJAX Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'series' => []]);
}
