<?php
require_once 'admin_auth.php';

$errors = [];
$success_message = '';

function billboard_local_path($path) {
    $url_path = parse_url($path, PHP_URL_PATH);
    $base_path = '/phone_accessories';

    if (strpos($url_path, $base_path . '/') === 0) {
        $url_path = substr($url_path, strlen($base_path));
    }

    return dirname(__DIR__) . $url_path;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Security token mismatch. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        if ($action === 'reorder') {
            $ordered_ids = $_POST['billboard_order'] ?? [];

            if (is_array($ordered_ids)) {
                try {
                    $stmt = $pdo->prepare("UPDATE billboards SET sort_order = :sort_order WHERE id = :id");

                    foreach ($ordered_ids as $index => $ordered_id) {
                        $stmt->execute([
                            ':sort_order' => $index + 1,
                            ':id' => (int)$ordered_id
                        ]);
                    }

                    $success_message = 'Billboard order updated successfully.';
                } catch (PDOException $e) {
                    error_log("Reorder Billboards Error: " . $e->getMessage());
                    $errors[] = 'Failed to update billboard order. Please try again.';
                }
            }
        } elseif ($action === 'delete' && $id > 0) {
            try {
                $stmt = $pdo->prepare("SELECT image_path FROM billboards WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $id]);
                $billboard = $stmt->fetch(PDO::FETCH_ASSOC);

                $stmt = $pdo->prepare("DELETE FROM billboards WHERE id = :id");
                $stmt->execute([':id' => $id]);

                if ($billboard && !empty($billboard['image_path'])) {
                    $image_path = billboard_local_path($billboard['image_path']);
                    $normalized_image_path = str_replace('\\', '/', $image_path);
                    if (strpos($normalized_image_path, 'assets/images/billboards/') !== false && file_exists($image_path)) {
                        unlink($image_path);
                    }
                }

                $success_message = 'Billboard deleted successfully.';
            } catch (PDOException $e) {
                error_log("Delete Billboard Error: " . $e->getMessage());
                $errors[] = 'Failed to delete billboard. Please try again.';
            }
        }
    }
}

try {
    $stmt = $pdo->query("
        SELECT id, name, title, description, button_text, image_path, link_type, product_id, category_id, active, sort_order
        FROM billboards
        ORDER BY sort_order ASC, id ASC
    ");
    $billboards = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Billboard Admin Error: " . $e->getMessage());
    $billboards = [];
}

$page_title = 'Manage Billboards';
include '../includes/header.php';
?>

<div class="container">
    <div class="page-heading-row">
        <h1>Manage Billboards</h1>
        <a href="add_billboard.php" class="btn btn-primary">Add Billboard</a>
    </div>
    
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

    <div class="billboards-management">
        <p style="color: #666; margin-bottom: 20px;">
            Add, edit, or delete homepage billboards below. Active billboards with images appear on the homepage immediately.
        </p>

        <?php if (!empty($billboards)): ?>
            <form method="POST" id="reorder-form" class="reorder-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="reorder">
                <div id="reorder-inputs"></div>
                <span class="reorder-status" id="reorder-status">Drag from the handle, then save.</span>
                <button type="submit" class="btn btn-primary" id="save-order-btn" disabled>Save New Order</button>
            </form>

            <div class="billboards-grid" id="billboards-grid">
                <?php foreach ($billboards as $billboard): ?>
                    <div class="billboard-card" data-billboard-id="<?= e($billboard['id']) ?>">
                        <button type="button" class="drag-handle" draggable="true" aria-label="Drag billboard to reorder">
                            Move
                        </button>
                        <div class="billboard-preview">
                            <?php if ($billboard['image_path'] && file_exists(billboard_local_path($billboard['image_path']))): ?>
                                <img src="<?= e($billboard['image_path']) ?>" alt="<?= e($billboard['title']) ?>" draggable="false">
                            <?php else: ?>
                                <div style="background-color: #f0f0f0; padding: 40px; border-radius: 4px; text-align: center; color: #999;">
                                    No image
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="billboard-info">
                            <h3><?= e($billboard['name']) ?></h3>
                            <p><strong>Title:</strong> <?= e($billboard['title']) ?: '(no title)' ?></p>
                            <p><strong>Button:</strong> <?= e($billboard['button_text'] ?: 'Shop Now') ?></p>
                            <p><strong>Status:</strong> <?= (int)$billboard['active'] === 1 ? 'Active' : 'Inactive' ?></p>
                            <p><strong>Link Type:</strong> <?= e(ucfirst($billboard['link_type'])) ?></p>
                            <p><strong>Position:</strong> <span class="position-label"></span></p>
                            <div class="billboard-actions">
                                <a href="edit_billboard.php?id=<?= e($billboard['id']) ?>" class="btn btn-primary">
                                    Edit
                                </a>
                                <button type="button" class="btn btn-danger" data-delete-open data-billboard-id="<?= e($billboard['id']) ?>" data-billboard-title="<?= e($billboard['title'] ?: $billboard['name']) ?>">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>No billboards found.</p>
        <?php endif; ?>
    </div>
</div>

<div class="delete-modal" id="delete-modal" aria-hidden="true">
    <div class="delete-modal-panel" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
        <h2 id="delete-modal-title">Delete Billboard?</h2>
        <p>Are you sure you want to delete <strong id="delete-billboard-name">this billboard</strong>?</p>

        <form method="POST" id="delete-billboard-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="delete-billboard-id" value="">

            <div class="delete-modal-actions">
                <button type="submit" class="btn btn-danger">Delete</button>
                <button type="button" class="btn btn-secondary" data-delete-close>Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
    .billboards-management {
        margin: 20px 0;
    }

    .page-heading-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
    }

    .page-heading-row h1 {
        margin: 0;
    }

    .billboards-grid {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 20px;
    }

    .reorder-form {
        align-items: center;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        margin-bottom: 14px;
    }

    .reorder-status {
        color: #666;
        font-size: 13px;
    }

    .reorder-status.is-dirty {
        color: #856404;
        font-weight: bold;
    }

    .billboard-card {
        align-items: stretch;
        border: 1px solid #ddd;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: grid;
        grid-template-columns: 70px minmax(420px, 45%) 1fr;
        min-height: 240px;
        overflow: hidden;
        transition: box-shadow 0.15s ease, opacity 0.15s ease, transform 0.15s ease;
    }

    .billboard-card.is-dragging {
        opacity: 0.35;
    }

    .drop-placeholder {
        background: #e7f1ff;
        border: 2px dashed #007bff;
        border-radius: 8px;
        min-height: 240px;
    }

    .drag-handle {
        align-items: center;
        background: #f8f9fa;
        border: 0;
        border-right: 1px solid #ddd;
        color: #555;
        cursor: grab;
        display: flex;
        font-size: 12px;
        font-weight: bold;
        justify-content: center;
        letter-spacing: 0.04em;
        padding: 0;
        text-transform: uppercase;
        width: 100%;
    }

    .drag-handle:active {
        cursor: grabbing;
    }

    .drag-handle:hover {
        background: #e9ecef;
        color: #111;
    }

    .billboard-preview {
        width: 100%;
        height: 100%;
        min-height: 240px;
        overflow: hidden;
        background-color: #f8f9fa;
    }

    .billboard-preview img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center;
    }

    .billboard-info {
        padding: 15px;
    }

    .billboard-info h3 {
        margin: 0 0 10px 0;
        font-size: 18px;
    }

    .billboard-info p {
        margin: 8px 0;
        font-size: 14px;
    }

    .billboard-info strong {
        display: inline-block;
        min-width: 80px;
    }

    .billboard-actions {
        display: flex;
        gap: 8px;
        margin-top: 12px;
    }

    @media (max-width: 760px) {
        .billboard-card {
            grid-template-columns: 56px 1fr;
        }

        .billboard-preview {
            grid-column: 2;
            height: 220px;
            min-height: 220px;
        }

        .billboard-info {
            grid-column: 1 / -1;
        }

        .reorder-form {
            align-items: stretch;
            flex-direction: column;
        }
    }

    .btn {
        display: inline-block;
        padding: 8px 16px;
        background-color: #007bff;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        border: none;
        cursor: pointer;
        font-size: 14px;
    }

    .btn:disabled {
        cursor: not-allowed;
        opacity: 0.55;
    }

    .btn:hover {
        background-color: #0056b3;
    }

    .btn-primary {
        background-color: #007bff;
    }

    .btn-primary:hover {
        background-color: #0056b3;
    }

    .btn-danger {
        background-color: #dc3545;
    }

    .btn-danger:hover {
        background-color: #b02a37;
    }

    .btn-secondary {
        background-color: #6c757d;
    }

    .btn-secondary:hover {
        background-color: #545b62;
    }

    .delete-modal {
        align-items: center;
        background: rgba(0, 0, 0, 0.55);
        display: none;
        inset: 0;
        justify-content: center;
        padding: 20px;
        position: fixed;
        z-index: 10000;
    }

    .delete-modal.is-open {
        display: flex;
    }

    .delete-modal-panel {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        max-width: 420px;
        padding: 24px;
        width: 100%;
    }

    .delete-modal-panel h2 {
        margin: 0 0 10px;
    }

    .delete-modal-panel p {
        color: #555;
        line-height: 1.5;
        margin: 0 0 20px;
    }

    .delete-modal-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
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
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('delete-modal');
    const idInput = document.getElementById('delete-billboard-id');
    const nameTarget = document.getElementById('delete-billboard-name');
    const openButtons = document.querySelectorAll('[data-delete-open]');
    const closeButtons = document.querySelectorAll('[data-delete-close]');

    function openModal(button) {
        idInput.value = button.dataset.billboardId || '';
        nameTarget.textContent = button.dataset.billboardTitle || 'this billboard';
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        idInput.value = '';
    }

    openButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            openModal(button);
        });
    });

    closeButtons.forEach(function (button) {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    const grid = document.getElementById('billboards-grid');
    const reorderInputs = document.getElementById('reorder-inputs');
    const saveOrderButton = document.getElementById('save-order-btn');
    const reorderStatus = document.getElementById('reorder-status');
    let draggedCard = null;
    let placeholder = null;
    let originalNextSibling = null;

    function refreshPositions() {
        if (!grid) {
            return;
        }

        grid.querySelectorAll('.billboard-card').forEach(function (card, index) {
            const label = card.querySelector('.position-label');

            if (label) {
                label.textContent = index + 1;
            }
        });
    }

    function rebuildOrderInputs() {
        if (!grid || !reorderInputs) {
            return;
        }

        reorderInputs.innerHTML = '';
        grid.querySelectorAll('.billboard-card').forEach(function (card) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'billboard_order[]';
            input.value = card.dataset.billboardId;
            reorderInputs.appendChild(input);
        });
    }

    function getTargetCard(event) {
        const cards = [...grid.querySelectorAll('.billboard-card:not(.is-dragging)')];

        return cards.reduce(function (closest, card) {
            const box = card.getBoundingClientRect();
            const offset = event.clientY - box.top - box.height / 2;

            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: card };
            }

            return closest;
        }, { offset: Number.NEGATIVE_INFINITY, element: null }).element;
    }

    if (grid) {
        grid.addEventListener('dragstart', function (event) {
            const handle = event.target.closest('.drag-handle');

            if (!handle) {
                event.preventDefault();
                return;
            }

            draggedCard = handle.closest('.billboard-card');

            if (!draggedCard) {
                event.preventDefault();
                return;
            }

            placeholder = document.createElement('div');
            placeholder.className = 'drop-placeholder';
            placeholder.style.height = draggedCard.offsetHeight + 'px';
            originalNextSibling = draggedCard.nextElementSibling;
            grid.insertBefore(placeholder, draggedCard.nextSibling);

            draggedCard.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', draggedCard.dataset.billboardId || '');

            setTimeout(function () {
                if (draggedCard) {
                    draggedCard.style.display = 'none';
                }
            }, 0);
        });

        grid.addEventListener('dragover', function (event) {
            event.preventDefault();

            if (!draggedCard) {
                return;
            }

            const dropTarget = getTargetCard(event);

            if (dropTarget) {
                grid.insertBefore(placeholder, dropTarget);
            } else if (placeholder) {
                grid.appendChild(placeholder);
            }
        });

        grid.addEventListener('dragend', function () {
            const orderChanged = placeholder && placeholder.nextElementSibling !== originalNextSibling;

            if (draggedCard && placeholder) {
                draggedCard.style.display = '';
                grid.insertBefore(draggedCard, placeholder);
                placeholder.remove();
                draggedCard.classList.remove('is-dragging');
            }

            draggedCard = null;
            placeholder = null;
            originalNextSibling = null;
            refreshPositions();
            rebuildOrderInputs();

            if (saveOrderButton && orderChanged) {
                saveOrderButton.disabled = false;
            }

            if (reorderStatus && orderChanged) {
                reorderStatus.textContent = 'Order changed. Save to update the homepage.';
                reorderStatus.classList.add('is-dirty');
            }
        });

        refreshPositions();
        rebuildOrderInputs();
    }
});
</script>

<?php include '../includes/footer.php'; ?>
