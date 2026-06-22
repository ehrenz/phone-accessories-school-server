<?php
require_once 'admin_auth.php';

function admin_uuidv4()
{
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function admin_make_slug($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'product-' . time();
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
            AND status = 'active'
            ORDER BY series ASC
        ");
        $stmt->execute([':category_id' => $category_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Get Series Error: " . $e->getMessage());
        return [];
    }
}

$product_id = $_GET['id'] ?? '';
$errors = [];
$success_message = '';

if ($product_id === '') {
    header('Location: products.php');
    exit;
}

// Load existing product
try {
    $stmt = $pdo->prepare("
        SELECT
            p.product_id,
            p.category_id,
            p.name,
            p.slug,
            p.description,
            p.series,
            p.base_price,
            p.status,
            c.name AS category_name,
            i.quantity AS stock_quantity,
            i.low_stock_threshold,
            pi.url AS image_url
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN inventory i ON p.product_id = i.product_id
        LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
            AND pi.is_primary = 1
        WHERE p.product_id = :product_id
        LIMIT 1
    ");

    $stmt->execute([':product_id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: products.php');
        exit;
    }

} catch (PDOException $e) {
    error_log('Edit Product Load Error: ' . $e->getMessage());
    header('Location: products.php');
    exit;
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

// Update product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_SESSION['csrf_token'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = 'Security token mismatch. Please refresh and try again.';
        }
    }

    $name = trim($_POST['name'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $series = trim($_POST['series'] ?? '');
    $base_price = trim($_POST['base_price'] ?? '');
    $status = $_POST['status'] ?? 'active';
    
    // Safety check for deletions
    if ($status === 'deleted') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = :id");
        $stmt->execute([':id' => $product_id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $status = 'inactive';
            $success_message = 'Note: Status set to inactive instead of deleted due to order history.';
        }
    }
    
    $stock_quantity = trim($_POST['stock_quantity'] ?? '');
    $low_stock_threshold = trim($_POST['low_stock_threshold'] ?? '');
    
    // Keep the database-backed primary image unless a new upload succeeds.
    $image_url = $product['image_url'] ?? '';

    $attribute_names = $_POST['attribute_name'] ?? [];
    $attribute_values = $_POST['attribute_value'] ?? [];

    if ($name === '') {
        $errors[] = 'Product name is required.';
    }

    if (empty($active_categories)) {
        $errors[] = 'Please create a category before editing products.';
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

    if ($base_price === '' || !is_numeric($base_price) || (float) $base_price < 0) {
        $errors[] = 'Price must be a valid number.';
    }

    $series_length = function_exists('mb_strlen') ? mb_strlen($series, 'UTF-8') : strlen($series);
    if ($series_length > 100) {
        $errors[] = 'Series must be 100 characters or fewer.';
    }

    if ($stock_quantity === '' || !ctype_digit((string) $stock_quantity)) {
        $errors[] = 'Stock quantity must be a valid number.';
    }

    if ($low_stock_threshold === '' || !ctype_digit((string) $low_stock_threshold)) {
        $errors[] = 'Low stock threshold must be a valid number.';
    }

    if (!in_array($status, ['active', 'draft', 'deleted'])) {
        $errors[] = 'Invalid status.';
    }

    // 【新增】處理檔案上傳的驗證邏輯
    if (empty($errors) && isset($_FILES['image_url']) && $_FILES['image_url']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['image_url']['tmp_name'];
        $fileName = $_FILES['image_url']['name'];
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (in_array($fileExtension, $allowedExtensions)) {
            // 生成唯一檔名，避免重複
            $newFileName = uniqid() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExtension;
            
            // 設定存放圖片的實體資料夾路徑 (根據你的專案結構，假設在上一層的 uploads 內)
            $uploadFileDir = '../uploads/'; 
            
            // 如果資料夾不存在就自動建立
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }

            $dest_path = $uploadFileDir . $newFileName;

            // 將暫存檔搬移到目標資料夾
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                // 上傳成功，更新資料庫要填入的相對路徑路徑
                $image_url = 'uploads/' . $newFileName;
            } else {
                $errors[] = 'Failed to move uploaded file. Check directory permissions.';
            }
        } else {
            $errors[] = 'Invalid file extension. Allowed types: ' . implode(', ', $allowedExtensions);
        }
    } elseif (isset($_FILES['image_url']) && $_FILES['image_url']['error'] !== UPLOAD_ERR_NO_FILE) {
        // 如果使用者有選檔案，但上傳過程發生其他錯誤（例如檔案太大之類的）
        $errors[] = 'Image upload error code: ' . $_FILES['image_url']['error'];
    }

    if ($status === 'active' && $image_url === '') {
        $errors[] = 'An active product must have a primary image.';
    }

    // 執行資料庫寫入
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Update product
            $slug = admin_make_slug($name);

            $stmt = $pdo->prepare("
                UPDATE products
                SET category_id = :category_id,
                    name = :name,
                    slug = :slug,
                    description = :description,
                    series = :series,
                    base_price = :base_price,
                    status = :status
                WHERE product_id = :product_id
            ");

            $stmt->execute([
                ':category_id' => $category_id,
                ':name' => $name,
                ':slug' => $slug,
                ':description' => $description,
                ':series' => $series !== '' ? $series : null,
                ':base_price' => (float) $base_price,
                ':status' => $status,
                ':product_id' => $product_id
            ]);

            // Update inventory
            $stmt = $pdo->prepare("
                SELECT inventory_id
                FROM inventory
                WHERE product_id = :product_id
                LIMIT 1
            ");
            $stmt->execute([':product_id' => $product_id]);
            $inventory = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($inventory) {
                $stmt = $pdo->prepare("
                    UPDATE inventory
                    SET quantity = :quantity,
                        low_stock_threshold = :low_stock_threshold,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE product_id = :product_id
                ");
                $stmt->execute([
                    ':quantity' => (int) $stock_quantity,
                    ':low_stock_threshold' => (int) $low_stock_threshold,
                    ':product_id' => $product_id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO inventory
                    (inventory_id, product_id, quantity, low_stock_threshold, updated_at)
                    VALUES
                    (:inventory_id, :product_id, :quantity, :low_stock_threshold, CURRENT_TIMESTAMP)
                ");
                $stmt->execute([
                    ':inventory_id' => admin_uuidv4(),
                    ':product_id' => $product_id,
                    ':quantity' => (int) $stock_quantity,
                    ':low_stock_threshold' => (int) $low_stock_threshold
                ]);
            }

            // Update primary image 
            // 【說明】這裡不用動，因為上面上傳成功後已經把新路徑塞給 $image_url 了
            if ($image_url !== '') {
                $stmt = $pdo->prepare("
                    SELECT product_image_id
                    FROM product_images
                    WHERE product_id = :product_id
                    AND is_primary = 1
                    LIMIT 1
                ");
                $stmt->execute([':product_id' => $product_id]);
                $image = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($image) {
                    $stmt = $pdo->prepare("
                        UPDATE product_images
                        SET url = :url
                        WHERE product_image_id = :product_image_id
                    ");
                    $stmt->execute([
                        ':url' => $image_url,
                        ':product_image_id' => $image['product_image_id']
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO product_images
                        (product_image_id, product_id, url, is_primary, sort_order)
                        VALUES
                        (:product_image_id, :product_id, :url, 1, 1)
                    ");
                    $stmt->execute([
                        ':product_image_id' => admin_uuidv4(),
                        ':product_id' => $product_id,
                        ':url' => $image_url
                    ]);
                }
            }

            // Replace product attributes
            $stmt = $pdo->prepare("
                DELETE FROM product_attributes
                WHERE product_id = :product_id
            ");
            $stmt->execute([':product_id' => $product_id]);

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
                    ':product_attribute_id' => admin_uuidv4(),
                    ':product_id' => $product_id,
                    ':name' => $attr_name,
                    ':value' => $attr_value
                ]);
            }

            $pdo->commit();

            header('Location: edit_product.php?id=' . urlencode($product_id) . '&success=1');
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Edit Product Update Error: ' . $e->getMessage());
            $errors[] = 'Unable to update product.';
        }
    }
}

// Reload product after possible update/error
try {
    $stmt = $pdo->prepare("
        SELECT
            p.product_id,
            p.category_id,
            p.name,
            p.slug,
            p.description,
            p.series,
            p.base_price,
            p.status,
            c.name AS category_name,
            i.quantity AS stock_quantity,
            i.low_stock_threshold,
            pi.url AS image_url
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN inventory i ON p.product_id = i.product_id
        LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
            AND pi.is_primary = 1
        WHERE p.product_id = :product_id
        LIMIT 1
    ");
    $stmt->execute([':product_id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Edit Product Reload Error: ' . $e->getMessage());
}

// Load product attributes
try {
    $stmt = $pdo->prepare("
        SELECT product_attribute_id, name, value
        FROM product_attributes
        WHERE product_id = :product_id
        ORDER BY name ASC
    ");
    $stmt->execute([':product_id' => $product_id]);
    $attributes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Load Product Attributes Error: ' . $e->getMessage());
    $attributes = [];
}

$page_title = 'Edit Product';
include '../includes/header.php';
?>

<div class="container" style="max-width: 800px;">
    <h1>Edit Product</h1>

    <p>
        <a href="products.php">&larr; Back to Products</a>
    </p>

    <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
        <div class="success">
            Product updated successfully.
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_product.php?id=<?= e($product_id) ?>" enctype="multipart/form-data">
        <?php if (isset($_SESSION['csrf_token'])): ?>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <?php endif; ?>

        <p>
            <label>Product Name</label>
            <input type="text" name="name" value="<?= e($product['name']) ?>" required>
        </p>

        <p>
            <label>Category</label>
            <?php if (empty($active_categories)): ?>
                <p class="warning">
                    No categories are available. Please create a category from Category Management before editing products.
                </p>
                <a href="categories.php" class="btn btn-secondary">Create Category</a>
            <?php else: ?>
                <select name="category_id" required>
                    <option value="">Select a category</option>
                    <?php foreach ($active_categories as $category): ?>
                        <option value="<?= e($category['category_id']) ?>" <?= ($category_id ?? $product['category_id']) === $category['category_id'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </p>

        <p>
            <label>Description</label>
            <textarea name="description" rows="5"><?= e($product['description']) ?></textarea>
        </p>

        <p>
            <label>Series</label>
            <div class="series-input-group">
                <div class="series-option">
                    <label>
                        <input type="radio" name="series_mode" value="existing" <?= ($product['series'] ?? '') ? 'checked' : 'checked' ?>> 
                        <span>Select Existing Series</span>
                    </label>
                    <select name="series_existing" id="series-existing-select">
                        <option value="">-- No Series --</option>
                    </select>
                </div>

                <div class="series-or">OR</div>

                <div class="series-option">
                    <label>
                        <input type="radio" name="series_mode" value="new" <?= !($product['series'] ?? '') ? 'checked' : '' ?>> 
                        <span>Enter New Series</span>
                    </label>
                    <input type="text" name="series_new" id="series-new-input" maxlength="100" value="<?= e($product['series'] ?? '') ?>" style="display: none;">
                </div>
            </div>
            
            <!-- Hidden field to hold the final series value -->
            <input type="hidden" name="series" id="series-final-value" value="<?= e($product['series'] ?? '') ?>">

            <small style="display: block; margin-top: 12px; color: #666; line-height: 1.4;">
                Series is used to group similar products within the same category. For example, different phone models of the same phone case design can share the same series. Select an existing series or create a new one for this product.
            </small>
        </p>

        <p>
            <label>Price</label>
            <input type="number" name="base_price" value="<?= e($product['base_price']) ?>" min="0" step="0.01"
                required>
        </p>

        <p>
            <label>Stock Quantity</label>
            <input type="number" name="stock_quantity" value="<?= e($product['stock_quantity'] ?? 0) ?>" min="0"
                required>
        </p>

        <p>
            <label>Low Stock Threshold</label>
            <input type="number" name="low_stock_threshold" value="<?= e($product['low_stock_threshold'] ?? 5) ?>"
                min="0" required>
        </p>

        <?php if (isset($_SESSION['csrf_token'])): ?>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <?php endif; ?>

        <p>
            <label>Upload Product Image (從電腦上傳)</label>
            <input type="file" name="image_url" accept="image/*">
        </p>

        <?php if (!empty($product['image_url'])): ?>
            <p style="margin-top: -10px;">
                <span style="font-size: 12px; color: #666;">Current Image:</span><br>
                <img src="../<?= e($product['image_url']) ?>" width="120" alt="Product Image"
                    style="border: 1px solid #ddd; padding: 5px;">
            </p>
        <?php endif; ?>

        <?php if (!empty($product['image_url'])): ?>
            <p>
                <img src="../<?= e($product['image_url']) ?>" width="120" alt="Product Image">
            </p>
        <?php endif; ?>

        <p>
            <label>Status</label>
            <select name="status">
                <?php foreach (['active', 'draft', 'deleted'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $product['status'] === $status ? 'selected' : '' ?>>
                        <?= e($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <div class="card" style="margin-top: 30px;">
            <h3>Product Attributes</h3>
            <p style="font-size: 13px; color: #666; margin-bottom: 15px;">
                Add product specifications such as color, material, compatibility, wattage, cable length, battery life,
                or waterproof rating.
            </p>

            <div id="attributes-container">
                <?php if (!empty($attributes)): ?>
                    <?php foreach ($attributes as $attr): ?>
                        <div class="attribute-row">
                            <input type="text" name="attribute_name[]" value="<?= e($attr['name']) ?>"
                                placeholder="Attribute name">

                            <input type="text" name="attribute_value[]" value="<?= e($attr['value']) ?>"
                                placeholder="Attribute value">

                            <button type="button" onclick="removeAttributeRow(this)" class="btn btn-danger">
                                Remove
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="attribute-row">
                        <input type="text" name="attribute_name[]" placeholder="Attribute name">

                        <input type="text" name="attribute_value[]" placeholder="Attribute value">

                        <button type="button" onclick="removeAttributeRow(this)" class="btn btn-danger">
                            Remove
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <button type="button" onclick="addAttributeRow()" class="btn btn-secondary" style="margin-top: 5px;">
                Add Attribute
            </button>
        </div>

        <button type="submit" class="btn btn-primary"
            style="width: 100%; font-weight: bold; font-size: 16px; margin-top: 20px;"
            <?= empty($active_categories) ? 'disabled' : '' ?>>
            Update Product
        </button>
    </form>
</div>

<script>
    function addAttributeRow() {
        const container = document.getElementById('attributes-container');

        const row = document.createElement('div');
        row.className = 'attribute-row';

        row.innerHTML = `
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
        const currentSeries = '<?= e($product['series'] ?? '') ?>';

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

            fetch('../get_series_ajax.php', {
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
                        const isSelected = series === currentSeries ? 'selected' : '';
                        html += '<option value="' + escapeHtml(series) + '" ' + isSelected + '>' + escapeHtml(series) + '</option>';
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
