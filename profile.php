<?php
/**
 * File: profile.php
 * Function: Display logged-in user's profile information securely using the database view v_user_profiles
 */

// 1. Include core initialization
require_once 'includes/customer_auth.php';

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

<div class="card" style="max-width: 600px; margin: 40px auto;">
    
    <h2 style="padding-bottom: 15px; margin-top: 0; display: flex; justify-content: space-between; align-items: center; font-size: 32px; font-weight: 900; flex-wrap: wrap; gap: 15px;">
        <span style="line-height: 1.1;">Account Profile</span>
        <div style="display: flex; gap: 10px; align-items: center;">
            <a href="addresses.php" class="btn btn-success" style="font-size: 11px; padding: 0 16px; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; min-height: 44px; min-width: 140px; text-align: center;">MANAGE ADDRESSES</a>
            <a href="edit_profile.php" class="btn" style="font-size: 11px; padding: 0 16px; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; min-height: 44px; min-width: 120px; text-align: center;">EDIT PROFILE</a>
        </div>
    </h2>

    <?php if (isset($_GET['update']) && $_GET['update'] === 'success'): ?>
        <div class="success">
            Profile updated successfully!
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="error">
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
                <p class="warning" style="font-size: 14px; margin: 0;">
                    You haven't set a default shipping address yet. You can add one during checkout.
                </p>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</div>

<?php 
include 'includes/footer.php'; 
?>
