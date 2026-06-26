<?php
require_once 'admin_auth.php';

$errors = [];
$products = [];
$categories = [];
$active_checked = $_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['active']);

try {
    $stmt = $pdo->query("
        SELECT product_id, name
        FROM products
        WHERE status = 'active'
        ORDER BY name ASC
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT category_id, name
        FROM categories
        ORDER BY name ASC
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Get Billboard Options Error: " . $e->getMessage());
}

function make_billboard_name($title) {
    $name = strtolower(trim($title));
    $name = preg_replace('/[^a-z0-9]+/', '_', $name);
    $name = trim($name, '_');

    return $name !== '' ? substr($name, 0, 40) : 'billboard';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Security token mismatch. Please refresh and try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $button_text = trim($_POST['button_text'] ?? 'Shop Now');
        $link_type = trim($_POST['link_type'] ?? 'none');
        $product_id = !empty($_POST['product_id']) ? trim($_POST['product_id']) : null;
        $category_id = !empty($_POST['category_id']) ? trim($_POST['category_id']) : null;
        $active = isset($_POST['active']) ? 1 : 0;
        $image_path = '';

        if ($title === '') {
            $errors[] = 'Please enter a billboard title.';
        }

        if (!in_array($link_type, ['product', 'category', 'none'])) {
            $errors[] = 'Invalid link type selected.';
        }

        if ($link_type !== 'product') {
            $product_id = null;
        }

        if ($link_type !== 'category') {
            $category_id = null;
        }

        if (empty($_FILES['image']['name'])) {
            $errors[] = 'Please upload a billboard image.';
        } else {
            $upload_dir = '../assets/images/billboards/';
            $allowed_types = ['jpg', 'jpeg', 'png', 'webp'];
            $file_info = pathinfo($_FILES['image']['name']);
            $file_ext = strtolower($file_info['extension'] ?? '');

            if (!in_array($file_ext, $allowed_types)) {
                $errors[] = 'Invalid image format. Allowed formats: JPG, JPEG, PNG, WebP.';
            }

            if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Image file is too large. Maximum size is 5MB.';
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['image']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime_type, ['image/jpeg', 'image/png', 'image/webp'])) {
                $errors[] = 'Invalid image MIME type. Please upload a valid image file.';
            }

            if (empty($errors)) {
                $unique_name = bin2hex(random_bytes(8)) . '.' . $file_ext;
                $new_path = $upload_dir . $unique_name;

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (move_uploaded_file($_FILES['image']['tmp_name'], $new_path)) {
                    $image_path = '/phone_accessories/assets/images/billboards/' . $unique_name;
                } else {
                    $errors[] = 'Failed to upload image. Please try again.';
                }
            }
        }

        if (empty($errors)) {
            try {
                $base_name = make_billboard_name($title);
                $name = $base_name . '_' . bin2hex(random_bytes(3));
                $stmt = $pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_sort_order FROM billboards");
                $next_sort_order = (int)$stmt->fetchColumn();

                $stmt = $pdo->prepare("
                    INSERT INTO billboards (name, title, description, button_text, image_path, link_type, product_id, category_id, active, sort_order)
                    VALUES (:name, :title, :description, :button_text, :image_path, :link_type, :product_id, :category_id, :active, :sort_order)
                ");

                $stmt->execute([
                    ':name' => $name,
                    ':title' => $title,
                    ':description' => $description,
                    ':button_text' => $button_text,
                    ':image_path' => $image_path,
                    ':link_type' => $link_type,
                    ':product_id' => $product_id,
                    ':category_id' => $category_id,
                    ':active' => $active,
                    ':sort_order' => $next_sort_order
                ]);

                header('Location: billboards.php');
                exit;
            } catch (PDOException $e) {
                error_log("Add Billboard Error: " . $e->getMessage());
                $errors[] = 'Failed to add billboard. Please try again.';
            }
        }
    }
}

$page_title = 'Add Billboard';
include '../includes/header.php';
?>

<div class="container">
    <div style="margin-bottom: 20px;">
        <a href="billboards.php" style="color: #007bff; text-decoration: none;">Back to Billboards</a>
    </div>

    <h1>Add Billboard</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="billboard-form">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= e($_POST['title'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="button_text">Button Text</label>
            <input type="text" id="button_text" name="button_text" value="<?= e($_POST['button_text'] ?? 'Shop Now') ?>" maxlength="50" placeholder="Shop Now">
            <small>Text shown on the billboard button, for example Shop Now, Preview Deals, or View Collection.</small>
        </div>

        <div class="form-group">
            <label for="image">Billboard Image</label>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" required onchange="previewImage(event)">
            <small>Allowed formats: JPG, JPEG, PNG, WebP (Max 5MB)</small>
            <div id="preview" style="margin-top: 10px;"></div>
        </div>

        <div class="form-group">
            <label for="link_type">Link Type</label>
            <select id="link_type" name="link_type" onchange="updateLinkOptions()">
                <?php $selected_link_type = $_POST['link_type'] ?? 'none'; ?>
                <option value="none" <?= $selected_link_type === 'none' ? 'selected' : '' ?>>No Link</option>
                <option value="product" <?= $selected_link_type === 'product' ? 'selected' : '' ?>>Link to Product</option>
                <option value="category" <?= $selected_link_type === 'category' ? 'selected' : '' ?>>Link to Category</option>
            </select>
        </div>

        <div class="form-group" id="product_group" style="display: <?= $selected_link_type === 'product' ? 'block' : 'none' ?>;">
            <label for="product_id">Select Product</label>
            <select id="product_id" name="product_id">
                <option value="">-- Select a product --</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= e($product['product_id']) ?>" <?= ($_POST['product_id'] ?? '') === $product['product_id'] ? 'selected' : '' ?>>
                        <?= e($product['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" id="category_group" style="display: <?= $selected_link_type === 'category' ? 'block' : 'none' ?>;">
            <label for="category_id">Select Category</label>
            <select id="category_id" name="category_id">
                <option value="">-- Select a category --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['category_id']) ?>" <?= ($_POST['category_id'] ?? '') === $category['category_id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group checkbox-group">
            <label>
                <input type="checkbox" name="active" value="1" <?= $active_checked ? 'checked' : '' ?>>
                Active
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Add Billboard</button>
            <a href="billboards.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<style>
    .billboard-form {
        background: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        max-width: 700px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
        font-size: 14px;
    }

    .form-group input[type="text"],
    .form-group input[type="file"],
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        font-family: inherit;
        box-sizing: border-box;
    }

    .checkbox-group label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .form-group small {
        display: block;
        margin-top: 6px;
        color: #666;
        font-size: 12px;
    }

    #preview {
        max-width: 300px;
    }

    #preview img {
        max-width: 100%;
        height: auto;
        border-radius: 4px;
        border: 1px solid #ddd;
        padding: 5px;
    }

    .form-actions {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }

    .btn {
        padding: 10px 20px;
        border-radius: 4px;
        border: none;
        cursor: pointer;
        font-size: 14px;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }

    .btn-primary {
        background-color: #007bff;
        color: white;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .alert {
        padding: 12px 16px;
        margin-bottom: 20px;
        border-radius: 4px;
    }

    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert-danger p {
        margin: 5px 0;
    }
</style>

<script>
function previewImage(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('preview');

    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = '';
    }
}

function updateLinkOptions() {
    const linkType = document.getElementById('link_type').value;
    document.getElementById('product_group').style.display = linkType === 'product' ? 'block' : 'none';
    document.getElementById('category_group').style.display = linkType === 'category' ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>
