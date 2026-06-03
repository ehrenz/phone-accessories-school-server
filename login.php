<?php
/**
 * File: login.php
 * Function: User Login with secure session handling, password verification, and login timestamp update
 */

// 1. Include core initialization
require_once 'includes/init.php';

// Redirect to homepage if user is already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];

// 2. Handle Login Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF Token security
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security token mismatch. Please refresh the page and try again.";
    } else {
        // Collect and trim inputs
        $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        // Validation
        if (empty($email) || empty($password)) {
            $errors[] = "Both email and password fields are required.";
        }

        if (empty($errors)) {
            try {
                // Fetch user by email using PDO Prepared Statement
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();

                // Verify user existence and password hash matches
                if ($user && password_verify($password, $user['password_hash'])) {
                    
                    // Check if account is suspended or deleted
                    if ($user['status'] === 'disabled' || $user['status'] === 'deleted') {
                        $errors[] = "Your account is disabled or deleted. Please contact support.";
                    } else {
                        // Regenerate session ID to prevent Session Fixation attacks
                        session_regenerate_id(true);

                        // Store essential user data into Session (strictly Auth State + ID per Phase 1 rules)
                        $_SESSION['user_id']   = $user['user_id'];
                        $_SESSION['role']      = $user['role'];

                        // Update last_login timestamp in database
                        $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = :user_id");
                        $update_stmt->execute([':user_id' => $user['user_id']]);

                        // Redirect to admin dashboard if they are an admin, else homepage
                        if ($user['role'] === 'admin') {
                            header('Location: admin/index.php');
                        } else {
                            header('Location: index.php');
                        }
                        exit;
                    }
                } else {
                    // Generic error message for security (don't reveal if email or password was wrong)
                    $errors[] = "Invalid email address or password.";
                }
            } catch (PDOException $e) {
                error_log("Login Error: " . $e->getMessage());
                $errors[] = "Database error occurred. Please try again later.";
            }
        }
    }
}

// 3. Render Layout View
$page_title = "Login To Your Account";
include 'includes/header.php';
?>

<div style="max-width: 400px; margin: 40px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; font-family: sans-serif;">
    <h2>Login</h2>
    <p style="color: #666; font-size: 14px;">Please enter your credentials to log in.</p>

    <?php if (!empty($errors)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
            <ul style="margin: 0; padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px;">Email Address</label>
            <input type="email" name="email" value="<?= isset($email) ? e($email) : '' ?>" style="width: 100%; padding: 8px; box-sizing: border-box;" required>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 5px;">Password</label>
            <input type="password" name="password" style="width: 100%; padding: 8px; box-sizing: border-box;" required>
        </div>

        <button type="submit" style="background: #28a745; color: #fff; padding: 10px 15px; border: none; border-radius: 3px; cursor: pointer; width: 100%;">Login</button>
    </form>

    <p style="margin-top: 15px; text-align: center; font-size: 14px;">
        Don't have an account? <a href="register.php" style="text-decoration: none; color: #007bff;">Register here</a>
    </p>
</div>

<?php 
include 'includes/footer.php'; 
?>