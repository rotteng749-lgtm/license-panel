<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Endpoints';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$db = db();

/* ── Export ── */
if (isset($_GET['action']) && $_GET['action'] === 'export' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $all = $db->query('SELECT id, name, path, method, auth_mode, response_type, status_code, response_body, is_active, description, hit_count, last_hit FROM endpoints ORDER BY id')->fetchAll();
    api_json($all);
}

/* ── Handle POST actions ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = '❌ Invalid CSRF token';
        $_SESSION['flash_type'] = 'error';
        header('Location: endpoints.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = sanitize_string($_POST['name'] ?? '', 100);
        $path = '/' . ltrim(sanitize_string($_POST['path'] ?? '', 255), '/');
        $method = in_array($_POST['method'] ?? '', array('GET', 'POST', 'PUT', 'DELETE')) ? $_POST['method'] : 'POST';
        $auth_mode = in_array($_POST['auth_mode'] ?? '', array('none', 'license', 'admin')) ? $_POST['auth_mode'] : 'license';
        $response_type = in_array($_POST['response_type'] ?? '', array('json', 'text')) ? $_POST['response_type'] : 'json';
        $status_code = max(100, min(599, (int) ($_POST['status_code'] ?? 200)));
        $response_body = $_POST['response_body'] ?? '{}';
        $description = sanitize_string($_POST['description'] ?? '', 255);

        if (empty($name) || empty($path)) {
            $_SESSION['flash'] = '❌ Name and path required';
            $_SESSION['flash_type'] = 'error';
        } else {
            if ($action === 'create') {
                $stmt = $db->prepare('INSERT INTO endpoints (name, path, method, auth_mode, response_type, status_code, response_body, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                try {
                    $stmt->execute(array($name, $path, $method, $auth_mode, $response_type, $status_code, $response_body, $description));
                    log_activity($_SESSION['user_id'], 'endpoint_create', $path);
                    $_SESSION['flash'] = '✅ Endpoint created: ' . $path;
                    $_SESSION['flash_type'] = 'success';
                } catch (Exception $e) {
                    $_SESSION['flash'] = '❌ Path already exists';
                    $_SESSION['flash_type'] = 'error';
                }
            } else {
                $stmt = $db->prepare('UPDATE endpoints SET name=?, path=?, method=?, auth_mode=?, response_type=?, status_code=?, response_body=?, description=? WHERE id=?');
                $stmt->execute(array($name, $path, $method, $auth_mode, $response_type, $status_code, $response_body, $description, $id));
                log_activity($_SESSION['user_id'], 'endpoint_update', $path);
                $_SESSION['flash'] = '✅ Endpoint updated';
                $_SESSION['flash_type'] = 'success';
            }
        }

    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('UPDATE endpoints SET is_active = NOT is_active WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'endpoint_toggle', 'ID:' . $id);
        $_SESSION['flash'] = '✅ Endpoint toggled';
        $_SESSION['flash_type'] = 'success';

    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('DELETE FROM endpoints WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'endpoint_delete', 'ID:' . $id);
        $_SESSION['flash'] = '✅ Endpoint deleted';
        $_SESSION['flash_type'] = 'success';
    }

    header('Location: endpoints.php');
    exit;
}

$endpoints = $db->query('SELECT * FROM endpoints ORDER BY name')->fetchAll();

require_once 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">🌐 Endpoints (<?php echo count($endpoints); ?>)</h3>
        <div class="flex gap-8">
            <button class="btn btn-sm btn-ghost" id="exportEndpoints">📥 Export JSON</button>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('endpointModal').style.display='flex'">+ Add Endpoint</button>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Path</th>
                    <th>Method</th>
                    <th>Auth</th>
                    <th>Status</th>
                    <th>Hits</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($endpoints)): ?>
                    <tr><td colspan="8" class="text-center text-muted">No endpoints yet</td></tr>
                <?php else: ?>
                    <?php foreach ($endpoints as $ep): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($ep['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($ep['path'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><span class="badge badge-<?php echo $ep['method'] === 'GET' ? 'info' : 'success'; ?>"><?php echo $ep['method']; ?></span></td>
                            <td><span class="badge badge-neutral"><?php echo $ep['auth_mode']; ?></span></td>
                            <td class="text-mono"><?php echo $ep['status_code']; ?></td>
                            <td class="text-mono"><?php echo number_format($ep['hit_count']); ?></td>
                            <td><span class="badge <?php echo $ep['is_active'] ? 'badge-success' : 'badge-danger'; ?>"><?php echo $ep['is_active'] ? 'Yes' : 'No'; ?></span></td>
                            <td>
                                <div class="flex gap-8">
                                    <button class="btn btn-sm btn-ghost test-endpoint" data-path="<?php echo htmlspecialchars($ep['path'], ENT_QUOTES, 'UTF-8'); ?>" data-method="<?php echo $ep['method']; ?>">🧪 Test</button>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo $ep['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-ghost"><?php echo $ep['is_active'] ? 'Disable' : 'Enable'; ?></button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $ep['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete endpoint?">🗑</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div id="testResult" class="card mt-16" style="display:none;">
        <pre style="color:var(--accent);font-family:var(--font-mono);font-size:12px;white-space:pre-wrap;"></pre>
    </div>
</div>

<!-- Endpoint Modal -->
<div class="modal-overlay" id="endpointModal" style="display:none;">
    <div class="modal" style="max-width:700px;">
        <div class="modal-header">
            <h3>🌐 Add Endpoint</h3>
            <button onclick="document.getElementById('endpointModal').style.display='none'" style="background:none;border:none;color:var(--text-muted);font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="create">

            <div class="form-row">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" required placeholder="e.g. MLBB Connect">
                </div>
                <div class="form-group">
                    <label>Path</label>
                    <input type="text" name="path" required placeholder="/custom/mlbb-connect">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Method</label>
                    <select name="method">
                        <option value="POST">POST</option>
                        <option value="GET">GET</option>
                        <option value="PUT">PUT</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Auth Mode</label>
                    <select name="auth_mode">
                        <option value="license">License</option>
                        <option value="none">None (Public)</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status Code</label>
                    <input type="number" name="status_code" value="200" min="100" max="599">
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <input type="text" name="description" placeholder="Short description">
            </div>

            <div class="form-group">
                <label>Response Body (JSON/text — supports placeholders like {license}, {tier}, {features_json}, etc.)</label>
                <textarea name="response_body" rows="12" style="font-family:var(--font-mono);font-size:12px;" placeholder='{"status":"success","tier":"{tier}","features":{features_json}}'><?php echo htmlspecialchars(json_encode(array(
    'status' => 'success',
    'message' => 'Login Success',
    'tier' => '{tier}',
    'features' => '{features_json}',
    'server_time' => '{server_time}',
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">🌐 Create Endpoint</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
