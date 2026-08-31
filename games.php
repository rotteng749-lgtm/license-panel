<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Games';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$db = db();

/* ── Handle POST actions ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = '❌ Invalid CSRF token';
        $_SESSION['flash_type'] = 'error';
        header('Location: games.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $game_name = sanitize_string($_POST['game_name'] ?? '', 50);
        $game_package = sanitize_string($_POST['game_package'] ?? '', 100);
        $tool_name = sanitize_string($_POST['tool_name'] ?? '', 50);
        $version = sanitize_string($_POST['version'] ?? '1.0.0', 20);
        $download_url = sanitize_string($_POST['download_url'] ?? '', 255);
        $config_json = $_POST['config_json'] ?? '{}';

        if (empty($game_name) || empty($game_package)) {
            $_SESSION['flash'] = '❌ Game name and package required';
            $_SESSION['flash_type'] = 'error';
        } else {
            $stmt = $db->prepare('INSERT INTO game_presets (game_name, game_package, tool_name, version, download_url, config_json) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute(array($game_name, $game_package, $tool_name, $version, $download_url, $config_json));
            log_activity($_SESSION['user_id'], 'game_create', $game_name);
            $_SESSION['flash'] = '✅ Game "' . $game_name . '" added';
            $_SESSION['flash_type'] = 'success';
        }

    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('UPDATE game_presets SET is_active = NOT is_active WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'game_toggle', 'ID:' . $id);
        $_SESSION['flash'] = '✅ Game toggled';
        $_SESSION['flash_type'] = 'success';

    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('DELETE FROM game_presets WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'game_delete', 'ID:' . $id);
        $_SESSION['flash'] = '✅ Game deleted';
        $_SESSION['flash_type'] = 'success';
    }

    header('Location: games.php');
    exit;
}

$games = $db->query('SELECT gp.*, (SELECT COUNT(*) FROM licenses l WHERE l.game_name = gp.game_name) AS license_count, (SELECT COUNT(*) FROM devices d JOIN licenses l ON d.license_id = l.id WHERE l.game_name = gp.game_name) AS device_count FROM game_presets gp ORDER BY gp.game_name')->fetchAll();

require_once 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">🎮 Game Presets (<?php echo count($games); ?>)</h3>
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('addGameModal').style.display='flex'">+ Add Game</button>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Game</th>
                    <th>Package</th>
                    <th>Tools</th>
                    <th>Version</th>
                    <th>Licenses</th>
                    <th>Devices</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($games as $g): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($g['game_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><code style="font-size:11px;"><?php echo htmlspecialchars($g['game_package'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?php echo htmlspecialchars($g['tool_name'] ?? 'Various', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-mono"><?php echo htmlspecialchars($g['version'] ?? '1.0.0', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-mono"><?php echo (int) $g['license_count']; ?></td>
                        <td class="text-mono"><?php echo (int) $g['device_count']; ?></td>
                        <td><span class="badge <?php echo $g['is_active'] ? 'badge-success' : 'badge-danger'; ?>"><?php echo $g['is_active'] ? 'Active' : 'Disabled'; ?></span></td>
                        <td>
                            <div class="flex gap-8">
                                <a href="licenses.php?game=<?php echo urlencode($g['game_name']); ?>" class="btn btn-sm btn-ghost">🔑 Keys</a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo $g['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-ghost"><?php echo $g['is_active'] ? 'Disable' : 'Enable'; ?></button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $g['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this game preset?">🗑</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Game Modal -->
<div class="modal-overlay" id="addGameModal" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <h3>🎮 Add Game</h3>
            <button onclick="document.getElementById('addGameModal').style.display='none'" style="background:none;border:none;color:var(--text-muted);font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="create">
            <div class="form-row">
                <div class="form-group">
                    <label>Game Name</label>
                    <input type="text" name="game_name" required placeholder="e.g. Mobile Legends">
                </div>
                <div class="form-group">
                    <label>Package Name</label>
                    <input type="text" name="game_package" required placeholder="com.mobile.legends">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tool Name</label>
                    <input type="text" name="tool_name" placeholder="e.g. herz-kimmy">
                </div>
                <div class="form-group">
                    <label>Version</label>
                    <input type="text" name="version" value="1.0.0">
                </div>
            </div>
            <div class="form-group">
                <label>Download URL (optional)</label>
                <input type="url" name="download_url" placeholder="https://...">
            </div>
            <div class="form-group">
                <label>Config JSON (optional)</label>
                <textarea name="config_json" rows="4" style="font-family:var(--font-mono);font-size:12px;">{}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">🎮 Add Game</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
