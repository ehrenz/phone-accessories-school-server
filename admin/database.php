<?php
require_once 'admin_auth.php';

$errors = [];
$tables = [];
$table_counts = [];
$columns = [];
$rows = [];
$total_records = 0;
$per_page = 50;

$selected_table = isset($_GET['table']) && is_string($_GET['table'])
    ? $_GET['table']
    : '';
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$search = mb_substr($search, 0, 255);
$page = isset($_GET['page']) && is_scalar($_GET['page'])
    ? max(1, (int)$_GET['page'])
    : 1;

function db_quote_identifier($identifier)
{
    return '`' . str_replace('`', '``', $identifier) . '`';
}

function db_table_url($table, $params = [])
{
    return 'database.php?' . http_build_query(array_merge(['table' => $table], $params));
}

function db_render_value($value)
{
    if ($value === null) {
        return '<span class="db-null">NULL</span>';
    }

    $text = (string)$value;

    if (!mb_check_encoding($text, 'UTF-8')) {
        return e('[binary data: ' . strlen($text) . ' bytes]');
    }

    return nl2br(e($text));
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    $errors[] = 'This database viewer is read-only. Use the appropriate management page to make changes.';
}

try {
    $stmt = $pdo->query('SHOW FULL TABLES');

    foreach ($stmt->fetchAll(PDO::FETCH_NUM) as $row) {
        $tables[$row[0]] = [
            'name' => $row[0],
            'type' => strtoupper($row[1])
        ];
    }

    foreach ($tables as $table_name => $table_info) {
        try {
            $count_stmt = $pdo->query('SELECT COUNT(*) FROM ' . db_quote_identifier($table_name));
            $table_counts[$table_name] = (int)$count_stmt->fetchColumn();
        } catch (PDOException $e) {
            $table_counts[$table_name] = null;
        }
    }
} catch (PDOException $e) {
    error_log('Database Viewer Table List Error: ' . $e->getMessage());
    $errors[] = 'Unable to load database tables.';
}

if ($selected_table === '' || !isset($tables[$selected_table])) {
    $selected_table = array_key_first($tables) ?: '';
}

$selected_info = $selected_table !== '' ? $tables[$selected_table] : null;

if ($selected_table !== '') {
    try {
        $stmt = $pdo->query('DESCRIBE ' . db_quote_identifier($selected_table));
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $where_sql = '';
        $params = [];

        if ($search !== '' && !empty($columns)) {
            $search_parts = [];

            foreach ($columns as $index => $column) {
                $param = ':search_' . $index;
                $search_parts[] = 'CAST(' . db_quote_identifier($column['Field']) . ' AS CHAR) LIKE ' . $param;
                $params[$param] = '%' . $search . '%';
            }

            $where_sql = ' WHERE ' . implode(' OR ', $search_parts);
        }

        $count_sql = 'SELECT COUNT(*) FROM ' . db_quote_identifier($selected_table) . $where_sql;
        $stmt = $pdo->prepare($count_sql);
        $stmt->execute($params);
        $total_records = (int)$stmt->fetchColumn();

        $total_pages = max(1, (int)ceil($total_records / $per_page));
        $page = min($page, $total_pages);
        $offset = ($page - 1) * $per_page;

        $primary_columns = [];
        foreach ($columns as $column) {
            if ($column['Key'] === 'PRI') {
                $primary_columns[] = db_quote_identifier($column['Field']);
            }
        }

        $order_sql = !empty($primary_columns)
            ? ' ORDER BY ' . implode(', ', $primary_columns)
            : '';

        $sql = 'SELECT * FROM ' . db_quote_identifier($selected_table)
            . $where_sql
            . $order_sql
            . ' LIMIT ' . (int)$per_page
            . ' OFFSET ' . (int)$offset;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Database Viewer Records Error: ' . $e->getMessage());
        $errors[] = 'Unable to load the selected table.';
    }
}

$total_pages = max(1, (int)ceil($total_records / $per_page));
$page_title = 'Database Viewer';
include '../includes/header.php';
?>

<div class="container db-viewer">
    <div class="db-heading">
        <div>
            <h1>Database Viewer</h1>
            <p>Read-only access to every table and view. Use the dedicated admin pages to change business data.</p>
        </div>
        <span class="db-readonly-badge">Read only</span>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="db-layout">
        <aside class="db-sidebar">
            <h2>All Tables &amp; Views</h2>

            <?php if (empty($tables)): ?>
                <p>No database tables found.</p>
            <?php else: ?>
                <?php foreach ($tables as $table_name => $table_info): ?>
                    <a href="<?= e(db_table_url($table_name)) ?>"
                       class="db-table-link <?= $selected_table === $table_name ? 'is-active' : '' ?>">
                        <span>
                            <?= e($table_name) ?>
                            <small><?= e($table_info['type']) ?></small>
                        </span>
                        <strong><?= $table_counts[$table_name] === null ? '?' : e($table_counts[$table_name]) ?></strong>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>

        <section class="db-content">
            <?php if ($selected_table === ''): ?>
                <div class="card">No database table is available to display.</div>
            <?php else: ?>
                <div class="db-table-header">
                    <div>
                        <h2><?= e($selected_table) ?></h2>
                        <p>
                            <?= e($selected_info['type']) ?> ·
                            <?= e($total_records) ?> matching record<?= $total_records === 1 ? '' : 's' ?>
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

                <details class="db-schema-card">
                    <summary>Table structure (<?= e(count($columns)) ?> columns)</summary>
                    <div class="db-schema-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Column</th>
                                    <th>Type</th>
                                    <th>Null</th>
                                    <th>Key</th>
                                    <th>Default</th>
                                    <th>Extra</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($columns as $column): ?>
                                    <tr>
                                        <td><?= e($column['Field']) ?></td>
                                        <td><?= e($column['Type']) ?></td>
                                        <td><?= e($column['Null']) ?></td>
                                        <td><?= e($column['Key']) ?></td>
                                        <td><?= db_render_value($column['Default']) ?></td>
                                        <td><?= e($column['Extra']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>

                <div class="db-records-title">
                    <strong>Records</strong>
                    <span><?= e(count($rows)) ?> shown on page <?= e($page) ?> of <?= e($total_pages) ?></span>
                </div>

                <div class="db-records-wrap">
                    <table class="admin-table db-records-table">
                        <thead>
                            <tr>
                                <?php foreach ($columns as $column): ?>
                                    <th><?= e($column['Field']) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr>
                                    <td colspan="<?= max(1, count($columns)) ?>">No records found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <?php foreach ($columns as $column): ?>
                                            <td><?= db_render_value($row[$column['Field']] ?? null) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                    <nav class="db-pagination" aria-label="Database records pages">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="<?= e(db_table_url($selected_table, ['search' => $search, 'page' => $i])) ?>"
                               class="<?= $i === $page ? 'is-current' : '' ?>">
                                <?= e($i) ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<style>
    .db-viewer { max-width: 1500px; }
    .db-heading,
    .db-table-header,
    .db-records-title {
        align-items: center;
        display: flex;
        justify-content: space-between;
        gap: 20px;
    }
    .db-heading { margin-bottom: 24px; }
    .db-heading h1,
    .db-table-header h2 { margin: 0 0 6px; }
    .db-heading p,
    .db-table-header p { color: #666; margin: 0; }
    .db-readonly-badge {
        border: 1px solid #198754;
        color: #146c43;
        font-weight: 700;
        padding: 7px 12px;
        white-space: nowrap;
    }
    .db-layout {
        display: grid;
        gap: 24px;
        grid-template-columns: 280px minmax(0, 1fr);
    }
    .db-sidebar {
        border: 1px solid #ddd;
        max-height: calc(100vh - 160px);
        overflow-y: auto;
        padding: 14px;
    }
    .db-sidebar h2 { font-size: 18px; margin: 0 0 12px; }
    .db-table-link {
        align-items: center;
        border: 1px solid #ddd;
        color: #111;
        display: flex;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 7px;
        padding: 9px 10px;
        text-decoration: none;
    }
    .db-table-link:hover,
    .db-table-link.is-active { border-color: #007bff; background: #f4f8ff; }
    .db-table-link small { color: #777; display: block; font-size: 10px; margin-top: 2px; }
    .db-content { min-width: 0; }
    .db-table-header { border-bottom: 1px solid #ddd; margin-bottom: 16px; padding-bottom: 16px; }
    .db-search-form { align-items: center; display: flex; gap: 8px; }
    .db-search-form input { min-width: 240px; }
    .db-schema-card { border: 1px solid #ddd; margin-bottom: 18px; }
    .db-schema-card summary { cursor: pointer; font-weight: 700; padding: 12px; }
    .db-schema-wrap,
    .db-records-wrap { overflow-x: auto; }
    .db-schema-wrap { border-top: 1px solid #ddd; }
    .db-records-title { background: #f7f7f7; border: 1px solid #ddd; padding: 10px 12px; }
    .db-records-title span { color: #666; font-size: 13px; }
    .db-records-wrap { border: 1px solid #ddd; border-top: 0; }
    .db-records-table { margin: 0; min-width: 900px; }
    .db-records-table th { position: sticky; top: 0; z-index: 2; }
    .db-records-table td {
        font-family: Consolas, Monaco, monospace;
        font-size: 13px;
        line-height: 1.4;
        max-width: 420px;
        overflow-wrap: anywhere;
        vertical-align: top;
    }
    .db-null { color: #999; font-style: italic; }
    .db-pagination { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 18px; }
    .db-pagination a { border: 1px solid #ddd; color: #111; padding: 6px 10px; text-decoration: none; }
    .db-pagination a.is-current { border-color: #007bff; color: #007bff; font-weight: 700; }
    @media (max-width: 900px) {
        .db-layout { display: block; }
        .db-sidebar { margin-bottom: 20px; max-height: 360px; }
        .db-heading,
        .db-table-header { align-items: stretch; flex-direction: column; }
        .db-search-form { align-items: stretch; flex-direction: column; }
        .db-search-form input { min-width: 0; width: 100%; }
    }
</style>

<?php include '../includes/footer.php'; ?>
