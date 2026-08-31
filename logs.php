<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Activity Logs';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$db = db();

/* ── Clear logs ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear') {
    if (!is_admin()) {
        $_SESSION['flash'] = '❌ Admin only';
        $_SESSION['flash_type'] = 'error';
    } else {
        $db->exec('TRUNCATE TABLE activity_logs');
        $_SESSION['flash'] = '✅ Logs cleared';
        $_SESSION['flash_type'] = 'success';
    }
    header('Location: logs.php');
    exit;
}

/* ── Export CSV ── */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $all = $db->query('SELECT al.*, u.username FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 5000')->fetchAll();
    export_csv('activity_logs_' . date('Ymd') . '.csv', $all);
}

/* ── Filters ── */
$filter_action = $_GET['action_filter'] ?? '';
$filter_search = $_GET['search'] ?? '';

$where = '1=1';
$params = array();

if ($filter_action) {
    $where .= ' AND al.action = ?';
    $params[] = $filter_action;
}
if ($filter_search) {
    $where .= ' AND (al.target LIKE ? OR al.details LIKE ?)';
    $params[] = '%' . $filter_search . '%';
    $params[] = '%' . $filter_search . '%';
}

$page = max((int) ($_GET['page'] ?? 1), 1);
$per_page = 50;
$offset = ($page - 1) * $per_page;

$stmt = $db->prepare('SELECT COUNT(*) FROM activity_logs al WHERE ' . $where);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$total_pages = max(ceil($total / $per_page), 1);

$stmt = $db->prepare('SELECT al.*, u.username FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id WHERE ' . $where . ' ORDER BY al.created_at DESC LIMIT ' . $per_page . ' OFFSET ' . $offset);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actions = $db->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

require_once 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">📋 Activity Logs (<?php echo $total; ?>)</h3>
        <div class="flex gap-8">
            <a href="logs.php?export=csv" class="btn btn-sm btn-ghost">📥 Export CSV</a>
            <?php if (is_admin()): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="Clear ALL activity logs? This cannot be undone.">🗑 Clear All</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <form method="GET" class="flex gap-8 mb-16">
        <div class="search-box">
            <input type="text" name="search" placeholder="Search target/details..." value="<?php echo htmlspecialchars($filter_search, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <select name="action_filter" class="btn btn-ghost btn-sm">
            <option value="">All Actions</option>
            <?php foreach ($actions as $a): ?>
                <option value="<?php echo htmlspecialchars($a, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filter_action === $a ? 'selected' : ''; ?>><?php echo htmlspecialchars($a, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">🔍 Filter</button>
        <a href="logs.php" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>Details</th>
                    <th>IP</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="7" class="text-center text-muted">No logs found</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-mono text-muted" style="font-size:11px;"><?php echo $log['id']; ?></td>
                            <td><?php echo htmlspecialchars($log['username'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="badge badge-info"><?php echo htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="truncate" title="<?php echo htmlspecialchars($log['target'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($log['target'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="truncate text-muted" title="<?php echo htmlspecialchars($log['details'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($log['details'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-mono" style="font-size:11px;"><?php echo htmlspecialchars($log['ip_address'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-muted text-mono" style="font-size:11px;"><?php echo date('M d H:i:s', strtotime($log['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, array('page' => $page - 1))); ?>">← Prev</a>
            <?php endif; ?>
            <span class="current">Page <?php echo $page; ?> / <?php echo $total_pages; ?></span>
            <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, array('page' => $page + 1))); ?>">Next →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
