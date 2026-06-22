<?php
require_once 'admin_auth.php';

$errors = [];
$success_message = '';
$billboard = null;
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

function billboard_local_path($path) {
    $url_path = parse_url($path, PHP_URL_PATH);
    $base_path = '/phone_accessories';

    if (strpos($url_path, $base_path . '/') === 0) {
        $url_path = substr($url_path, strlen($base_path));
    }

    return dirname(__DIR__) . $url_path;
}

// Get all products and categories for dropdown options
$products = [];
$categories = [];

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
    error_log("Get Options Error: " . $e->getMessage());
}

// Load billboard data
try {
    $stmt = $pdo->prepare("
        SELECT id, name, title, description, button_text, image_path, link_type, product_id, category_id, active
        FROM billboards
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $billboard = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$billboard) {
        header('Location: billboards.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Load Billboard Error: " . $e->getMessage());
    header('Location: billboards.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Security token mismatch. Please refresh and try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $button_text = trim($_POST['button_text'] ?? '');
        $link_type = trim($_POST['link_type'] ?? 'none');
        $product_id = !empty($_POST['product_id']) ? trim($_POST['product_id']) : null;
        $category_id = !empty($_POST['category_id']) ? trim($_POST['category_id']) : null;
        $active = isset($_POST['active']) ? 1 : 0;

        // Validate link_type
        if (!in_array($link_type, ['product', 'category', 'none'])) {
            $errors[] = 'Invalid link type selected.';
        }

        if ($link_type !== 'product') {
            $product_id = null;
        }

        if ($link_type !== 'category') {
            $category_id = null;
        }

        // Handle image upload
        $image_path = $billboard['image_path'];
        if (!empty($_FILES['image']['name'])) {
            $upload_dir = '../assets/images/billboards/';
            $allowed_types = ['jpg', 'jpeg', 'png', 'webp'];
            
            $file_info = pathinfo($_FILES['image']['name']);
            $file_ext = strtolower($file_info['extension'] ?? '');

            // Validate file extension
            if (!in_array($file_ext, $allowed_types)) {
                $errors[] = 'Invalid image format. Allowed formats: JPG, JPEG, PNG, WebP.';
            }

            // Validate file size (5MB max)
            if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Image file is too large. Maximum size is 5MB.';
            }

            // Validate MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['image']['tmp_name']);
            finfo_close($finfo);

            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($mime_type, $allowed_mimes)) {
                $errors[] = 'Invalid image MIME type. Please upload a valid image file.';
            }

            if (empty($errors)) {
                // Create unique filename to prevent overwrites
                $unique_name = bin2hex(random_bytes(8)) . '.' . $file_ext;
                $new_path = $upload_dir . $unique_name;

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (move_uploaded_file($_FILES['image']['tmp_name'], $new_path)) {
                    // Delete old image if it exists and is in billboards folder
                    if ($billboard['image_path']) {
                        $old_file_path = billboard_local_path($billboard['image_path']);
                        $normalized_old_file_path = str_replace('\\', '/', $old_file_path);
                        if (strpos($normalized_old_file_path, 'assets/images/billboards/') !== false && file_exists($old_file_path)) {
                            unlink($old_file_path);
                        }
                    }
                    $image_path = '/phone_accessories/assets/images/billboards/' . $unique_name;
                } else {
                    $errors[] = 'Failed to upload image. Please try again.';
                }
            }
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE billboards
                    SET title = :title,
                        description = :description,
                        button_text = :button_text,
                        image_path = :image_path,
                        link_type = :link_type,
                        product_id = :product_id,
                        category_id = :category_id,
                        active = :active,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id
                ");

                $stmt->execute([
                    ':title' => $title,
                    ':description' => $description,
                    ':button_text' => $button_text,
                    ':image_path' => $image_path,
                    ':link_type' => $link_type,
                    ':product_id' => $product_id,
                    ':category_id' => $category_id,
                    ':active' => $active,
                    ':id' => $id
                ]);

                $success_message = 'Billboard updated successfully!';

                // Refresh billboard data
                $stmt = $pdo->prepare("
                    SELECT id, name, title, description, button_text, image_path, link_type, product_id, category_id, active
                    FROM billboards
                    WHERE id = :id
                    LIMIT 1
                ");
                $stmt->execute([':id' => $id]);
                $billboard = $stmt->fetch(PDO::FETCH_ASSOC);

            } catch (PDOException $e) {
                error_log("Update Billboard Error: " . $e->getMessage());
                $errors[] = 'Failed to update billboard. Please try again.';
            }
        }
    }
}

$page_title = 'Edit Billboard';
include '../includes/header.php';
?>

<div class="container">
    <div style="margin-bottom: 20px;">
        <a href="billboards.php" style="color: #007bff; text-decoration: none;">← Back to Billboards</a>
    </div>

    <h1>Edit Billboard: <?= e($billboard['name']) ?></h1>

    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <?= e($success_message) ?>
        </div>
    <?php endif; ?>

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
            <input type="text" id="title" name="title" value="<?= e($billboard['title']) ?>" placeholder="Enter billboard title">
            <small>Display title for the billboard</small>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Enter billboard description (optional)" rows="4"><?= e($billboard['description']) ?></textarea>
            <small>Optional descriptive text. Leave blank if not needed.</small>
        </div>

        <div class="form-group">
            <label for="button_text">Button Text</label>
            <input type="text" id="button_text" name="button_text" value="<?= e($billboard['button_text'] ?? 'Shop Now') ?>" placeholder="Shop Now" maxlength="50">
            <small>Text shown on the billboard button, for example Shop Now, Preview Deals, or View Collection.</small>
        </div>

        <div class="form-group">
            <label for="image">Billboard Image</label>
            <div class="image-preview-section">
                <?php if ($billboard['image_path'] && file_exists(billboard_local_path($billboard['image_path']))): ?>
                    <div class="current-image">
                        <p><strong>Current Image:</strong></p>
                        <img src="<?= e($billboard['image_path']) ?>" alt="<?= e($billboard['title']) ?>" style="max-width: 300px; height: auto; border-radius: 4px; border: 1px solid #ddd; padding: 5px;">
                    </div>
                <?php endif; ?>
            </div>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" onchange="previewImage(event)">
            <small>
                Recommended image size: use the same ratio as the current billboard images. The 3 existing images already have similar dimensions, so please upload images with a similar size/ratio.<br>
                Allowed formats: JPG, JPEG, PNG, WebP (Max 5MB)
            </small>
            <div id="preview" style="margin-top: 10px;"></div>
        </div>

        <div class="form-group">
            <label for="link_type">Link Type</label>
            <select id="link_type" name="link_type" onchange="updateLinkOptions()">
                <option value="none" <?= $billboard['link_type'] === 'none' ? 'selected' : '' ?>>No Link</option>
                <option value="product" <?= $billboard['link_type'] === 'product' ? 'selected' : '' ?>>Link to Product</option>
                <option value="category" <?= $billboard['link_type'] === 'category' ? 'selected' : '' ?>>Link to Category</option>
            </select>
            <small>Choose where the billboard should link to</small>
        </div>

        <div class="form-group" id="product_group" style="display: <?= $billboard['link_type'] === 'product' ? 'block' : 'none' ?>;">
            <label for="product_id">Select Product</label>
            <select id="product_id" name="product_id">
                <option value="">-- Select a product --</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= e($product['product_id']) ?>" <?= $billboard['product_id'] === $product['product_id'] ? 'selected' : '' ?>>
                        <?= e($product['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" id="category_group" style="display: <?= $billboard['link_type'] === 'category' ? 'block' : 'none' ?>;">
            <label for="category_id">Select Category</label>
            <select id="category_id" name="category_id">
                <option value="">-- Select a category --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['category_id']) ?>" <?= $billboard['category_id'] === $category['category_id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group checkbox-group">
            <label>
                <input type="checkbox" name="active" value="1" <?= (int)$billboard['active'] === 1 ? 'checked' : '' ?>>
                Active
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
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

    .form-group textarea {
        resize: vertical;
    }

    .checkbox-group label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .form-group input[type="text"]:focus,
    .form-group input[type="file"]:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
    }

    .form-group small {
        display: block;
        margin-top: 6px;
        color: #666;
        font-size: 12px;
    }

    .image-preview-section {
        margin-bottom: 15px;
    }

    .current-image {
        padding: 10px;
        background-color: #f9f9f9;
        border-radius: 4px;
        border: 1px solid #ddd;
    }

    .current-image p {
        margin: 0 0 10px 0;
        font-size: 14px;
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

    .btn-primary:hover {
        background-color: #0056b3;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #545b62;
    }

    .alert {
        padding: 12px 16px;
        margin-bottom: 20px;
        border-radius: 4px;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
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
