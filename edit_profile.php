<?php
/**
 * File: edit_profile.php
 * Function: Allow logged-in users to update their personal information securely
 */

// 1. Include core initialization
require_once 'includes/init.php';

// Strict Authentication Check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success_message = "";

// 2. Handle Form Submission (POST Request to UPDATE profile)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Check CSRF Token security
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security token mismatch. Please refresh the page and try again.";
    } else {
        // Collect and sanitize inputs
        $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
        $phone     = isset($_POST['phone']) ? trim($_POST['phone']) : '';

        // Validation Rules
        if (empty($full_name)) {
            $errors[] = "Full Name cannot be empty.";
        }

        // Process Update if no validation errors
        if (empty($errors)) {
            try {
                // Execute secure raw UPDATE statement via PDO Prepared Statements
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = :full_name, phone = :phone 
                    WHERE user_id = :user_id
                ");
                
                $result = $stmt->execute([
                    ':full_name' => $full_name,
                    ':phone'     => $phone,
                    ':user_id'   => $user_id
                ]);

                if ($result) {
                    // Redirect back to profile.php with a success flag
                    header('Location: profile.php?update=success');
                    exit;
                } else {
                    $errors[] = "Failed to update profile. Please try again.";
                }
            } catch (PDOException $e) {
                error_log("Profile Update Error: " . $e->getMessage());
                $errors[] = "A database error occurred while saving your changes.";
            }
        }
    }
}

// 3. Fetch current user data to pre-fill the form (GET Request)
try {
    $fetch_stmt = $pdo->prepare("SELECT full_name, phone FROM users WHERE user_id = :user_id LIMIT 1");
    $fetch_stmt->execute([':user_id' => $user_id]);
    $current_user = $fetch_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current_user) {
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Profile Edit Load Error: " . $e->getMessage());
    die("A database error occurred while loading form data.");
}

// 4. Render Layout View
$page_title = "Edit My Profile";
include 'includes/header.php';
?>

<div style="max-width: 500px; margin: 40px auto; padding: 25px; border: 1px solid #ddd; border-radius: 8px; font-family: sans-serif; background: #fff;">
    
    <h2>Edit Profile Information</h2>
    <p style="color: #666; font-size: 14px;">Update your personal contact details below.</p>

    <?php if (!empty($errors)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
            <ul style="margin: 0; padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="edit_profile.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Full Name</label>
            <input type="text" name="full_name" value="<?= e($current_user['full_name'] ?? '') ?>" style="width: 100%; padding: 8px; box-sizing: border-box;" required>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Phone Number</label>
            <input type="text" name="phone" value="<?= e($current_user['phone'] ?? '') ?>" style="width: 100%; padding: 8px; box-sizing: border-box;">
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center;">
            <a href="profile.php" style="text-decoration: none; color: #666;">Cancel</a>
            <button type="submit" style="background: #007bff; color: #fff; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">Save Changes</button>
        </div>
    </form>
</div>

<?php 
include 'includes/footer.php'; 
?>