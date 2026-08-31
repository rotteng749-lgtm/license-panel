<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Dashboard';
require_once 'includes/auth.php';
require_once 'includes/header.php';

$db = db();

/* ── Stats ── */
$total_users = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$total_licenses = (int) $db->query('SELECT COUNT(*) FROM licenses')->fetchColumn();
$active_licenses = (int) $db->query('SELECT COUNT(*) FROM licenses WHERE is_active=1 AND is_banned=0')->fetchColumn();
$banned_licenses = (int) $db->query('SELECT COUNT(*) FROM licenses WHERE is_banned=1')->fetchColumn();
$expired_licenses = (int) $db->query('SELECT COUNT(*) FROM licenses WHERE expires_at IS NOT NULL AND expires_at < NOW()')->fetchColumn();
$total_devices = (int) $db->query('SELECT COUNT(*) FROM devices')->fetchColumn();
$total_endpoints = (int) $db->query('SELECT COUNT(*) FROM endpoints')->fetchColumn();
$total_hits = (int) $db->query('SELECT COALESCE(SUM(hit_count),0) FROM endpoints')->fetchColumn();
$total_games = (int) $db->query('SELECT COUNT(*) FROM game_presets')->fetchColumn();

/* Recent logs */
$recent_logs = $db->query('SELECT l.*, u.username FROM activity_logs l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 10')->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card accent">
        <div class="stat-icon">🔑</div>
        <div class="stat-value"><?php echo $active_licenses; ?></div>
        <div class="stat-label">Active Licenses</div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon">🌐</div>
        <div class="stat-value"><?php echo number_format($total_hits); ?></div>
        <div class="stat-label">Total API Hits</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📱</div>
        <div class="stat-value"><?php echo $total_devices; ?></div>
        <div class="stat-label">Bound Devices</div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon">🎮</div>
        <div class="stat-value"><?php echo $total_games; ?></div>
        <div class="stat-label">Game Presets</div>
    </div>
</div>

<div class="quick-actions">
    <a href="licenses.php?action=generate" class="quick-action">🔑 Generate License</a>
    <a href="endpoints.php?action=add" class="quick-action">🌐 Add Endpoint</a>
    <a href="games.php" class="quick-action">🎮 Manage Games</a>
    <a href="logs.php" class="quick-action">📋 View Logs</a>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📊 Overview</h3>
        </div>
        <table>
            <tr><td class="text-muted">Total Users</td><td class="text-right text-mono"><?php echo $total_users; ?></td></tr>
            <tr><td class="text-muted">Total Licenses</td><td class="text-right text-mono"><?php echo $total_licenses; ?></td></tr>
            <tr><td class="text-muted">Active</td><td class="text-right text-mono text-accent"><?php echo $active_licenses; ?></td></tr>
            <tr><td class="text-muted">Banned</td><td class="text-right text-mono text-danger"><?php echo $banned_licenses; ?></td></tr>
            <tr><td class="text-muted">Expired</td><td class="text-right text-mono text-warning"><?php echo $expired_licenses; ?></td></tr>
            <tr><td class="text-muted">Endpoints</td><td class="text-right text-mono"><?php echo $total_endpoints; ?></td></tr>
            <tr><td class="text-muted">PHP Version</td><td class="text-right text-mono"><?php echo phpversion(); ?></td></tr>
            <tr><td class="text-muted">MySQL</td><td class="text-right text-mono"><?php echo $db->query('SELECT VERSION()')->fetchColumn(); ?></td></tr>
        </table>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📋 Recent Activity</h3>
            <a href="logs.php" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <?php if (empty($recent_logs)): ?>
            <p class="text-muted">No activity yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_logs as $log): ?>
                        <tr>
                            <td><span class="badge badge-info"><?php echo htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="truncate" title="<?php echo htmlspecialchars($log['target'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($log['target'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-muted text-mono" style="font-size:11px;"><?php echo date('M d H:i', strtotime($log['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
