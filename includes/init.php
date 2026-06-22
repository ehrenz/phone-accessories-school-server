<?php
# function: initializes the system, secures the session, and start the session

# 1. initialize display errors for development (you can disable this in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

# 2. secure the session (prevent session ID from JavaScript access)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);

# 3. start the session if it hasn't been started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

# 4. get helper functions and database connection
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/promo_helpers.php';

# 5. auto generate CSRF token to prevent CSRF attacks (if it doesn't exist yet)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
