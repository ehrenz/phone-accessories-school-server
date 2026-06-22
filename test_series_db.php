<?php
require_once 'config/database.php';

// Test series functionality
echo "=== Testing Series Functionality ===\n\n";

// Check if series column exists
$stmt = $pdo->query("SHOW COLUMNS FROM products WHERE Field = 'series'");
$column_info = $stmt->fetch(PDO::FETCH_ASSOC);

if ($column_info) {
    echo "✓ Series column exists\n";
    echo "  Type: " . $column_info['Type'] . "\n";
} else {
    echo "✗ Series column not found\n";
    exit(1);
}

// Check sample data
echo "\n=== Sample Products with Series ===\n";
$stmt = $pdo->query("SELECT product_id, name, category_id, series FROM products WHERE series IS NOT NULL AND series != '' LIMIT 5");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($products) > 0) {
    foreach ($products as $product) {
        echo "- " . $product['name'] . " (Series: " . $product['series'] . ")\n";
    }
} else {
    echo "No products with series found yet.\n";
}

// Test similar products query (sample)
echo "\n=== Testing Similar Products Query ===\n";
$stmt = $pdo->query("SELECT DISTINCT series FROM products WHERE series IS NOT NULL AND series != '' LIMIT 3");
$series_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (!empty($series_list)) {
    foreach ($series_list as $series) {
        echo "Series: " . $series . "\n";
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM products
            WHERE series = :series
            AND status = 'active'
        ");
        $stmt->execute([':series' => $series]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "  Active products: " . $result['count'] . "\n";
    }
}

echo "\n✓ All database tests passed!\n";
