<?php
require_once __DIR__ . '/init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /phone_accessories/login.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT role, status FROM users WHERE user_id = :user_id LIMIT 1");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $current_user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current_user || $current_user['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['role']);
        header('Location: /phone_accessories/login.php');
        exit;
    }

    $_SESSION['role'] = $current_user['role'];

    if ($current_user['role'] !== 'customer') {
        header('Location: /phone_accessories/admin/index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log('Customer Auth Error: ' . $e->getMessage());
    header('Location: /phone_accessories/login.php');
    exit;
}
