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
$success_message = "";
$reward_summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'claim_vouchers') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = 'Security token mismatch. Please refresh and try again.';
    } else {
        try {
            $claimed = claim_user_vouchers($pdo, $user_id);
            $success_message = $claimed > 0
                ? $claimed . ' voucher(s) claimed successfully.'
                : 'No vouchers are currently claimable.';
        } catch (PDOException $e) {
            error_log('Claim Voucher Error: ' . $e->getMessage());
            $error_message = 'Unable to claim vouchers.';
        }
    }
}

// 2. Fetch User Profile from v_user_profiles view
try {
    // Using PDO Prepared Statement to prevent SQL Injection
    $stmt = $pdo->prepare("SELECT * FROM v_user_profiles WHERE user_id = :user_id LIMIT 1");
    $stmt->execute([':user_id' => $user_id]);
    $user_profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user_profile) {
        $error_message = "User profile records could not be found. Please contact support.";
    }

    $reward_summary = get_user_reward_summary($pdo, $user_id);
} catch (PDOException $e) {
    error_log("Profile Fetch Error: " . $e->getMessage());
    $error_message = "A database error occurred while loading your profile.";
}

// 3. Render Layout View
$page_title = "My Profile - Phone Accessories Shop";
include 'includes/header.php';
?>

<div class="profile-layout">
<div class="card profile-card">
    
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

    <?php if ($success_message !== ''): ?>
        <div class="success">
            <?= e($success_message) ?>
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

<?php if (empty($error_message) && $reward_summary): ?>
    <aside class="reward-panel">
        <div class="reward-panel-heading">
            <div>
                <span class="reward-eyebrow">PAS Rewards</span>
                <h2>Voucher Progress</h2>
            </div>
            <?php if ((int)$reward_summary['claimable_vouchers'] > 0): ?>
                <span class="reward-dot" title="Spending milestone reached. You have new vouchers to claim."></span>
            <?php endif; ?>
        </div>

        <div class="reward-stat-main">
            <span>Lifetime Spending</span>
            <strong><?= format_money($reward_summary['lifetime_spending']) ?></strong>
        </div>

        <?php
            $threshold = max(1, (float)$reward_summary['settings']['spending_threshold']);
            $progress_percent = min(100, ((float)$reward_summary['progress'] / $threshold) * 100);
        ?>
        <div class="reward-progress-track">
            <div style="width: <?= e($progress_percent) ?>%;"></div>
        </div>

        <p class="reward-progress-copy">
            <?= format_money($reward_summary['progress']) ?> / <?= format_money($threshold) ?> toward your next 5% voucher.
        </p>

        <div class="reward-grid">
            <div>
                <span>Available</span>
                <strong><?= e($reward_summary['available_vouchers']) ?></strong>
            </div>
            <div>
                <span>More Needed</span>
                <strong><?= format_money($reward_summary['remaining_to_next']) ?></strong>
            </div>
        </div>

        <?php if ((int)$reward_summary['claimable_vouchers'] > 0): ?>
            <form method="POST" class="reward-claim-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="claim_vouchers">
                <button type="submit" class="btn btn-success">
                    Claim <?= e($reward_summary['claimable_vouchers']) ?> Voucher<?= (int)$reward_summary['claimable_vouchers'] === 1 ? '' : 's' ?>
                </button>
            </form>
        <?php endif; ?>
    </aside>
<?php endif; ?>
</div>

<style>
    .profile-layout {
        align-items: start;
        display: grid;
        gap: 24px;
        grid-template-columns: minmax(0, 600px) minmax(280px, 360px);
        justify-content: center;
        margin: 40px auto;
        max-width: 1000px;
    }

    .profile-card {
        margin: 0;
        max-width: none;
    }

    .reward-panel {
        background: #111;
        border: 1px solid #111;
        color: #fff;
        padding: 24px;
        position: sticky;
        top: 20px;
    }

    .reward-panel-heading {
        align-items: start;
        display: flex;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
    }

    .reward-eyebrow {
        color: #e74c3c;
        display: block;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.08em;
        margin-bottom: 6px;
        text-transform: uppercase;
    }

    .reward-panel h2 {
        color: #fff;
        font-size: 28px;
        margin: 0;
    }

    .reward-dot {
        background: #dc3545;
        border-radius: 50%;
        display: inline-block;
        height: 10px;
        width: 10px;
    }

    .reward-stat-main {
        border-top: 1px solid rgba(255,255,255,0.18);
        padding-top: 18px;
    }

    .reward-stat-main span,
    .reward-grid span {
        color: #bbb;
        display: block;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 6px;
        text-transform: uppercase;
    }

    .reward-stat-main strong {
        display: block;
        font-size: 34px;
        line-height: 1;
    }

    .reward-progress-track {
        background: rgba(255,255,255,0.16);
        height: 8px;
        margin: 22px 0 10px;
        overflow: hidden;
    }

    .reward-progress-track div {
        background: #e74c3c;
        height: 100%;
    }

    .reward-progress-copy {
        color: #ddd;
        font-size: 14px;
        line-height: 1.5;
        margin: 0 0 18px;
    }

    .reward-grid {
        display: grid;
        gap: 12px;
        grid-template-columns: 1fr 1fr;
        margin-bottom: 18px;
    }

    .reward-grid div {
        border: 1px solid rgba(255,255,255,0.18);
        padding: 14px;
    }

    .reward-grid strong {
        color: #fff;
        display: block;
        font-size: 22px;
    }

    .reward-claim-form .btn {
        width: 100%;
    }

    @media (max-width: 900px) {
        .profile-layout {
            grid-template-columns: 1fr;
        }

        .reward-panel {
            position: static;
        }
    }
</style>

<?php 
include 'includes/footer.php'; 
?>
