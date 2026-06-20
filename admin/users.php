<?php
require_once 'admin_auth.php';

$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SESSION['csrf_token'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = 'Security token mismatch. Please refresh and try again.';
        }
    }

    $target_user_id = $_POST['user_id'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $status = $_POST['status'] ?? 'active';
    $status_reason = trim($_POST['status_reason'] ?? '');

    if ($target_user_id === '') {
        $errors[] = 'Invalid user.';
    }

    if (!in_array($role, ['customer', 'admin'], true)) {
        $errors[] = 'Invalid role.';
    }

    if (!in_array($status, ['active', 'disabled'], true)) {
        $errors[] = 'Invalid status.';
    }

    if ($target_user_id === $_SESSION['user_id'] && $status === 'disabled') {
        $errors[] = 'You cannot disable your own admin account.';
    }

    if ($target_user_id === $_SESSION['user_id'] && $role !== 'admin') {
        $errors[] = 'You cannot remove your own admin role.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users
                SET full_name = :full_name,
                    phone = :phone,
                    role = :role,
                    status = :status,
                    status_reason = :status_reason,
                    updated_by = :updated_by
                WHERE user_id = :user_id
            ");

            $stmt->execute([
                ':full_name' => $full_name === '' ? null : $full_name,
                ':phone' => $phone === '' ? null : $phone,
                ':role' => $role,
                ':status' => $status,
                ':status_reason' => $status_reason === '' ? null : $status_reason,
                ':updated_by' => $_SESSION['user_id'],
                ':user_id' => $target_user_id
            ]);

            $success_message = 'User updated successfully.';

        } catch (PDOException $e) {
            error_log('Admin User Update Error: ' . $e->getMessage());
            $errors[] = 'Unable to update user.';
        }
    }
}

try {
    $stmt = $pdo->query("
        SELECT
            user_id,
            email,
            full_name,
            phone,
            role,
            status,
            created_at,
            last_login,
            status_reason,
            violation_count
        FROM users
        WHERE role = 'customer'
        ORDER BY created_at DESC
    ");

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Admin Users Fetch Error: ' . $e->getMessage());
    $users = [];
    $errors[] = 'Unable to load users.';
}

$page_title = 'Customer Management';
include '../includes/header.php';
?>

<div class="container">
    <h1>Customer Management</h1>
    <p style="color: #666; font-size: 14px; margin-bottom: 20px;">
        Admin accounts are hidden from this page for security. This page is used to manage customer accounts only.
    </p>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success_message !== ''): ?>
        <div class="success">
            <?= e($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($users)): ?>
        <p>No users found.</p>
    <?php else: ?>
        <table class="admin-table admin-users-table">
            <tr>
                <th>User</th>
                <th>Contact</th>
                <th>Access</th>
                <th>Reason</th>
                <th>Login Info</th>
                <th>Action</th>
            </tr>

            <?php foreach ($users as $user): ?>
                <tr>
                    <form method="POST" action="users.php">
                        <?php if (isset($_SESSION['csrf_token'])): ?>
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <?php endif; ?>

                        <input type="hidden" name="user_id" value="<?= e($user['user_id']) ?>">

                        <td>
                            <strong><?= e($user['email']) ?></strong><br>
                            <small><?= e($user['user_id']) ?></small>
                        </td>

                        <td>
                            <label>Full Name</label><br>
                            <input 
                                type="text" 
                                name="full_name" 
                                value="<?= e($user['full_name']) ?>"
                            >

                            <br>

                            <label>Phone</label><br>
                            <input 
                                type="text" 
                                name="phone" 
                                value="<?= e($user['phone']) ?>"
                            >
                        </td>

                        <td class="user-access-cell">
                            <div class="user-access-group">
                                <label>Role</label>
                                <select name="role">
                                    <?php foreach (['customer', 'admin'] as $role): ?>
                                        <option value="<?= e($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>>
                                            <?= e($role) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="user-access-group">
                                <label>Status</label>
                                <select name="status">
                                    <?php foreach (['active', 'disabled'] as $status): ?>
                                        <option value="<?= e($status) ?>" <?= $user['status'] === $status ? 'selected' : '' ?>>
                                            <?= e($status) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <?php if ($user['status'] === 'active'): ?>
                                <span class="stock-ok">Active</span>
                            <?php else: ?>
                                <span class="stock-low">Disabled</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <textarea 
                                name="status_reason" 
                                rows="3"
                                placeholder="Reason for disable or note..."
                            ><?= e($user['status_reason']) ?></textarea>

                            <br>
                            <small>Violations: <?= e($user['violation_count'] ?? 0) ?></small>
                        </td>

                        <td>
                            Created:<br>
                            <?= e($user['created_at']) ?><br><br>

                            Last Login:<br>
                            <?= e($user['last_login'] ?? 'Never') ?>
                        </td>

                        <td>
                            <button 
                                type="submit"
                                class="btn"
                            >
                                Update
                            </button>
                        </td>
                    </form>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
