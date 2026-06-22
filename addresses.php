<?php
/**
 * File: addresses.php
 * Function: Address Management Dashboard (Full CRUD matched perfectly with DB Schema)
 */

// 1. Include core initialization
require_once 'includes/customer_auth.php';

$user_id = $_SESSION['user_id'];
$errors = [];
$success_message = "";

// 2. Handle CRUD Actions (POST Request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Check CSRF Token security
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security token mismatch. Please refresh the page and try again.";
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        // ACTION A: ADD NEW ADDRESS
        if ($action === 'add') {
            $label       = isset($_POST['label']) ? trim($_POST['label']) : '';
            $street      = isset($_POST['street']) ? trim($_POST['street']) : '';
            $city        = isset($_POST['city']) ? trim($_POST['city']) : '';
            $country     = isset($_POST['country']) ? trim($_POST['country']) : '';
            $postal_code = isset($_POST['postal_code']) ? trim($_POST['postal_code']) : '';

            // Validation based on NOT NULL schema requirements
            if (empty($street) || empty($city) || empty($country)) {
                $errors[] = "Street, City, and Country fields are strictly required.";
            }

            if (empty($errors)) {
                try {
                    // Check if this is the user's first address to set as default
                    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM addresses WHERE user_id = :user_id");
                    $count_stmt->execute([':user_id' => $user_id]);
                    $is_first = ($count_stmt->fetchColumn() == 0) ? 1 : 0;

                    // Generate a Cryptographically Secure Version 4 UUID for address_id
                    $data = random_bytes(16);
                    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
                    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
                    $address_id = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));

                    // Insert using exact schema columns (No created_at)
                    $insert_stmt = $pdo->prepare("
                        INSERT INTO addresses (address_id, user_id, label, street, city, country, postal_code, is_default)
                        VALUES (:address_id, :user_id, :label, :street, :city, :country, :postal_code, :is_default)
                    ");
                    $insert_stmt->execute([
                        ':address_id'  => $address_id,
                        ':user_id'     => $user_id,
                        ':label'       => empty($label) ? null : $label,
                        ':street'      => $street,
                        ':city'        => $city,
                        ':country'     => $country,
                        ':postal_code' => empty($postal_code) ? null : $postal_code,
                        ':is_default'  => $is_first
                    ]);

                    $success_message = "New shipping address added successfully!";
                } catch (PDOException $e) {
                    error_log("Address Insert Error: " . $e->getMessage());
                    $errors[] = "Database error occurred while adding the address.";
                }
            }
        
        // ACTION A2: EDIT ADDRESS
        } elseif ($action === 'edit') {
            $address_id  = isset($_POST['address_id']) ? $_POST['address_id'] : '';
            $label       = isset($_POST['label']) ? trim($_POST['label']) : '';
            $street      = isset($_POST['street']) ? trim($_POST['street']) : '';
            $city        = isset($_POST['city']) ? trim($_POST['city']) : '';
            $country     = isset($_POST['country']) ? trim($_POST['country']) : '';
            $postal_code = isset($_POST['postal_code']) ? trim($_POST['postal_code']) : '';

            if (empty($address_id)) {
                $errors[] = "Invalid address.";
            }

            if (empty($street) || empty($city) || empty($country)) {
                $errors[] = "Street, City, and Country fields are strictly required.";
            }

            if (empty($errors)) {
                try {
                    $update_stmt = $pdo->prepare("
                        UPDATE addresses
                        SET label = :label,
                            street = :street,
                            city = :city,
                            country = :country,
                            postal_code = :postal_code
                        WHERE address_id = :address_id
                        AND user_id = :user_id
                    ");

                    $update_stmt->execute([
                        ':label'       => empty($label) ? null : $label,
                        ':street'      => $street,
                        ':city'        => $city,
                        ':country'     => $country,
                        ':postal_code' => empty($postal_code) ? null : $postal_code,
                        ':address_id'  => $address_id,
                        ':user_id'     => $user_id
                    ]);

                    $success_message = "Address updated successfully!";
                } catch (PDOException $e) {
                    error_log("Address Update Error: " . $e->getMessage());
                    $errors[] = "Database error occurred while updating the address.";
                }
            }
        
        // ACTION B: SET ADDRESS AS DEFAULT (Using Transaction)
        } elseif ($action === 'set_default') {
            $address_id = isset($_POST['address_id']) ? $_POST['address_id'] : '';

            if (!empty($address_id)) {
                try {
                    $pdo->beginTransaction();

                    // 1. Reset all addresses for this user to 0
                    $reset_stmt = $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = :user_id");
                    $reset_stmt->execute([':user_id' => $user_id]);

                    // 2. Set the chosen address as 1
                    $set_stmt = $pdo->prepare("UPDATE addresses SET is_default = 1 WHERE address_id = :address_id AND user_id = :user_id");
                    $set_stmt->execute([':address_id' => $address_id, ':user_id' => $user_id]);

                    $pdo->commit();
                    $success_message = "Default shipping address updated!";
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    error_log("Address Set Default Error: " . $e->getMessage());
                    $errors[] = "Database error occurred while setting default address.";
                }
            }
        
        // ACTION C: DELETE ADDRESS
        } elseif ($action === 'delete') {
            $address_id = isset($_POST['address_id']) ? $_POST['address_id'] : '';

            if (!empty($address_id)) {
                try {
                    // Safety check: Don't allow deleting a default address easily
                    $check_stmt = $pdo->prepare("SELECT is_default FROM addresses WHERE address_id = :address_id AND user_id = :user_id");
                    $check_stmt->execute([':address_id' => $address_id, ':user_id' => $user_id]);
                    $addr = $check_stmt->fetch(PDO::FETCH_ASSOC);

                    if ($addr && $addr['is_default'] == 1) {
                        $errors[] = "You cannot delete your default address. Please set another address as default first.";
                    } else {
                        // Safety check: is it linked to orders?
                        $order_check = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE address_id = :address_id");
                        $order_check->execute([':address_id' => $address_id]);
                        if ((int)$order_check->fetchColumn() > 0) {
                             $errors[] = "This address cannot be deleted because it was used in past orders. You can keep it as historical data.";
                        } else {
                            $delete_stmt = $pdo->prepare("DELETE FROM addresses WHERE address_id = :address_id AND user_id = :user_id");
                            $delete_stmt->execute([':address_id' => $address_id, ':user_id' => $user_id]);
                            $success_message = "Address deleted successfully!";
                        }
                    }
                } catch (PDOException $e) {
                    error_log("Address Delete Error: " . $e->getMessage());
                    $errors[] = "Database error occurred while deleting the address.";
                }
            }
        }
    }
}

// 3. Fetch all current addresses for the logged-in user (Ordered by default status)
$addresses = [];
try {
    $fetch_stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = :user_id ORDER BY is_default DESC");
    $fetch_stmt->execute([':user_id' => $user_id]);
    $addresses = $fetch_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Address Fetch Error: " . $e->getMessage());
    $errors[] = "Could not load your addresses.";
}

// 4. Render Layout
$page_title = "Manage Shipping Addresses";
include 'includes/header.php';
?>

<div class="container" style="max-width: 800px; margin: 40px auto;">
    <h2>Manage Shipping Addresses</h2>
    <p><a href="profile.php">&larr; Back to Profile</a></p>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul style="margin: 0; padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="success">
            <?= e($success_message) ?>
        </div>
    <?php endif; ?>

    <div style="display: flex; gap: 30px;">
        <div style="flex: 1.5;">
            <h3>Your Saved Addresses</h3>
            <?php if (empty($addresses)): ?>
                <p style="color: #666; background: #f9f9f9; padding: 15px; border-radius: 4px;">No addresses saved yet. Add your first address using the form.</p>
            <?php else: ?>
                <?php foreach ($addresses as $addr): ?>
                    <div class="address-card <?= $addr['is_default'] ? 'default' : '' ?>">
                        <p class="address-card header">
                            <?php if (!empty($addr['label'])): ?>
                                <span class="label"><?= e($addr['label']) ?></span>
                            <?php endif; ?>
                            <?= e($addr['street']) ?>, <?= e($addr['city']) ?>
                            <?php if ($addr['is_default']): ?>
                                <span class="default-badge">Default</span>
                            <?php endif; ?>
                        </p>
                        <p class="address-card details">
                            Country: <?= e($addr['country']) ?> | Postal Code: <?= e($addr['postal_code'] ?? 'N/A') ?>
                        </p>
                        
                        <div class="address-card actions">
                            <button type="button" onclick="toggleEditAddress('edit-form-<?= e($addr['address_id']) ?>')" class="btn btn-warning">Edit</button>
                            <?php if (!$addr['is_default']): ?>
                                <form action="addresses.php" method="POST" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="set_default">
                                    <input type="hidden" name="address_id" value="<?= e($addr['address_id']) ?>">
                                    <button type="submit" class="btn" style="background: #e1ecf4; color: #39739d; border: 1px solid #7aa7c7;">Set as Default</button>
                                </form>

                                <form action="addresses.php" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete this address?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="address_id" value="<?= e($addr['address_id']) ?>">
                                    <button type="submit" class="btn" style="background: #fff; color: #c0392b; border: 1px solid #c0392b;">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="address-form-box" id="edit-form-<?= e($addr['address_id']) ?>">
                            <form action="addresses.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="address_id" value="<?= e($addr['address_id']) ?>">

                                <p>
                                    <label class="address-form-label">Address Label</label>
                                    <input type="text" name="label" value="<?= e($addr['label'] ?? '') ?>" placeholder="Home, Work, etc." class="address-form-input">
                                </p>

                                <p>
                                    <label class="address-form-label">Street Address</label>
                                    <input type="text" name="street" value="<?= e($addr['street']) ?>" required class="address-form-input">
                                </p>

                                <p>
                                    <label class="address-form-label">City / Province</label>
                                    <input type="text" name="city" value="<?= e($addr['city']) ?>" required class="address-form-input">
                                </p>

                                <p>
                                    <label class="address-form-label">Country</label>
                                    <input type="text" name="country" value="<?= e($addr['country']) ?>" required class="address-form-input">
                                </p>

                                <p>
                                    <label class="address-form-label">Postal Code</label>
                                    <input type="text" name="postal_code" value="<?= e($addr['postal_code'] ?? '') ?>" class="address-form-input">
                                </p>

                                <div style="display: flex; gap: 10px;">
                                    <button type="submit" class="btn btn-success">Save Changes</button>
                                    <button type="button" onclick="toggleEditAddress('edit-form-<?= e($addr['address_id']) ?>')" class="btn btn-secondary">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="add-address-panel">
            <h3>Add New Address</h3>
            <form action="addresses.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="add">

                <p>
                    <label class="address-form-label">Address Label (e.g. Home, Work)</label>
                    <input type="text" name="label" placeholder="Home, Work, etc." class="address-form-input">
                </p>

                <p>
                    <label class="address-form-label">Street Address</label>
                    <input type="text" name="street" class="address-form-input" required>
                </p>

                <p>
                    <label class="address-form-label">City / Province</label>
                    <input type="text" name="city" class="address-form-input" required>
                </p>

                <p>
                    <label class="address-form-label">Country</label>
                    <input type="text" name="country" value="Taiwan" class="address-form-input" required>
                </p>

                <p>
                    <label class="address-form-label">Postal Code (Optional)</label>
                    <input type="text" name="postal_code" class="address-form-input">
                </p>

                <button type="submit" class="btn btn-success" style="width: 100%;">Add Address</button>
            </form>
        </div>
    </div>
</div>

<script>
function toggleEditAddress(id) {
    const box = document.getElementById(id);

    if (!box) {
        return;
    }

    if (box.style.display === 'block') {
        box.style.display = 'none';
    } else {
        box.style.display = 'block';
    }
}
</script>

<?php 
include 'includes/footer.php'; 
?>
