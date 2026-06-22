<?php
require_once 'admin_auth.php';

$errors = [];
$success_message = '';
$products = [];
$categories = [];
$promotions = [];
$settings = get_voucher_settings($pdo);

function promo_admin_image_url($url) {
    if ($url === null || trim($url) === '') {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $url) || strpos($url, '/') === 0) {
        return $url;
    }

    return '../' . ltrim($url, '/');
}

try {
    $products = $pdo->query("
        SELECT p.product_id, p.category_id, p.name, pi.url AS image_url
        FROM products p
        LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
            AND pi.is_primary = 1
        ORDER BY p.name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    $categories = $pdo->query("SELECT category_id, name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Promo Options Error: ' . $e->getMessage());
    $errors[] = 'Unable to load products or categories.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Security token mismatch. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_promotion') {
            $promotion_name = trim($_POST['promotion_name'] ?? '');
            $target_type = $_POST['target_type'] ?? '';
            $target_ids = [];

            if ($target_type === 'product') {
                $target_ids = isset($_POST['product_ids']) && is_array($_POST['product_ids']) ? $_POST['product_ids'] : [];
            } elseif ($target_type === 'category') {
                $category_id = $_POST['category_id'] ?? '';
                $target_ids = $category_id !== '' ? [$category_id] : [];
            }

            $discount_percent = (float)($_POST['discount_percent'] ?? 0);
            $start_date = trim($_POST['start_date'] ?? '');
            $end_date = trim($_POST['end_date'] ?? '');
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            if ($promotion_name === '') {
                $errors[] = 'Promotion name is required.';
            }

            if (!in_array($target_type, ['product', 'category'], true) || empty($target_ids)) {
                $errors[] = 'Please choose at least one product or one category target.';
            }

            if ($discount_percent <= 0 || $discount_percent > 100) {
                $errors[] = 'Discount percentage must be between 1 and 100.';
            }

            if ($start_date === '' || $end_date === '' || strtotime($start_date) === false || strtotime($end_date) === false) {
                $errors[] = 'Valid start and end dates are required.';
            } elseif (strtotime($end_date) < strtotime($start_date)) {
                $errors[] = 'End date must be after start date.';
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO promotions
                            (promotion_id, promotion_name, target_type, target_id, discount_percent, start_date, end_date, is_active)
                        VALUES
                            (:promotion_id, :promotion_name, :target_type, :target_id, :discount_percent, :start_date, :end_date, :is_active)
                    ");

                    $created_count = 0;
                    foreach (array_unique($target_ids) as $target_id) {
                        $stmt->execute([
                            ':promotion_id' => uuidv4_promo(),
                            ':promotion_name' => $promotion_name,
                            ':target_type' => $target_type,
                            ':target_id' => $target_id,
                            ':discount_percent' => $discount_percent,
                            ':start_date' => date('Y-m-d H:i:s', strtotime($start_date)),
                            ':end_date' => date('Y-m-d H:i:s', strtotime($end_date)),
                            ':is_active' => $is_active
                        ]);
                        $created_count++;
                    }

                    $success_message = $created_count . ' promotion target(s) created successfully.';
                } catch (PDOException $e) {
                    error_log('Create Promotion Error: ' . $e->getMessage());
                    $errors[] = 'Unable to create promotion.';
                }
            }
        } elseif ($action === 'delete_promotion') {
            $promotion_id = $_POST['promotion_id'] ?? '';

            if ($promotion_id !== '') {
                try {
                    // Check if this promotion type/id appears to be "used" in logic if we had logs, 
                    // but for now we'll allow delete or soft-disable.
                    // The user wants safety. Let's make it easy to just disable.
                    // If they really want to delete, we'll keep the delete but add a warning in UI.
                    $stmt = $pdo->prepare("DELETE FROM promotions WHERE promotion_id = :promotion_id");
                    $stmt->execute([':promotion_id' => $promotion_id]);
                    $success_message = 'Promotion deleted successfully.';
                } catch (PDOException $e) {
                    error_log('Delete Promotion Error: ' . $e->getMessage());
                    $errors[] = 'Unable to delete promotion.';
                }
            }
        } elseif ($action === 'toggle_promotion') {
            $promotion_id = $_POST['promotion_id'] ?? '';

            if ($promotion_id !== '') {
                try {
                    $stmt = $pdo->prepare("
                        UPDATE promotions
                        SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END
                        WHERE promotion_id = :promotion_id
                    ");
                    $stmt->execute([':promotion_id' => $promotion_id]);
                    $success_message = 'Promotion status updated successfully.';
                } catch (PDOException $e) {
                    error_log('Toggle Promotion Error: ' . $e->getMessage());
                    $errors[] = 'Unable to update promotion status.';
                }
            }
        } elseif ($action === 'update_voucher_settings') {
            $spending_threshold = 2000;
            $voucher_percent = 5;
            $max_stack_percent = 20;
            $min_purchase_1_voucher = (float)($_POST['min_purchase_1_voucher'] ?? 0);
            $min_purchase_2_vouchers = (float)($_POST['min_purchase_2_vouchers'] ?? 0);
            $min_purchase_3_vouchers = (float)($_POST['min_purchase_3_vouchers'] ?? 0);
            $min_purchase_4_vouchers = (float)($_POST['min_purchase_4_vouchers'] ?? 0);
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            foreach ([
                '5% tier minimum' => $min_purchase_1_voucher,
                '10% tier minimum' => $min_purchase_2_vouchers,
                '15% tier minimum' => $min_purchase_3_vouchers,
                '20% tier minimum' => $min_purchase_4_vouchers
            ] as $label => $amount) {
                if ($amount < 0) {
                    $errors[] = $label . ' cannot be negative.';
                }
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("
                        UPDATE voucher_settings
                        SET spending_threshold = :spending_threshold,
                            voucher_percent = :voucher_percent,
                            max_stack_percent = :max_stack_percent,
                            min_purchase_amount = 0,
                            min_purchase_1_voucher = :min_purchase_1_voucher,
                            min_purchase_2_vouchers = :min_purchase_2_vouchers,
                            min_purchase_3_vouchers = :min_purchase_3_vouchers,
                            min_purchase_4_vouchers = :min_purchase_4_vouchers,
                            is_active = :is_active
                        WHERE setting_id = :setting_id
                    ");
                    $stmt->execute([
                        ':spending_threshold' => $spending_threshold,
                        ':voucher_percent' => $voucher_percent,
                        ':max_stack_percent' => $max_stack_percent,
                        ':min_purchase_1_voucher' => $min_purchase_1_voucher,
                        ':min_purchase_2_vouchers' => $min_purchase_2_vouchers,
                        ':min_purchase_3_vouchers' => $min_purchase_3_vouchers,
                        ':min_purchase_4_vouchers' => $min_purchase_4_vouchers,
                        ':is_active' => $is_active,
                        ':setting_id' => $settings['setting_id']
                    ]);

                    $settings = get_voucher_settings($pdo);
                    $success_message = 'Voucher settings updated successfully.';
                } catch (PDOException $e) {
                    error_log('Voucher Settings Error: ' . $e->getMessage());
                    $errors[] = 'Unable to update voucher settings.';
                }
            }
        }
    }
}

try {
    $stmt = $pdo->query("
        SELECT pr.*,
            CASE
                WHEN pr.target_type = 'product' THEN p.name
                ELSE c.name
            END AS target_name
        FROM promotions pr
        LEFT JOIN products p ON pr.target_type = 'product' AND pr.target_id = p.product_id
        LEFT JOIN categories c ON pr.target_type = 'category' AND pr.target_id = c.category_id
        ORDER BY pr.created_at DESC
    ");
    $promotions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Promotions Fetch Error: ' . $e->getMessage());
    $errors[] = 'Unable to load promotions.';
}

$page_title = 'Promo Management';
include '../includes/header.php';
?>

<div class="container">
    <h1>Promo Management</h1>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message !== ''): ?>
        <div class="success"><?= e($success_message) ?></div>
    <?php endif; ?>

    <section class="card" style="margin-bottom: 25px;">
        <h2>Product / Category Promotion</h2>

        <form method="POST" class="promo-form" id="promo-create-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="create_promotion">

            <div class="promo-field">
                <label>Promotion Name</label>
                <input type="text" name="promotion_name" required>
            </div>

            <div class="promo-field promo-row-break">
                <label>Target Type</label>
                <select name="target_type" id="target_type" onchange="togglePromoTarget()" required>
                    <option value="product">Selected Products</option>
                    <option value="category">Category</option>
                </select>
            </div>

            <div class="promo-field promo-field-products" id="product_target">
                <label>Products</label>
                <div class="product-picker-control">
                    <div class="product-picker-summary">
                        <span id="selected-product-count">No products selected.</span>
                        <button type="button" class="btn btn-secondary" onclick="openProductModal()">Choose</button>
                    </div>
                    <div class="selected-products-preview" id="selected-products-preview"></div>
                </div>
            </div>

            <div class="promo-field promo-field-products" id="category_target" style="display: none;">
                <label>Category</label>
                <select name="category_id">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['category_id']) ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="promo-field promo-row-break">
                <label>Discount %</label>
                <input type="number" name="discount_percent" min="1" max="100" step="0.01" required>
            </div>

            <div class="promo-field promo-date-field">
                <label>Start Date</label>
                <input type="datetime-local" name="start_date" required>
            </div>

            <div class="promo-field promo-date-field">
                <label>End Date</label>
                <input type="datetime-local" name="end_date" required>
            </div>

            <label class="promo-toggle">
                <input type="checkbox" name="is_active" checked>
                <span>Active</span>
            </label>

            <button type="submit" class="btn">Create Promotion</button>
        </form>
    </section>

    <section style="margin-bottom: 25px;">
        <h2>Current Promotions</h2>
        <?php if (empty($promotions)): ?>
            <p>No promotions created yet.</p>
        <?php else: ?>
            <table class="admin-table">
                <tr>
                    <th>Name</th>
                    <th>Target</th>
                    <th>Discount</th>
                    <th>Dates</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($promotions as $promotion): ?>
                    <tr>
                        <td><?= e($promotion['promotion_name']) ?></td>
                        <td><?= e(ucfirst($promotion['target_type'])) ?>: <?= e($promotion['target_name'] ?? $promotion['target_id']) ?></td>
                        <td><?= e($promotion['discount_percent']) ?>%</td>
                        <td><?= e($promotion['start_date']) ?><br><?= e($promotion['end_date']) ?></td>
                        <td><?= (int)$promotion['is_active'] === 1 ? 'Active' : 'Inactive' ?></td>
                        <td>
                            <form method="POST" style="display:inline-block; margin-right: 6px;">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="toggle_promotion">
                                <input type="hidden" name="promotion_id" value="<?= e($promotion['promotion_id']) ?>">
                                <button type="submit" class="btn btn-secondary">
                                    <?= (int)$promotion['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Delete this promotion?');">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete_promotion">
                                <input type="hidden" name="promotion_id" value="<?= e($promotion['promotion_id']) ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Loyalty Voucher Rule</h2>
        <p style="color:#666; margin-top: -5px;">
            Fixed earning rule: every <?= format_money(2000) ?> of completed lifetime spending earns one 5% voucher.
            Customers can use up to 4 vouchers for a maximum 20% discount.
        </p>

        <form method="POST" class="promo-form voucher-tier-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="update_voucher_settings">

            <div>
                <label>1 Voucher / 5% Min Purchase</label>
                <input type="number" name="min_purchase_1_voucher" min="0" step="1" value="<?= e($settings['min_purchase_1_voucher'] ?? 500) ?>" required>
            </div>

            <div>
                <label>2 Vouchers / 10% Min Purchase</label>
                <input type="number" name="min_purchase_2_vouchers" min="0" step="1" value="<?= e($settings['min_purchase_2_vouchers'] ?? 1000) ?>" required>
            </div>

            <div>
                <label>3 Vouchers / 15% Min Purchase</label>
                <input type="number" name="min_purchase_3_vouchers" min="0" step="1" value="<?= e($settings['min_purchase_3_vouchers'] ?? 1500) ?>" required>
            </div>

            <div>
                <label>4 Vouchers / 20% Min Purchase</label>
                <input type="number" name="min_purchase_4_vouchers" min="0" step="1" value="<?= e($settings['min_purchase_4_vouchers'] ?? 2000) ?>" required>
            </div>

            <label class="promo-toggle">
                <input type="checkbox" name="is_active" <?= (int)$settings['is_active'] === 1 ? 'checked' : '' ?>>
                <span>Active</span>
            </label>

            <button type="submit" class="btn">Save Voucher Rule</button>
        </form>
    </section>
</div>

<div class="promo-product-modal" id="promo-product-modal" aria-hidden="true">
    <div class="promo-product-panel" role="dialog" aria-modal="true" aria-labelledby="promo-product-title">
        <div class="promo-product-heading">
            <h3 id="promo-product-title">Choose Products</h3>
            <button type="button" class="btn btn-secondary" onclick="closeProductModal()">Done</button>
        </div>

        <label for="product-category-filter">Filter by Category</label>
        <select id="product-category-filter" onchange="filterPromoProducts()">
            <option value="">All Categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= e($category['category_id']) ?>"><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="promo-product-list">
            <?php foreach ($products as $product): ?>
                <label class="promo-product-option" data-category-id="<?= e($product['category_id']) ?>">
                    <input type="checkbox" form="promo-create-form" name="product_ids[]" value="<?= e($product['product_id']) ?>" onchange="updateSelectedProductCount()">
                    <span class="promo-product-thumb">
                        <?php if (!empty($product['image_url'])): ?>
                            <img src="<?= e(promo_admin_image_url($product['image_url'])) ?>" alt="<?= e($product['name']) ?>">
                        <?php else: ?>
                            No image
                        <?php endif; ?>
                    </span>
                    <span class="promo-product-name"><?= e($product['name']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
    .promo-form {
        align-items: end;
        display: grid;
        column-gap: 18px;
        row-gap: 16px;
        grid-template-columns: repeat(8, minmax(0, 1fr));
    }

    .promo-form > div,
    .promo-form > label {
        min-width: 0;
    }

    .promo-form label {
        color: #111;
        display: block;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.02em;
        margin-bottom: 8px;
        text-transform: uppercase;
    }

    .promo-form input,
    .promo-form select {
        border: 1px solid #ddd;
        border-radius: 6px;
        box-sizing: border-box;
        font: inherit;
        margin: 0;
        min-height: 48px;
        padding: 10px 12px;
        width: 100%;
    }

    .promo-form .btn,
    .promo-form button {
        min-height: 52px;
        width: 100%;
    }

    .promo-field-products {
        align-self: stretch;
    }

    .product-picker-control {
        display: grid;
        gap: 6px;
    }

    .product-picker-summary {
        align-items: center;
        background: #fafafa;
        border: 1px solid #ddd;
        border-radius: 6px;
        display: flex;
        gap: 12px;
        justify-content: space-between;
        min-height: 48px;
        padding: 8px 8px 8px 14px;
    }

    .product-picker-control .btn {
        align-items: center;
        display: flex;
        justify-content: center;
        min-height: 34px;
        padding: 0 18px;
        width: auto;
    }

    #selected-product-count {
        color: #111;
        display: block;
        font-size: 13px;
        font-weight: 700;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .selected-products-preview {
        color: #777;
        font-size: 12px;
        line-height: 1.4;
        min-height: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        padding-left: 2px;
    }

    .promo-toggle {
        align-items: center;
        border: 1px solid #d8d8d8;
        border-radius: 4px;
        display: flex !important;
        gap: 10px;
        justify-content: flex-start;
        margin: 0 !important;
        min-height: 52px;
        padding: 0 18px;
    }

    .promo-toggle input[type="checkbox"] {
        height: 16px;
        min-height: 0;
        padding: 0;
        width: 16px;
    }

    .promo-toggle span {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
    }

    #promo-create-form .promo-toggle {
        grid-column: span 2;
    }

    #promo-create-form > button[type="submit"] {
        grid-column: span 2;
    }

    #promo-create-form .promo-field,
    #promo-create-form .promo-field-products {
        grid-column: span 4;
    }

    #promo-create-form .promo-date-field {
        grid-column: span 2;
    }

    .voucher-tier-form {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .promo-product-modal {
        align-items: center;
        background: rgba(0, 0, 0, 0.55);
        display: none;
        inset: 0;
        justify-content: center;
        padding: 28px;
        position: fixed;
        z-index: 100000;
    }

    .promo-product-modal.is-open {
        display: flex;
    }

    .promo-product-panel {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 24px 70px rgba(0, 0, 0, 0.28);
        max-height: 85vh;
        max-width: 900px;
        overflow: auto;
        padding: 24px;
        width: min(900px, calc(100vw - 56px));
    }

    .promo-product-heading {
        align-items: center;
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .promo-product-heading h3 {
        margin: 0;
    }

    .promo-product-list {
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        margin-top: 16px;
    }

    .promo-product-option {
        align-items: center;
        border: 1px solid #ddd;
        border-radius: 6px;
        cursor: pointer;
        display: grid;
        gap: 12px;
        grid-template-columns: auto 82px minmax(0, 1fr);
        min-height: 96px;
        padding: 12px;
    }

    .promo-product-option:hover {
        border-color: #b51515;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
    }

    .promo-product-option input[type="checkbox"] {
        height: 18px;
        margin: 0;
        width: 18px;
    }

    .promo-product-thumb {
        align-items: center;
        background: #f8f9fa;
        border: 1px solid #eee;
        display: flex;
        height: 72px;
        justify-content: center;
        overflow: hidden;
        width: 82px;
    }

    .promo-product-thumb img {
        height: 100%;
        object-fit: contain;
        width: 100%;
    }

    .promo-product-name {
        font-weight: 700;
        line-height: 1.25;
        min-width: 0;
    }

    .promo-product-option.is-hidden {
        display: none;
    }

    @media (max-width: 980px) {
        .promo-form,
        .voucher-tier-form {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        #promo-create-form .promo-toggle,
        #promo-create-form > button[type="submit"] {
            grid-column: auto;
        }
    }

    @media (max-width: 620px) {
        .promo-form,
        .voucher-tier-form {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
function togglePromoTarget() {
    const targetType = document.getElementById('target_type').value;
    document.getElementById('product_target').style.display = targetType === 'product' ? 'block' : 'none';
    document.getElementById('category_target').style.display = targetType === 'category' ? 'block' : 'none';
    document.querySelectorAll('input[name="product_ids[]"]').forEach(function (input) {
        input.disabled = targetType !== 'product';
    });
    updateSelectedProductCount();
}

function openProductModal() {
    const modal = document.getElementById('promo-product-modal');
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    updateSelectedProductCount();
}

function closeProductModal() {
    const modal = document.getElementById('promo-product-modal');
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    updateSelectedProductCount();
}

function filterPromoProducts() {
    const categoryId = document.getElementById('product-category-filter').value;
    document.querySelectorAll('.promo-product-option').forEach(function (option) {
        option.classList.toggle('is-hidden', categoryId !== '' && option.dataset.categoryId !== categoryId);
    });
}

function updateSelectedProductCount() {
    const checked = Array.from(document.querySelectorAll('input[name="product_ids[]"]:checked'));
    const countTarget = document.getElementById('selected-product-count');
    const previewTarget = document.getElementById('selected-products-preview');
    const names = checked.map(function (input) {
        const option = input.closest('.promo-product-option');
        const name = option ? option.querySelector('.promo-product-name') : null;
        return name ? name.textContent.trim() : '';
    }).filter(Boolean);

    countTarget.textContent = checked.length === 0 ? 'No products selected' : checked.length + ' product' + (checked.length === 1 ? '' : 's') + ' selected';
    previewTarget.textContent = names.length === 0 ? '' : names.join(', ');
}

document.addEventListener('click', function (event) {
    const modal = document.getElementById('promo-product-modal');
    if (modal && event.target === modal) {
        closeProductModal();
    }
});

document.addEventListener('keydown', function (event) {
    const modal = document.getElementById('promo-product-modal');
    if (event.key === 'Escape' && modal && modal.classList.contains('is-open')) {
        closeProductModal();
    }
});

document.addEventListener('DOMContentLoaded', function () {
    togglePromoTarget();
});
</script>

<?php include '../includes/footer.php'; ?>
