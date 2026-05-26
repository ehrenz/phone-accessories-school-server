<?php

# 1. include the initialization file to set up the environment and session
require_once 'includes/init.php';

# 2. page_title variable is used in the header to set the page title dynamically
$page_title = 'Phone accessories store';

?>

<?php 

// include 'includes/header.php';
// open it when finish the header.php file
?>

<div class="container" style="padding: 50px 0; text-align: center; font-family: Arial, sans-serif;">
    <h1>Welcome to our phone accessories store!</h1>
    <p>We offer a wide range of phone accessories, including cases, chargers, and more. Browse our collection and find the perfect accessory for your phone!</p>

    <!-- for e.g, display csrf token for testing -->
    <div style="margin-top: 20px; padding: 15px; background: #f0f0f0; display: inline-block; border-radius: 5px;">
        <small>This phase's CSRF token: <code><?= e($_SESSION['csrf_token']); ?></code></small>
    </div>
</div>

<?php
// include 'includes/footer.php';
// open it when finish the footer.php file
?>

