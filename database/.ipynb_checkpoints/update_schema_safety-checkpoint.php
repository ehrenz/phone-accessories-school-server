<?php
require_once 'includes/init.php';

try {
    // Add status column to reviews if it doesn't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM reviews LIKE 'status'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE reviews ADD COLUMN status VARCHAR(20) DEFAULT 'approved' AFTER product_id");
        echo "Added 'status' column to reviews table.\n";
    } else {
        echo "'status' column already exists in reviews table.\n";
    }

    echo "Schema update completed successfully.\n";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage() . "\n";
}
