<?php
/**
 * File: profile.php
 * Function: Display logged-in user's profile information securely using the database view v_user_profiles
 */

// 1. Include core initialization
require_once 'includes/init.php';

// Strict Authentication Check: Redirect to login page if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_profile = null;
$error_message = "";

// 2. Fetch User Profile from v_user_profiles view
try {
    // Using PDO Prepared Statement to prevent SQL Injection
    $stmt = $pdo->prepare("SELECT * FROM v_user_profiles WHERE user_id = :user_id LIMIT 1");
    $stmt->execute([':user_id' => $user_id]);
    $user_profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user_profile) {
        $error_message = "User profile records could not be found. Please contact support.";
    }
} catch (PDOException $e) {
    error_log("Profile Fetch Error: " . $e->getMessage());
    $error_message = "A database error occurred while loading your profile.";
}

// 3. Render Layout View
$page_title = "My Profile - Phone Accessories Shop";
include 'includes/header.php';
?>

<div style="max-width: 600px; margin: 40px auto; padding: 25px; border: 1px solid #ddd; border-radius: 8px; font-family: sans-serif; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
    
    <h2 style="border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-top: 0; display: flex; justify-content: space-between; align-items: center;">
        <span>Account Profile</span>
        <div>
            <a href="addresses.php" style="background: #28a745; color: #fff; text-decoration: none; padding: 5px 12px; border-radius: 4px; font-size: 14px; font-weight: normal; margin-right: 10px;">Manage Addresses</a>
            <a href="edit_profile.php" style="background: #007bff; color: #fff; text-decoration: none; padding: 5px 12px; border-radius: 4px; font-size: 14px; font-weight: normal;">Edit Profile</a>
        </div>
    </h2>

    <?php if (isset($_GET['update']) && $_GET['update'] === 'success'): ?>
        <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 4px; margin-bottom: 20px;">
            Profile updated successfully!
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 4px; margin-bottom: 20px;">
            <?= e($error_message) ?>
        </div>
    <?php else: ?>
        
        <div style="margin-bottom: 25px;">
            <h3 style="color: #333; font-size: 18px; margin-bottom: 10px;">Personal Information</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 8px 0; color: #666; width: 35%; font-weight: bold;">Full Name:</td>
                    <td style="padding: 8px 0; color: #111;"><?= e($user_profile['full_name'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0; color: #666; font-weight: bold;">Email Address:</td>
                    <td style="padding: 8px 0; color: #111;"><?= e($user_profile['email'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0; color: #666; font-weight: bold;">Phone Number:</td>
                    <td style="padding: 8px 0; color: #111;"><?= e($user_profile['phone'] ?? 'Not provided') ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0; color: #666; font-weight: bold;">Account Role:</td>
                    <td style="padding: 8px 0; color: #111;"><span style="background: #e2e3e5; padding: 3px 8px; border-radius: 3px; font-size: 12px; text-transform: uppercase;"><?= e($user_profile['role'] ?? 'customer') ?></span></td>
                </tr>
            </table>
        </div>

        <div style="margin-bottom: 20px; padding-top: 15px; border-top: 1px solid #eee;">
            <h3 style="color: #333; font-size: 18px; margin-bottom: 10px;">Primary Shipping Address</h3>
            
            <?php if (!empty($user_profile['street']) || !empty($user_profile['city'])): ?>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 8px 0; color: #666; width: 35%; font-weight: bold;">Street Address:</td>
                        <td style="padding: 8px 0; color: #111;"><?= e($user_profile['street']) ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #666; font-weight: bold;">City / Province:</td>
                        <td style="padding: 8px 0; color: #111;"><?= e($user_profile['city']) ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #666; font-weight: bold;">Country:</td>
                        <td style="padding: 8px 0; color: #111;"><?= e($user_profile['country'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #666; font-weight: bold;">Postal Code:</td>
                        <td style="padding: 8px 0; color: #111;"><?= e($user_profile['postal_code'] ?? 'N/A') ?></td>
                    </tr>
                </table>
            <?php else: ?>
                <p style="color: #856404; background: #fff3cd; padding: 10px; border-radius: 4px; font-size: 14px; margin: 0;">
                    You haven't set a default shipping address yet. You can add one during checkout.
                </p>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</div>

<?php 
include 'includes/footer.php'; 
?>