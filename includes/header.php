<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= isset($page_title) ? e($page_title) : 'Phone Accessories Shop' ?></title>

    <link rel="stylesheet" href="/phone_accessories/assets/css/style.css?v=<?= time() ?>">
</head>
<body>

<?php
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = $is_logged_in && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$is_admin_dashboard = isset($_SERVER['SCRIPT_NAME']) && str_ends_with($_SERVER['SCRIPT_NAME'], '/admin/index.php');
$is_checkout_page = isset($_SERVER['SCRIPT_NAME']) && str_ends_with($_SERVER['SCRIPT_NAME'], '/checkout.php');
?>

    <header <?= $is_checkout_page ? 'class="checkout-lock-active" onclick="showCheckoutLock()"' : '' ?>>
        <?php if ($is_admin): ?>
            <nav class="admin-nav">
                <div class="admin-logo" aria-label="PAS Admin">
                    <a href="/phone_accessories/index.php" class="admin-logo-mark" aria-label="PAS Shop Home">
                        <img src="/phone_accessories/admin/home/logo.png" alt="PAS">
                    </a>
                    <?php if (!$is_admin_dashboard): ?>
                        <a href="/phone_accessories/admin/index.php" class="admin-dashboard-link">Back to Dashboard</a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php else: ?>
            <nav class="storefront-nav">
                <a href="/phone_accessories/index.php" class="storefront-logo" aria-label="PAS Home">
                    <img src="/phone_accessories/admin/home/logo.png" alt="PAS">
                </a>

                <div class="storefront-nav-links">
                    <form action="/phone_accessories/products.php" method="GET" class="search-expand-container" id="header-search-form">
                        <button type="submit" class="search-expand-btn" id="search-trigger" aria-label="Search products">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </button>
                        <input type="text" name="search" class="search-expand-input" placeholder="Search for products..." id="search-input">
                    </form>
                    <a href="/phone_accessories/products.php">PRODUCTS</a>
                    <a href="/phone_accessories/cart.php">CART</a>
                    <?php if ($is_logged_in): ?>
                        <a href="/phone_accessories/orders.php">ORDERS</a>
                        <a href="/phone_accessories/profile.php">PROFILE</a>
                        <a href="/phone_accessories/logout.php" data-logout-open>LOGOUT</a>
                    <?php else: ?>
                        <a href="/phone_accessories/login.php" data-login-open>LOGIN</a>
                    <?php endif; ?>
                </div>
            </nav>

            <?php if (!$is_logged_in): ?>
                <div class="login-modal" id="login-modal" aria-hidden="true">
                    <div class="login-modal-panel" role="dialog" aria-modal="true" aria-labelledby="login-modal-title">
                        <button type="button" class="login-modal-close" data-login-close aria-label="Close login form">×</button>

                        <h2 id="login-modal-title">Login</h2>
                        <p>Sign in to continue shopping with PAS.</p>

                        <form action="/phone_accessories/login.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '/phone_accessories/index.php') ?>">

                            <label>Email Address</label>
                            <input type="email" name="email" required>

                            <label>Password</label>
                            <input type="password" name="password" required>

                            <button type="submit" class="btn">Login</button>
                        </form>

                        <div class="login-modal-register">
                            <span>First time here?</span>
                            <a href="/phone_accessories/register.php">Create an account</a>
                        </div>
                    </div>
                </div>

                <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const modal = document.getElementById('login-modal');
                    const openers = document.querySelectorAll('[data-login-open]');
                    const closers = document.querySelectorAll('[data-login-close]');

                    function openLogin(event) {
                        if (event) {
                            event.preventDefault();
                        }

                        if (modal) {
                            modal.classList.add('is-open');
                            modal.setAttribute('aria-hidden', 'false');
                        }
                    }

                    function closeLogin() {
                        if (modal) {
                            modal.classList.remove('is-open');
                            modal.setAttribute('aria-hidden', 'true');
                        }
                    }

                    openers.forEach(function (opener) {
                        opener.addEventListener('click', openLogin);
                    });

                    closers.forEach(function (closer) {
                        closer.addEventListener('click', closeLogin);
                    });

                    if (modal) {
                        modal.addEventListener('click', function (event) {
                            if (event.target === modal) {
                                closeLogin();
                            }
                        });
                    }

                    if (new URLSearchParams(window.location.search).get('login_required') === '1') {
                        openLogin();
                    }
                });
                </script>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($is_logged_in): ?>
            <div class="logout-modal" id="logout-modal" aria-hidden="true">
                <div class="logout-modal-panel" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
                    <h2 id="logout-modal-title">Log Out?</h2>
                    <p>Are you sure you want to end your PAS session?</p>

                    <div class="logout-modal-actions">
                        <a href="/phone_accessories/logout.php" class="btn btn-danger">Logout</a>
                        <button type="button" class="btn btn-secondary" data-logout-close>Cancel</button>
                    </div>
                </div>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function () {
                const logoutModal = document.getElementById('logout-modal');
                function openLogout(event) {
                    if (event) {
                        event.preventDefault();
                    }

                    if (logoutModal) {
                        logoutModal.classList.add('is-open');
                        logoutModal.setAttribute('aria-hidden', 'false');
                    }
                }

                function closeLogout() {
                    if (logoutModal) {
                        logoutModal.classList.remove('is-open');
                        logoutModal.setAttribute('aria-hidden', 'true');
                    }
                }

                document.addEventListener('click', function (event) {
                    if (event.target.closest('[data-logout-open]')) {
                        openLogout(event);
                    }

                    if (event.target.closest('[data-logout-close]')) {
                        closeLogout();
                    }
                });

                if (logoutModal) {
                    logoutModal.addEventListener('click', function (event) {
                        if (event.target === logoutModal) {
                            closeLogout();
                        }
                    });
                }
            });
            </script>
        <?php endif; ?>

        <?php if ($is_checkout_page): ?>
            <!-- Custom Checkout Lock Modal -->
            <div id="checkout-lock-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 100000; align-items: center; justify-content: center;">
                <div style="background: white; padding: 40px; border-radius: 12px; max-width: 400px; width: 90%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.25); border-top: 5px solid #e74c3c; position: relative; z-index: 100001;">
                    <div style="font-size: 50px; margin-bottom: 20px;">🛒</div>
                    <h2 style="margin-top: 0; color: #111;">Checkout in Progress</h2>
                    <p style="color: #666; font-size: 16px; line-height: 1.5; margin-bottom: 30px;">
                        Please finish your checkout before leaving this page.
                    </p>
                    <button type="button" onclick="document.getElementById('checkout-lock-modal').style.display='none'; event.stopPropagation();" class="btn" style="padding: 12px 40px; border-radius: 30px; font-weight: bold; cursor: pointer; background: #e74c3c; color: white; border: none; display: inline-block; position: relative; z-index: 100002;">
                        BACK TO CHECKOUT
                    </button>
                </div>
            </div>

            <script>
            function showCheckoutLock() {
                document.getElementById('checkout-lock-modal').style.display = 'flex';
            }
            </script>
        <?php endif; ?>
    </header>

    <main class="container">
