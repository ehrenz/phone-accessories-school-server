<?php
require_once 'admin_auth.php';

$errors = [];
$success_message = '';

function uuidv4() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function make_slug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

// Get existing series for a category
function get_series_for_category($pdo, $category_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT series
            FROM products
            WHERE category_id = :category_id
            AND series IS NOT NULL
            AND series != ''
            ORDER BY series ASC
        ");
        $stmt->execute([':category_id' => $category_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Get Series Error: " . $e->getMessage());
        return [];
    }
}

$active_categories = [];

try {
    $stmt = $pdo->query("
        SELECT category_id, name, slug
        FROM categories
        ORDER BY name ASC
    ");
    $active_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Load Categories Error: ' . $e->getMessage());
    $errors[] = 'Unable to load categories.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Security token mismatch. Please refresh and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $category_id = trim($_POST['category_id'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $series = trim($_POST['series'] ?? '');
        $base_price = trim($_POST['base_price'] ?? '');
        $quantity = trim($_POST['quantity'] ?? '');
        $status = trim($_POST['status'] ?? 'active');

        $image_url = '';

        $attribute_names = $_POST['attribute_name'] ?? [];
        $attribute_values = $_POST['attribute_value'] ?? [];

        if ($name === '') {
            $errors[] = 'Product name is required.';
        }

        if (empty($active_categories)) {
            $errors[] = 'Please create a category before adding products.';
        }

        if ($category_id === '') {
            $errors[] = 'Category is required.';
        } else {
            $stmt = $pdo->prepare("
                SELECT category_id
                FROM categories
                WHERE category_id = :category_id
                LIMIT 1
            ");
            $stmt->execute([':category_id' => $category_id]);

            if (!$stmt->fetch()) {
                $errors[] = 'Selected category does not exist.';
            }
        }

        if ($base_price === '' || !is_numeric($base_price) || $base_price < 0) {
            $errors[] = 'Valid price is required.';
        }

        $series_length = function_exists('mb_strlen') ? mb_strlen($series, 'UTF-8') : strlen($series);
        if ($series_length > 100) {
            $errors[] = 'Series must be 100 characters or fewer.';
        }

        if ($quantity === '' || !ctype_digit($quantity)) {
            $errors[] = 'Valid stock quantity is required.';
        }

        if (!in_array($status, ['active', 'draft', 'deleted'])) {
            $errors[] = 'Invalid product status.';
        }

        // 處理圖片上傳
        if (empty($errors) && isset($_FILES['image_url']) && $_FILES['image_url']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image_url']['tmp_name'];
            $fileName = $_FILES['image_url']['name'];
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = uniqid() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExtension;
                
                // 實體儲存路徑
                $uploadFileDir = '../uploads/'; 
                
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }

                $dest_path = $uploadFileDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    // 資料庫儲存路徑
                    $image_url = 'uploads/' . $newFileName;
                } else {
                    $errors[] = 'Failed to move uploaded file. Check directory permissions.';
                }
            } else {
                $errors[] = 'Invalid file extension. Allowed types: ' . implode(', ', $allowedExtensions);
            }
        } elseif (isset($_FILES['image_url']) && $_FILES['image_url']['error'] !== UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Image upload error code: ' . $_FILES['image_url']['error'];
        }

        if ($status === 'active' && $image_url === '') {
            $errors[] = 'An active product must have a primary image.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $product_id = uuidv4();
                $product_slug = make_slug($name) . '-' . substr($product_id, 0, 8);

                $insert_product = $pdo->prepare("
                    INSERT INTO products (product_id, category_id, name, slug, description, series, base_price, status)
                    VALUES (:product_id, :category_id, :name, :slug, :description, :series, :base_price, :status)
                ");

                $insert_product->execute([
                    ':product_id' => $product_id,
                    ':category_id' => $category_id,
                    ':name' => $name,
                    ':slug' => $product_slug,
                    ':description' => $description,
                    ':series' => $series !== '' ? $series : null,
                    ':base_price' => $base_price,
                    ':status' => $status
                ]);

                $insert_inventory = $pdo->prepare("
                    INSERT INTO inventory (inventory_id, product_id, quantity, low_stock_threshold)
                    VALUES (:inventory_id, :product_id, :quantity, 5)
                ");

                $insert_inventory->execute([
                    ':inventory_id' => uuidv4(),
                    ':product_id' => $product_id,
                    ':quantity' => $quantity
                ]);

                if ($image_url !== '') {
                    $insert_image = $pdo->prepare("
                        INSERT INTO product_images (product_image_id, product_id, url, is_primary, sort_order)
                        VALUES (:product_image_id, :product_id, :url, 1, 1)
                    ");

                    $insert_image->execute([
                        ':product_image_id' => uuidv4(),
                        ':product_id' => $product_id,
                        ':url' => $image_url
                    ]);
                }

                for ($i = 0; $i < count($attribute_names); $i++) {
                    $attr_name = trim($attribute_names[$i]);
                    $attr_value = trim($attribute_values[$i]);

                    if ($attr_name === '' || $attr_value === '') {
                        continue;
                    }

                    $stmt = $pdo->prepare("
                        INSERT INTO product_attributes
                        (product_attribute_id, product_id, name, value)
                        VALUES
                        (:product_attribute_id, :product_id, :name, :value)
                    ");

                    $stmt->execute([
                        ':product_attribute_id' => uuidv4(),
                        ':product_id' => $product_id,
                        ':name' => $attr_name,
                        ':value' => $attr_value
                    ]);
                }

                $pdo->commit();

                $success_message = 'Product added successfully!';
                
                // 【修正】保留 $saved_image_url 用於前台成功後的畫面呈現，其他欄位正常清空
                $saved_image_url = $image_url; 
                $name = $category_id = $description = $series = $base_price = $quantity = $image_url = '';
                $status = 'active';

            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Add Product Error: " . $e->getMessage());
                $errors[] = 'Database error occurred while adding product.';
            }
        }
    }
}

$page_title = 'Add Product';
include '../includes/header.php';
?>

<div class="container" style="max-width: 600px;">
    <h1>Add Product</h1>

    <p><a href="products.php">&larr; Back to products</a></p>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="success" style="margin-bottom: 20px;">
            <p><?= e($success_message) ?></p>
            <?php if (!empty($saved_image_url)): ?>
                <div style="margin-top: 10px;">
                    <p style="font-size: 13px; color: #666;">Uploaded Image:</p>
                    <img src="../<?= e($saved_image_url) ?>" width="150" style="border: 1px solid #ddd; padding: 5px; border-radius: 4px;" alt="Uploaded Product">
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="add_product.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <p>
            <label>Product Name</label>
            <input type="text" name="name" value="<?= e($name ?? '') ?>" required>
        </p>

        <p>
            <label>Category</label>
            <?php if (empty($active_categories)): ?>
                <p class="warning">
                    No categories are available. Please create a category from Category Management before adding products.
                </p>
                <a href="categories.php" class="btn btn-secondary">Create Category</a>
            <?php else: ?>
                <select name="category_id" required>
                    <option value="">Select a category</option>
                    <?php foreach ($active_categories as $category): ?>
                        <option value="<?= e($category['category_id']) ?>" <?= ($category_id ?? '') === $category['category_id'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </p>

        <p>
            <label>Description</label>
            <textarea name="description" rows="4"><?= e($description ?? '') ?></textarea>
        </p>

        <p>
            <label>Series</label>
            <div class="series-input-group">
                <div class="series-option">
                    <label>
                        <input type="radio" name="series_mode" value="existing" checked> 
                        <span>Select Existing Series</span>
                    </label>
                    <select name="series_existing" id="series-existing-select">
                        <option value="">-- No Series --</option>
                    </select>
                </div>

                <div class="series-or">OR</div>

                <div class="series-option">
                    <label>
                        <input type="radio" name="series_mode" value="new"> 
                        <span>Enter New Series</span>
                    </label>
                    <input type="text" name="series_new" id="series-new-input" maxlength="100" style="display: none;">
                </div>
            </div>
            
            <!-- Hidden field to hold the final series value -->
            <input type="hidden" name="series" id="series-final-value">

            <small style="display: block; margin-top: 12px; color: #666; line-height: 1.4;">
                Series is used to group similar products within the same category. For example, different phone models of the same phone case design can share the same series. Select an existing series or create a new one for this product.
            </small>
        </p>

        <p>
            <label>Price</label>
            <input type="number" name="base_price" value="<?= e($base_price ?? '') ?>" min="0" step="1" required>
        </p>

        <p>
            <label>Stock Quantity</label>
            <input type="number" name="quantity" value="<?= e($quantity ?? '') ?>" min="0" step="1" required>
        </p>

        <p>
            <label>Product Image (從電腦上傳)</label>
            <input 
                type="file" 
                name="image_url" 
                id="image_input"
                accept="image/*"
                onchange="previewImage(this)"
            >
            <div id="local-preview-container" style="margin-top: 10px; display: none;">
                <p style="font-size: 13px; color: #666;">Preview:</p>
                <img id="local-preview" width="150" style="border: 1px solid #ddd; padding: 5px; border-radius: 4px;">
            </div>
        </p>

        <p>
            <label>Status</label>
            <select name="status">
                <option value="active" <?= ($status ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="draft" <?= ($status ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="deleted" <?= ($status ?? '') === 'deleted' ? 'selected' : '' ?>>Deleted</option>
            </select>
        </p>

        <div class="card" style="margin-top: 30px;">
            <h3>Product Attributes</h3>
            <p style="font-size: 13px; color: #666; margin-bottom: 15px;">
                Add product specifications such as color, material, compatibility, wattage, cable length, battery life, or waterproof rating.
            </p>

            <div id="attributes-container">
                <div class="attribute-row">
                    <input 
                        type="text" 
                        name="attribute_name[]" 
                        placeholder="Attribute name"
                    >

                    <input 
                        type="text" 
                        name="attribute_value[]" 
                        placeholder="Attribute value"
                    >

                    <button 
                        type="button" 
                        onclick="removeAttributeRow(this)"
                        class="btn btn-danger"
                    >
                        Remove
                    </button>
                </div>
            </div>

            <button 
                type="button" 
                onclick="addAttributeRow()"
                class="btn btn-secondary"
                style="margin-top: 5px;"
            >
                Add Attribute
            </button>
        </div>

        <button 
            type="submit" 
            class="btn btn-success"
            style="width: 100%; font-weight: bold; font-size: 16px; margin-top: 20px;"
            <?= empty($active_categories) ? 'disabled' : '' ?>
        >
            Add Product
        </button>
    </form>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('local-preview');
    const container = document.getElementById('local-preview-container');

    if (!preview || !container || !input.files || !input.files[0]) {
        return;
    }

    preview.src = URL.createObjectURL(input.files[0]);
    container.style.display = 'block';
}

function addAttributeRow() {
    const container = document.getElementById('attributes-container');
    const row = document.createElement('div');
    row.className = 'attribute-row';
    row.innerHTML = `
        <input type="text" name="attribute_name[]" placeholder="Attribute name">
        <input type="text" name="attribute_value[]" placeholder="Attribute value">
        <button type="button" onclick="removeAttributeRow(this)" class="btn btn-danger">Remove</button>
    `;
    container.appendChild(row);
}

function removeAttributeRow(button) {
    const row = button.closest('.attribute-row');
    if (row) {
        row.remove();
    }
}

// Series field handling
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.querySelector('select[name="category_id"]');
    const seriesExistingSelect = document.getElementById('series-existing-select');
    const seriesNewInput = document.getElementById('series-new-input');
    const seriesModeRadios = document.querySelectorAll('input[name="series_mode"]');
    const seriesFinalValue = document.getElementById('series-final-value');
    const form = document.querySelector('form');

    // Update series dropdown when category changes
    function updateSeriesDropdown() {
        const categoryId = categorySelect.value;
        
        if (!categoryId) {
            seriesExistingSelect.innerHTML = '<option value="">-- No Series --</option>';
            seriesExistingSelect.disabled = true;
            return;
        }

        seriesExistingSelect.disabled = true;
        seriesExistingSelect.innerHTML = '<option value="">Loading...</option>';

        fetch('get_series_ajax.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'category_id=' + encodeURIComponent(categoryId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && Array.isArray(data.series)) {
                let html = '<option value="">-- No Series --</option>';
                data.series.forEach(series => {
                    html += '<option value="' + escapeHtml(series) + '">' + escapeHtml(series) + '</option>';
                });
                seriesExistingSelect.innerHTML = html;
                seriesExistingSelect.disabled = false;
            } else {
                seriesExistingSelect.innerHTML = '<option value="">-- No Series --</option>';
                seriesExistingSelect.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error loading series:', error);
            seriesExistingSelect.innerHTML = '<option value="">-- No Series --</option>';
            seriesExistingSelect.disabled = false;
        });
    }

    // Toggle series input fields based on selected mode
    function updateSeriesModeUI() {
        const selectedMode = document.querySelector('input[name="series_mode"]:checked').value;
        
        if (selectedMode === 'existing') {
            seriesExistingSelect.style.display = 'block';
            seriesNewInput.style.display = 'none';
            seriesNewInput.value = '';
        } else {
            seriesExistingSelect.style.display = 'none';
            seriesExistingSelect.value = '';
            seriesNewInput.style.display = 'block';
        }
    }

    // Set final series value before form submission
    function updateFinalSeriesValue() {
        const selectedMode = document.querySelector('input[name="series_mode"]:checked').value;
        
        if (selectedMode === 'existing') {
            seriesFinalValue.value = seriesExistingSelect.value || '';
        } else {
            seriesFinalValue.value = seriesNewInput.value.trim() || '';
        }
    }

    // Event listeners
    if (categorySelect) {
        categorySelect.addEventListener('change', updateSeriesDropdown);
    }

    seriesModeRadios.forEach(radio => {
        radio.addEventListener('change', updateSeriesModeUI);
    });

    // Update series value before form submission
    if (form) {
        form.addEventListener('submit', updateFinalSeriesValue);
    }

    // Initialize on page load
    updateSeriesDropdown();
    updateSeriesModeUI();
});

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
</script>

<?php include '../includes/footer.php'; ?>
