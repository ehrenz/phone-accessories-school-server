<?php


//Function: User Registration with secure backend validation and PDO prepared statements


// 1. Include core initialization (Session, Database, Helpers)
require_once 'includes/init.php';

// Redirect to homepage if user is already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Initialize error and success messaging arrays
$errors = [];
$success_message = "";

// 2. Handle Form Submission (POST Request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Check CSRF Token security
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security token mismatch. Please refresh the page and try again.";
    } else {
        // Collect and sanitize form data
        $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
        $email     = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password  = isset($_POST['password']) ? $_POST['password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        // Backend Validation Rules
        if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
            $errors[] = "All fields are strictly required.";
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format. Please enter a valid email address.";
        }

        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Confirm password does not match.";
        }

        // 3. Process database check and insertion if no errors
        if (empty($errors)) {
            try {
                // Check if email already exists using PDO Prepared Statement
                $check_stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
                $check_stmt->execute([':email' => $email]);
                
                if ($check_stmt->fetch()) {
                    $errors[] = "This email is already registered. Please use another one or Login.";
                } else {
                    // Generate a cryptographically secure UUID v4 for the user_id Primary Key
                    $data = random_bytes(16);
                    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
                    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
                    $user_id = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));

                    // Securely hash the password using bcrypt algorithm
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                    // Insert the new user into the database
                    $insert_stmt = $pdo->prepare("
                        INSERT INTO users (user_id, full_name, email, password_hash, role, created_at) 
                        VALUES (:user_id, :full_name, :email, :password_hash, 'customer', NOW())
                    ");
                    
                    $result = $insert_stmt->execute([
                        ':user_id'       => $user_id,
                        ':full_name'     => $full_name,
                        ':email'         => $email,
                        ':password_hash' => $hashed_password
                    ]);

                    if ($result) {
                        $success_message = "Registration successful! You can now log in.";
                        // Optional: Clear form variables after success
                        $full_name = $email = "";
                    } else {
                        $errors[] = "Something went wrong during registration. Please try again.";
                    }
                }
            } catch (PDOException $e) {
                // Log error details for developers, show clean message to users
                error_log("Registration Error: " . $e->getMessage());
                $errors[] = "Database error occurred. Please try again later.";
            }
        }
    }
}

// 4. Render Layout View
$page_title = "Register An Account";
include 'includes/header.php';
?>

<div style="max-width: 500px; margin: 40px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; font-family: sans-serif;">
    <h2>Create An Account</h2>
    <p style="color: #666; font-size: 14px;">Please fill in this form to create an account.</p>

    <?php if (!empty($errors)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
            <ul style="margin: 0; padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
            <?= e($success_message) ?>
            <p><a href="login.php" style="color: #155724; font-weight: bold;">Click here to Login</a></p>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px;">Full Name</label>
            <input type="text" name="full_name" value="<?= isset($full_name) ? e($full_name) : '' ?>" style="width: 100%; padding: 8px; box-sizing: border-box;" required>
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px;">Email Address</label>
            <input type="email" name="email" value="<?= isset($email) ? e($email) : '' ?>" style="width: 100%; padding: 8px; box-sizing: border-box;" required>
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px;">Password</label>
            <input type="password" name="password" style="width: 100%; padding: 8px; box-sizing: border-box;" required>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 5px;">Confirm Password</label>
            <input type="password" name="confirm_password" style="width: 100%; padding: 8px; box-sizing: border-box;" required>
        </div>

        <button type="submit" style="background: #007bff; color: #fff; padding: 10px 15px; border: none; border-radius: 3px; cursor: pointer; width: 100%;">Register</button>
    </form>

    <p style="margin-top: 15px; text-align: center; font-size: 14px;">
        Already have an account? <a href="login.php" style="text-decoration: none; color: #007bff;">Login here</a>
    </p>
</div>

<?php 
include 'includes/footer.php'; 
?>