<?php
require_once 'admin_auth.php';

$errors = [];
$success_message = '';
$tables = [];
$table_counts = [];
$selected_table = $_GET['table'] ?? '';
$mode = $_GET['mode'] ?? 'view';
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;

function db_quote_identifier($identifier) {
    return '`' . str_replace('`', '``', $identifier) . '`';
}

function db_table_url($table, $params = []) {
    return 'database.php?' . http_build_query(array_merge(['table' => $table], $params));
}

function db_column_options($type) {
    if (!preg_match("/^enum\((.*)\)$/", $type, $matches)) {
        return [];
    }

    $values = str_getcsv($matches[1], ',', "'");
    return array_map('stripslashes', $values);
}

function db_normalize_value($value, $column) {
    if ($value === '' && strtoupper($column['Null']) === 'YES') {
        return null;
    }

    return $value;
}

function db_render_field($column, $value = '', $readonly = false, $skip_required = false) {
    $name = 'values[' . $column['Field'] . ']';
    $id = 'field_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $column['Field']);
    $type = strtolower($column['Type']);
    $enum_options = db_column_options($type);
    $required = !$skip_required && strtoupper($column['Null']) === 'NO' && $column['Default'] === null && stripos($column['Extra'], 'auto_increment') === false;
    ?>
    <div class="db-form-field">
        <label for="<?= e($id) ?>">
            <?= e($column['Field']) ?>
            <small><?= e($column['Type']) ?><?= strtoupper($column['Null']) === 'YES' ? ' / nullable' : '' ?></small>
        </label>

        <?php if (!empty($enum_options)): ?>
            <select id="<?= e($id) ?>" name="<?= e($name) ?>" <?= $readonly ? 'disabled' : '' ?> <?= $required ? 'required' : '' ?>>
                <?php if (strtoupper($column['Null']) === 'YES'): ?>
                    <option value="">NULL</option>
                <?php endif; ?>
                <?php foreach ($enum_options as $option): ?>
                    <option value="<?= e($option) ?>" <?= (string)$value === (string)$option ? 'selected' : '' ?>>
                        <?= e($option) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($readonly): ?>
                <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
            <?php endif; ?>
        <?php elseif (strpos($type, 'text') !== false || strpos($type, 'blob') !== false): ?>
            <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="4" <?= $readonly ? 'readonly' : '' ?> <?= $required ? 'required' : '' ?>><?= e($value) ?></textarea>
        <?php else: ?>
            <?php
                $input_type = 'text';
                $step = '';

                if (preg_match('/int|decimal|double|float/', $type)) {
                    $input_type = 'number';
                    $step = preg_match('/decimal|double|float/', $type) ? ' step="0.01"' : ' step="1"';
                } elseif (strpos($type, 'date') !== false && strpos($type, 'datetime') === false && strpos($type, 'timestamp') === false) {
                    $input_type = 'date';
                } elseif (strpos($type, 'datetime') !== false || strpos($type, 'timestamp') !== false) {
                    $input_type = 'datetime-local';
                    if ($value !== '' && $value !== null) {
                        $value = date('Y-m-d\TH:i', strtotime($value));
                    }
                }
            ?>
            <input id="<?= e($id) ?>" type="<?= e($input_type) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>" <?= $readonly ? 'readonly' : '' ?><?= $step ?> <?= $required ? 'required' : '' ?>>
        <?php endif; ?>
    </div>
    <?php
}

try {
    $stmt = $pdo->query("SHOW FULL TABLES");
    foreach ($stmt->fetchAll(PDO::FETCH_NUM) as $row) {
        $tables[$row[0]] = [
            'name' => $row[0],
            'type' => $row[1]
        ];
    }

    foreach ($tables as $table_name => $table_info) {
        try {
            $count_stmt = $pdo->query("SELECT COUNT(*) AS count FROM " . db_quote_identifier($table_name));
            $table_counts[$table_name] = (int)$count_stmt->fetchColumn();
        } catch (PDOException $e) {
            $table_counts[$table_name] = 0;
        }
    }
} catch (PDOException $e) {
    error_log('Database Management Table List Error: ' . $e->getMessage());
    $errors[] = 'Unable to load database tables.';
}

if ($selected_table === '' || !isset($tables[$selected_table])) {
    $selected_table = array_key_first($tables) ?: '';
}

$selected_info = $selected_table !== '' ? $tables[$selected_table] : null;
$is_view = $selected_info && strtoupper($selected_info['type']) === 'VIEW';
$columns = [];
$primary_columns = [];
$row_for_edit = null;
$rows = [];
$total_records = 0;

if ($selected_table !== '') {
    try {
        $stmt = $pdo->query("DESCRIBE " . db_quote_identifier($selected_table));
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($columns as $column) {
            if ($column['Key'] === 'PRI') {
                $primary_columns[] = $column['Field'];
            }
        }
    } catch (PDOException $e) {
        error_log('Database Management Describe Error: ' . $e->getMessage());
        $errors[] = 'Unable to describe selected table.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Security token mismatch. Please refresh and try again.';
    } else {
        $post_action = $_POST['db_action'] ?? '';
        $post_table = $_POST['table'] ?? '';

        if (!isset($tables[$post_table])) {
            $errors[] = 'Invalid table selected.';
        } elseif (strtoupper($tables[$post_table]['type']) === 'VIEW') {
            $errors[] = 'Views are read-only.';
        } else {
            $selected_table = $post_table;
            $selected_info = $tables[$selected_table];

            try {
                $stmt = $pdo->query("DESCRIBE " . db_quote_identifier($selected_table));
                $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $column_map = [];
                $primary_columns = [];

                foreach ($columns as $column) {
                    $column_map[$column['Field']] = $column;
                    if ($column['Key'] === 'PRI') {
                        $primary_columns[] = $column['Field'];
                    }
                }

                if ($post_action === 'add') {
                    $values = $_POST['values'] ?? [];
                    $insert_columns = [];
                    $placeholders = [];
                    $params = [];

                    foreach ($columns as $column) {
                        if (stripos($column['Extra'], 'auto_increment') !== false) {
                            continue;
                        }

                        if (!array_key_exists($column['Field'], $values)) {
                            continue;
                        }

                        if ($values[$column['Field']] === '' && $column['Default'] !== null) {
                            continue;
                        }

                        $insert_columns[] = db_quote_identifier($column['Field']);
                        $placeholders[] = ':' . $column['Field'];
                        $params[':' . $column['Field']] = db_normalize_value($values[$column['Field']], $column);
                    }

                    if (empty($insert_columns)) {
                        throw new Exception('No writable columns were submitted.');
                    }

                    $sql = "INSERT INTO " . db_quote_identifier($selected_table) . " (" . implode(', ', $insert_columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $success_message = 'Record added successfully.';
                    $mode = 'view';
                } elseif ($post_action === 'edit') {
                    $values = $_POST['values'] ?? [];
                    $pk_values = $_POST['pk'] ?? [];

                    if (empty($primary_columns)) {
                        throw new Exception('This table does not have a primary key, so records cannot be edited safely.');
                    }

                    $sets = [];
                    $params = [];

                    foreach ($columns as $column) {
                        if (in_array($column['Field'], $primary_columns, true)) {
                            continue;
                        }

                        if (!array_key_exists($column['Field'], $values)) {
                            continue;
                        }

                        $param = ':set_' . $column['Field'];
                        $sets[] = db_quote_identifier($column['Field']) . ' = ' . $param;
                        $params[$param] = db_normalize_value($values[$column['Field']], $column);
                    }

                    $where = [];
                    foreach ($primary_columns as $pk_column) {
                        if (!array_key_exists($pk_column, $pk_values)) {
                            throw new Exception('Missing primary key value.');
                        }

                        $param = ':pk_' . $pk_column;
                        $where[] = db_quote_identifier($pk_column) . ' = ' . $param;
                        $params[$param] = $pk_values[$pk_column];
                    }

                    if (empty($sets)) {
                        throw new Exception('No writable columns were submitted.');
                    }

                    $sql = "UPDATE " . db_quote_identifier($selected_table) . " SET " . implode(', ', $sets) . " WHERE " . implode(' AND ', $where) . " LIMIT 1";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $success_message = 'Record updated successfully.';
                    $mode = 'view';
                } elseif ($post_action === 'delete') {
                    $pk_values = $_POST['pk'] ?? [];

                    if (empty($primary_columns)) {
                        throw new Exception('This table does not have a primary key, so records cannot be deleted safely.');
                    }

                    $where = [];
                    $params = [];

                    foreach ($primary_columns as $pk_column) {
                        if (!array_key_exists($pk_column, $pk_values)) {
                            throw new Exception('Missing primary key value.');
                        }

                        $param = ':pk_' . $pk_column;
                        $where[] = db_quote_identifier($pk_column) . ' = ' . $param;
                        $params[$param] = $pk_values[$pk_column];
                    }

                    $sql = "DELETE FROM " . db_quote_identifier($selected_table) . " WHERE " . implode(' AND ', $where) . " LIMIT 1";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $success_message = 'Record deleted successfully.';
                    $mode = 'view';
                }
            } catch (Exception $e) {
                error_log('Database Management POST Error: ' . $e->getMessage());
                $errors[] = $e instanceof PDOException ? 'Database operation failed.' : $e->getMessage();
            }
        }
    }
}

if ($mode === 'edit' && !$is_view && !empty($primary_columns) && !empty($_GET['pk'])) {
    try {
        $pk_values = is_array($_GET['pk']) ? $_GET['pk'] : [];
        $where = [];
        $params = [];

        foreach ($primary_columns as $pk_column) {
            if (!array_key_exists($pk_column, $pk_values)) {
                throw new Exception('Missing primary key value.');
            }

            $param = ':pk_' . $pk_column;
            $where[] = db_quote_identifier($pk_column) . ' = ' . $param;
            $params[$param] = $pk_values[$pk_column];
        }

        $sql = "SELECT * FROM " . db_quote_identifier($selected_table) . " WHERE " . implode(' AND ', $where) . " LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row_for_edit = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row_for_edit) {
            $errors[] = 'Record not found.';
            $mode = 'view';
        }
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
        $mode = 'view';
    }
}

if ($selected_table !== '') {
    try {
        $where_sql = '';
        $params = [];

        if ($search !== '' && !empty($columns)) {
            $search_parts = [];
            foreach ($columns as $index => $column) {
                $param = ':search_' . $index;
                $search_parts[] = "CAST(" . db_quote_identifier($column['Field']) . " AS CHAR) LIKE " . $param;
                $params[$param] = '%' . $search . '%';
            }
            $where_sql = ' WHERE ' . implode(' OR ', $search_parts);
        }

        $count_sql = "SELECT COUNT(*) FROM " . db_quote_identifier($selected_table) . $where_sql;
        $stmt = $pdo->prepare($count_sql);
        $stmt->execute($params);
        $total_records = (int)$stmt->fetchColumn();

        $offset = ($page - 1) * $per_page;
        $sql = "SELECT * FROM " . db_quote_identifier($selected_table) . $where_sql . " LIMIT " . (int)$per_page . " OFFSET " . (int)$offset;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Database Management Records Error: ' . $e->getMessage());
        $errors[] = 'Unable to load table records.';
    }
}

$page_title = 'Database Management';
include '../includes/header.php';
?>

<div class="container db-management">
    <div class="db-heading">
        <div>
            <h1>Database Management</h1>
            <p>Inspect real backend tables and views. Use business admin pages for normal day-to-day management.</p>
        </div>
        <?php if ($selected_info && !$is_view): ?>
            <a href="<?= e(db_table_url($selected_table, ['mode' => 'add'])) ?>" class="btn btn-primary">Add Record</a>
        <?php endif; ?>
    </div>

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

    <div class="db-layout">
        <aside class="db-sidebar">
            <h2>Tables & Views</h2>
            <?php foreach ($tables as $table_name => $table_info): ?>
                <a href="<?= e(db_table_url($table_name)) ?>" class="db-table-link <?= $selected_table === $table_name ? 'is-active' : '' ?>">
                    <span>
                        <?= e($table_name) ?>
                        <small><?= e($table_info['type']) ?></small>
                    </span>
                    <strong><?= e($table_counts[$table_name] ?? 0) ?></strong>
                </a>
            <?php endforeach; ?>
        </aside>

        <section class="db-content">
            <?php if ($selected_table === ''): ?>
                <p>No database tables found.</p>
            <?php else: ?>
                <div class="db-table-header">
                    <div>
                        <h2><?= e($selected_table) ?></h2>
                        <p>
                            <?= e($selected_info['type']) ?> /
                            <?= e($total_records) ?> matching record<?= $total_records === 1 ? '' : 's' ?>
                            <?php if ($is_view): ?>
                                <span class="db-readonly-badge">Read-only view</span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <form method="GET" action="database.php" class="db-search-form">
                        <input type="hidden" name="table" value="<?= e($selected_table) ?>">
                        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search this table">
                        <button type="submit" class="btn">Search</button>
                        <?php if ($search !== ''): ?>
                            <a href="<?= e(db_table_url($selected_table)) ?>" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if ($mode === 'add' && !$is_view): ?>
                    <div class="db-form-card">
                        <h3>Add Record</h3>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="db_action" value="add">
                            <input type="hidden" name="table" value="<?= e($selected_table) ?>">

                            <div class="db-generated-form">
                                <?php foreach ($columns as $column): ?>
                                    <?php if (stripos($column['Extra'], 'auto_increment') !== false) continue; ?>
                                    <?php db_render_field($column, '', false, true); ?>
                                <?php endforeach; ?>
                            </div>

                            <div class="db-form-actions">
                                <button type="submit" class="btn btn-success">Save Record</button>
                                <a href="<?= e(db_table_url($selected_table)) ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                <?php elseif ($mode === 'edit' && !$is_view && $row_for_edit): ?>
                    <div class="db-form-card">
                        <h3>Edit Record</h3>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="db_action" value="edit">
                            <input type="hidden" name="table" value="<?= e($selected_table) ?>">

                            <?php foreach ($primary_columns as $pk_column): ?>
                                <input type="hidden" name="pk[<?= e($pk_column) ?>]" value="<?= e($row_for_edit[$pk_column] ?? '') ?>">
                            <?php endforeach; ?>

                            <div class="db-generated-form">
                                <?php foreach ($columns as $column): ?>
                                    <?php db_render_field($column, $row_for_edit[$column['Field']] ?? '', in_array($column['Field'], $primary_columns, true), true); ?>
                                <?php endforeach; ?>
                            </div>

                            <div class="db-form-actions">
                                <button type="submit" class="btn btn-success">Update Record</button>
                                <a href="<?= e(db_table_url($selected_table)) ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="db-column-strip">
                    <?php foreach ($columns as $column): ?>
                        <span><?= e($column['Field']) ?><small><?= e($column['Type']) ?></small></span>
                    <?php endforeach; ?>
                </div>

                <div class="db-records-title">
                    <strong>Records</strong>
                    <span><?= e(count($rows)) ?> shown on this page</span>
                </div>

                <div class="db-records-wrap">
                    <table class="admin-table db-records-table">
                        <tr>
                            <?php if (!$is_view && !empty($primary_columns)): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                            <?php foreach ($columns as $column): ?>
                                <th><?= e($column['Field']) ?></th>
                            <?php endforeach; ?>
                        </tr>

                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="<?= e(count($columns) + (!$is_view && !empty($primary_columns) ? 1 : 0)) ?>">No records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $row): ?>
                                <?php
                                    $pk_values = [];
                                    foreach ($primary_columns as $pk_column) {
                                        $pk_values[$pk_column] = $row[$pk_column] ?? '';
                                    }
                                ?>
                                <tr>
                                    <?php if (!$is_view && !empty($primary_columns)): ?>
                                        <td class="db-actions-cell">
                                            <div class="db-action-group">
                                                <a href="<?= e(db_table_url($selected_table, ['mode' => 'edit', 'pk' => $pk_values, 'search' => $search, 'page' => $page])) ?>" class="btn btn-primary">Edit</a>
                                                <button type="button" class="btn btn-danger" data-db-delete data-table="<?= e($selected_table) ?>" data-pk="<?= e(json_encode($pk_values)) ?>">
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    <?php endif; ?>

                                    <?php foreach ($columns as $column): ?>
                                        <?php $cell = $row[$column['Field']] ?? null; ?>
                                        <td>
                                            <?php if ($cell === null): ?>
                                                <span class="db-null">NULL</span>
                                            <?php else: ?>
                                                <?= nl2br(e($cell)) ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </table>
                </div>

                <?php $total_pages = max(1, (int)ceil($total_records / $per_page)); ?>
                <?php if ($total_pages > 1): ?>
                    <div class="db-pagination">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="<?= e(db_table_url($selected_table, ['search' => $search, 'page' => $i])) ?>" class="<?= $i === $page ? 'is-current' : '' ?>">
                                <?= e($i) ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<div class="db-delete-modal" id="db-delete-modal" aria-hidden="true">
    <div class="db-delete-panel" role="dialog" aria-modal="true" aria-labelledby="db-delete-title">
        <h2 id="db-delete-title">Delete Record?</h2>
        <p>This deletes the selected row from the database table. Foreign key rules may prevent deletion.</p>

        <form method="POST" id="db-delete-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="db_action" value="delete">
            <input type="hidden" name="table" id="db-delete-table" value="">
            <div id="db-delete-pk-inputs"></div>

            <div class="db-delete-actions">
                <button type="submit" class="btn btn-danger">Delete</button>
                <button type="button" class="btn btn-secondary" data-db-delete-close>Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
    .db-management {
        max-width: 1400px;
    }

    .db-heading {
        align-items: center;
        display: flex;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .db-heading h1 {
        margin-bottom: 6px;
    }

    .db-heading p,
    .db-table-header p {
        color: #666;
        margin: 0;
    }

    .db-layout {
        display: grid;
        gap: 24px;
        grid-template-columns: 280px minmax(0, 1fr);
    }

    .db-sidebar {
        border: 1px solid #111;
        padding: 16px;
    }

    .db-sidebar h2 {
        font-size: 18px;
        margin: 0 0 12px;
    }

    .db-table-link {
        align-items: center;
        border: 1px solid #ddd;
        color: #111;
        display: flex;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
        padding: 10px;
        text-decoration: none;
    }

    .db-table-link.is-active,
    .db-table-link:hover {
        border-color: #b51515;
    }

    .db-table-link small {
        color: #777;
        display: block;
        font-size: 11px;
        margin-top: 2px;
    }

    .db-content {
        min-width: 0;
    }

    .db-table-header {
        align-items: end;
        border-bottom: 1px solid #ddd;
        display: flex;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 18px;
        padding-bottom: 16px;
    }

    .db-table-header h2 {
        margin: 0 0 6px;
    }

    .db-search-form {
        align-items: center;
        display: flex;
        gap: 8px;
    }

    .db-search-form input {
        min-height: 42px;
        min-width: 240px;
        padding: 8px 10px;
    }

    .db-readonly-badge {
        border: 1px solid #6c757d;
        color: #6c757d;
        display: inline-block;
        font-size: 12px;
        margin-left: 8px;
        padding: 2px 6px;
    }

    .db-column-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 14px;
    }

    .db-column-strip span {
        border: 1px solid #ddd;
        font-size: 12px;
        padding: 5px 7px;
    }

    .db-column-strip small {
        color: #777;
        display: block;
        font-size: 10px;
    }

    .db-records-wrap {
        border: 1px solid #ddd;
        overflow-x: auto;
    }

    .db-records-title {
        align-items: center;
        background: #f7f7f7;
        border: 1px solid #ddd;
        border-bottom: 0;
        display: flex;
        justify-content: space-between;
        padding: 10px 12px;
    }

    .db-records-title span {
        color: #666;
        font-size: 13px;
    }

    .db-records-table {
        border: 0;
        margin: 0;
        min-width: 900px;
    }

    .db-records-table th {
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .db-records-table th:first-child,
    .db-records-table td:first-child {
        background: #fff;
        left: 0;
        position: sticky;
        z-index: 3;
    }

    .db-records-table th:first-child {
        background: #b51515;
        z-index: 4;
    }

    .db-records-table td {
        max-width: 360px;
        overflow-wrap: anywhere;
        padding: 10px 12px;
        vertical-align: top;
        white-space: normal;
    }

    .db-records-table tr:nth-child(even) td {
        background: #fafafa;
    }

    .db-records-table tr:nth-child(even) td:first-child {
        background: #fafafa;
    }

    .db-actions-cell {
        min-width: 150px;
        white-space: nowrap;
    }

    .db-action-group {
        align-items: center;
        display: flex;
        gap: 6px;
        white-space: nowrap;
    }

    .db-actions-cell .btn {
        align-items: center;
        display: inline-flex;
        font-size: 12px;
        justify-content: center;
        line-height: 1;
        margin: 0 !important;
        min-height: 34px;
        min-width: 64px;
        padding: 0 10px;
        width: auto;
    }

    .db-actions-cell .btn + .btn {
        margin-left: 0 !important;
    }

    .db-records-table td:not(.db-actions-cell) {
        font-family: Consolas, Monaco, monospace;
        font-size: 13px;
        line-height: 1.45;
    }

    .db-null {
        color: #999;
        font-style: italic;
    }

    .db-form-card {
        border: 1px solid #111;
        margin-bottom: 20px;
        padding: 18px;
    }

    .db-form-card h3 {
        margin-top: 0;
    }

    .db-generated-form {
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    }

    .db-form-field label {
        display: block;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .db-form-field small {
        color: #777;
        display: block;
        font-size: 11px;
        font-weight: 400;
    }

    .db-form-field input,
    .db-form-field select,
    .db-form-field textarea {
        border: 1px solid #ddd;
        box-sizing: border-box;
        padding: 9px 10px;
        width: 100%;
    }

    .db-form-actions {
        display: flex;
        gap: 10px;
        margin-top: 18px;
    }

    .db-pagination {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 18px;
    }

    .db-pagination a {
        border: 1px solid #ddd;
        color: #111;
        padding: 6px 10px;
        text-decoration: none;
    }

    .db-pagination a.is-current {
        border-color: #b51515;
        color: #b51515;
        font-weight: 700;
    }

    .db-delete-modal {
        align-items: center;
        background: rgba(0, 0, 0, 0.55);
        display: none;
        inset: 0;
        justify-content: center;
        padding: 20px;
        position: fixed;
        z-index: 10000;
    }

    .db-delete-modal.is-open {
        display: flex;
    }

    .db-delete-panel {
        background: #fff;
        border: 1px solid #111;
        max-width: 430px;
        padding: 24px;
        width: 100%;
    }

    .db-delete-panel h2 {
        margin-top: 0;
    }

    .db-delete-panel p {
        color: #555;
        line-height: 1.5;
    }

    .db-delete-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }

    @media (max-width: 900px) {
        .db-layout,
        .db-table-header {
            display: block;
        }

        .db-sidebar {
            margin-bottom: 20px;
        }

        .db-search-form {
            align-items: stretch;
            flex-direction: column;
            margin-top: 14px;
        }

        .db-search-form input {
            min-width: 0;
            width: 100%;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('db-delete-modal');
    const tableInput = document.getElementById('db-delete-table');
    const pkContainer = document.getElementById('db-delete-pk-inputs');

    function closeDeleteModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        tableInput.value = '';
        pkContainer.innerHTML = '';
    }

    document.addEventListener('click', function (event) {
        const deleteButton = event.target.closest('[data-db-delete]');

        if (deleteButton) {
            const pkValues = JSON.parse(deleteButton.dataset.pk || '{}');
            tableInput.value = deleteButton.dataset.table || '';
            pkContainer.innerHTML = '';

            Object.keys(pkValues).forEach(function (key) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'pk[' + key + ']';
                input.value = pkValues[key];
                pkContainer.appendChild(input);
            });

            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
        }

        if (event.target.closest('[data-db-delete-close]') || event.target === modal) {
            closeDeleteModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeDeleteModal();
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
