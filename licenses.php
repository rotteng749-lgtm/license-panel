<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Licenses';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$db = db();

/* ── Handle POST actions ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = '❌ Invalid CSRF token';
        $_SESSION['flash_type'] = 'error';
        header('Location: licenses.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'generate') {
        $count = min(max((int) ($_POST['count'] ?? 1), 1), 100);
        $tier = in_array($_POST['tier'] ?? '', array('trial', 'standard', 'vip', 'unlimited')) ? $_POST['tier'] : 'trial';
        $days = max((int) ($_POST['days'] ?? 7), 0);
        $max_devices = max((int) ($_POST['max_devices'] ?? 1), 1);
        $label = sanitize_string($_POST['label'] ?? '', 100);
        $game_package = sanitize_string($_POST['game_package'] ?? '', 100);
        $game_name = sanitize_string($_POST['game_name'] ?? '', 50);
        $tool_name = sanitize_string($_POST['tool_name'] ?? '', 50);
        $custom_features = $_POST['custom_features'] ?? null;
        $key_prefix = sanitize_string($_POST['key_prefix'] ?? '', 20);

        /* Auto-detect prefix from game if not provided */
        if (empty($key_prefix) && !empty($game_name)) {
            $key_prefix = get_game_prefix($game_name);
        }

        $generated = array();
        for ($i = 0; $i < $count; $i++) {
            $key = generate_license_key($key_prefix);
            $expires = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null;
            $features = $custom_features ? json_encode(explode(',', $custom_features)) : null;

            $stmt = $db->prepare('INSERT INTO licenses (license_key, label, game_package, game_name, tool_name, tier, max_devices, expires_at, custom_features) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute(array($key, $label ?: null, $game_package ?: null, $game_name ?: null, $tool_name ?: null, $tier, $max_devices, $expires, $features));
            $generated[] = $key;
        }
        log_activity($_SESSION['user_id'], 'license_generate', $count . ' keys', 'Tier: ' . $tier . ' Prefix: ' . $key_prefix);
        $_SESSION['flash'] = '✅ Generated ' . $count . ' license key(s): ' . implode(', ', array_slice($generated, 0, 5)) . (count($generated) > 5 ? '...' : '');
        $_SESSION['flash_type'] = 'success';
        header('Location: licenses.php');
        exit;

    } elseif ($action === 'ban') {
        $id = (int) ($_POST['id'] ?? 0);
        $reason = sanitize_string($_POST['ban_reason'] ?? '', 255);
        $stmt = $db->prepare('UPDATE licenses SET is_banned = 1, ban_reason = ? WHERE id = ?');
        $stmt->execute(array($reason, $id));
        log_activity($_SESSION['user_id'], 'license_ban', 'ID:' . $id, $reason);
        $_SESSION['flash'] = '✅ License banned';
        $_SESSION['flash_type'] = 'success';

    } elseif ($action === 'unban') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('UPDATE licenses SET is_banned = 0, ban_reason = NULL WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'license_unban', 'ID:' . $id);
        $_SESSION['flash'] = '✅ License unbanned';
        $_SESSION['flash_type'] = 'success';

    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('UPDATE licenses SET is_active = NOT is_active WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'license_toggle', 'ID:' . $id);
        $_SESSION['flash'] = '✅ License toggled';
        $_SESSION['flash_type'] = 'success';

    } elseif ($action === 'reset_devices') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('DELETE FROM devices WHERE license_id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'license_reset_devices', 'ID:' . $id);
        $_SESSION['flash'] = '✅ Devices reset';
        $_SESSION['flash_type'] = 'success';

    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('DELETE FROM licenses WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'license_delete', 'ID:' . $id);
        $_SESSION['flash'] = '✅ License deleted';
        $_SESSION['flash_type'] = 'success';
    }

    header('Location: licenses.php');
    exit;
}

/* ── Filters ── */
$filter_tier = $_GET['tier'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_game = $_GET['game'] ?? '';
$filter_search = $_GET['search'] ?? '';

$where = '1=1';
$params = array();

if ($filter_tier) {
    $where .= ' AND l.tier = ?';
    $params[] = $filter_tier;
}
if ($filter_status === 'active') {
    $where .= ' AND l.is_active = 1 AND l.is_banned = 0 AND (l.expires_at IS NULL OR l.expires_at > NOW())';
} elseif ($filter_status === 'banned') {
    $where .= ' AND l.is_banned = 1';
} elseif ($filter_status === 'expired') {
    $where .= ' AND l.expires_at IS NOT NULL AND l.expires_at < NOW()';
} elseif ($filter_status === 'inactive') {
    $where .= ' AND l.is_active = 0';
}
if ($filter_game) {
    $where .= ' AND l.game_name = ?';
    $params[] = $filter_game;
}
if ($filter_search) {
    $where .= ' AND (l.license_key LIKE ? OR l.label LIKE ?)';
    $params[] = '%' . $filter_search . '%';
    $params[] = '%' . $filter_search . '%';
}

$page = max((int) ($_GET['page'] ?? 1), 1);
$per_page = 20;
$offset = ($page - 1) * $per_page;

$stmt = $db->prepare('SELECT COUNT(*) FROM licenses l WHERE ' . $where);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$total_pages = max(ceil($total / $per_page), 1);

$stmt = $db->prepare('SELECT l.*, (SELECT COUNT(*) FROM devices d WHERE d.license_id = l.id AND d.is_active = 1) AS devices_used FROM licenses l WHERE ' . $where . ' ORDER BY l.created_at DESC LIMIT ' . $per_page . ' OFFSET ' . $offset);
$stmt->execute($params);
$licenses = $stmt->fetchAll();

/* Game list for filter */
$games = $db->query('SELECT DISTINCT game_name FROM licenses WHERE game_name IS NOT NULL ORDER BY game_name')->fetchAll(PDO::FETCH_COLUMN);

/* ── Export CSV ── */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $all_stmt = $db->prepare('SELECT l.license_key, l.label, l.game_name, l.tool_name, l.tier, l.max_devices, l.is_active, l.is_banned, l.expires_at, l.last_used, l.created_at FROM licenses l WHERE ' . $where);
    $all_stmt->execute($params);
    export_csv('licenses_' . date('Ymd') . '.csv', $all_stmt->fetchAll());
}

require_once 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">🔑 Licenses (<?php echo $total; ?>)</h3>
        <div class="flex gap-8">
            <a href="licenses.php?export=csv&<?php echo http_build_query($_GET); ?>" class="btn btn-sm btn-ghost" id="exportCsv">📥 CSV</a>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('generateModal').style.display='flex'">+ Generate Keys</button>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" class="flex gap-8 mb-16" style="flex-wrap:wrap;">
        <div class="search-box">
            <input type="text" name="search" placeholder="Search key/label..." value="<?php echo htmlspecialchars($filter_search, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <select name="tier" class="btn btn-ghost btn-sm">
            <option value="">All Tiers</option>
            <option value="trial" <?php echo $filter_tier === 'trial' ? 'selected' : ''; ?>>Trial</option>
            <option value="standard" <?php echo $filter_tier === 'standard' ? 'selected' : ''; ?>>Standard</option>
            <option value="vip" <?php echo $filter_tier === 'vip' ? 'selected' : ''; ?>>VIP</option>
            <option value="unlimited" <?php echo $filter_tier === 'unlimited' ? 'selected' : ''; ?>>Unlimited</option>
        </select>
        <select name="status" class="btn btn-ghost btn-sm">
            <option value="">All Status</option>
            <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="banned" <?php echo $filter_status === 'banned' ? 'selected' : ''; ?>>Banned</option>
            <option value="expired" <?php echo $filter_status === 'expired' ? 'selected' : ''; ?>>Expired</option>
            <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
        <?php if (!empty($games)): ?>
            <select name="game" class="btn btn-ghost btn-sm">
                <option value="">All Games</option>
                <?php foreach ($games as $g): ?>
                    <option value="<?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filter_game === $g ? 'selected' : ''; ?>><?php echo htmlspecialchars($g, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary btn-sm">🔍 Filter</button>
        <a href="licenses.php" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="table-wrap">
        <table id="licensesTable">
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Label</th>
                    <th>Game</th>
                    <th>Tier</th>
                    <th>Devices</th>
                    <th>Status</th>
                    <th>Expires</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($licenses)): ?>
                    <tr><td colspan="8" class="text-center text-muted">No licenses found</td></tr>
                <?php else: ?>
                    <?php foreach ($licenses as $l): ?>
                        <tr>
                            <td>
                                <code class="copy-key" data-key="<?php echo htmlspecialchars($l['license_key'], ENT_QUOTES, 'UTF-8'); ?>" style="cursor:pointer;" title="Click to copy">
                                    <?php echo htmlspecialchars($l['license_key'], ENT_QUOTES, 'UTF-8'); ?>
                                </code>
                            </td>
                            <td class="truncate"><?php echo htmlspecialchars($l['label'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($l['game_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $l['tier'] === 'vip' || $l['tier'] === 'unlimited' ? 'warning' : 'info'; ?>">
                                    <?php echo strtoupper(htmlspecialchars($l['tier'], ENT_QUOTES, 'UTF-8')); ?>
                                </span>
                            </td>
                            <td class="text-mono"><?php echo (int) $l['devices_used']; ?>/<?php echo (int) $l['max_devices']; ?></td>
                            <td>
                                <?php if ($l['is_banned']): ?>
                                    <span class="badge badge-danger">BANNED</span>
                                <?php elseif (!$l['is_active']): ?>
                                    <span class="badge badge-neutral">INACTIVE</span>
                                <?php elseif (is_license_expired_row($l)): ?>
                                    <span class="badge badge-warning">EXPIRED</span>
                                <?php else: ?>
                                    <span class="badge badge-success">ACTIVE</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted text-mono" style="font-size:11px;">
                                <?php echo $l['expires_at'] ? date('M d Y', strtotime($l['expires_at'])) : 'Never'; ?>
                            </td>
                            <td>
                                <div class="flex gap-8" style="flex-wrap:wrap;">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-ghost" title="Toggle active">
                                            <?php echo $l['is_active'] ? '🔒' : '🔓'; ?>
                                        </button>
                                    </form>
                                    <?php if ($l['is_banned']): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="action" value="unban">
                                            <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">Unban</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="action" value="ban">
                                            <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                                            <input type="hidden" name="ban_reason" value="Banned by admin">
                                            <button type="submit" class="btn btn-sm btn-danger" data-confirm="Ban this license?">Ban</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="reset_devices">
                                        <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-ghost" data-confirm="Reset all devices for this license?">📱 Reset</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this license permanently?">🗑</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, array('page' => $page - 1))); ?>">← Prev</a>
            <?php endif; ?>
            <?php for ($i = max(1, $page - 3); $i <= min($total_pages, $page + 3); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="current"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, array('page' => $i))); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, array('page' => $page + 1))); ?>">Next →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Generate Modal -->
<div class="modal-overlay" id="generateModal" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <h3>🔑 Generate License Keys</h3>
            <button onclick="document.getElementById('generateModal').style.display='none'" style="background:none;border:none;color:var(--text-muted);font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="generate">

            <div class="form-row">
                <div class="form-group">
                    <label>Count (1-100)</label>
                    <input type="number" name="count" value="1" min="1" max="100">
                </div>
                <div class="form-group">
                    <label>Tier</label>
                    <select name="tier">
                        <option value="trial">Trial</option>
                        <option value="standard">Standard</option>
                        <option value="vip">VIP</option>
                        <option value="unlimited">Unlimited</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Expiry Days (0 = never)</label>
                    <input type="number" name="days" value="7" min="0">
                </div>
                <div class="form-group">
                    <label>Max Devices</label>
                    <input type="number" name="max_devices" value="1" min="1">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Key Prefix (auto from game if empty)</label>
                    <input type="text" name="key_prefix" placeholder="ML, FF, PUBG, CUSTOM..." maxlength="20" style="text-transform:uppercase;">
                    <small class="text-muted">Preview: <span id="keyPreview" class="text-accent text-mono">ML-A3B4C5</span></small>
                </div>
                <div class="form-group">
                    <label>Game Name</label>
                    <select name="game_name" onchange="var pkg=this.options[this.selectedIndex].getAttribute('data-pkg')||'';this.form.game_package.value=pkg;var gp=this.options[this.selectedIndex].getAttribute('data-prefix')||'';if(gp&&!this.form.key_prefix.value)this.form.key_prefix.value=gp;">
                        <option value="" data-prefix="">— None —</option>
                        <?php
                        $presets = get_all_game_presets();
                        foreach ($presets as $p): ?>
                            <option value="<?php echo htmlspecialchars($p['game_name'], ENT_QUOTES, 'UTF-8'); ?>" data-pkg="<?php echo htmlspecialchars($p['game_package'], ENT_QUOTES, 'UTF-8'); ?>" data-prefix="<?php echo htmlspecialchars(get_game_prefix($p['game_name']), ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($p['game_name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars(get_game_prefix($p['game_name']), ENT_QUOTES, 'UTF-8'); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tool Name</label>
                    <input type="text" name="tool_name" placeholder="e.g. herz-kimmy">
                </div>
            </div>
            <input type="hidden" name="game_package" value="">

            <div class="form-group">
                <label>Label (optional)</label>
                <input type="text" name="label" placeholder="Internal label for this batch">
            </div>

            <div class="form-group">
                <label>Custom Features (comma-separated, optional)</label>
                <textarea name="custom_features" rows="2" placeholder="esp, wallhack, aimbot, anti_ban"></textarea>
            </div>

            <button type="submit" class="btn btn-primary">🔑 Generate</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
