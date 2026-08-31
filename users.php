<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Users';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_role('admin');

$db = db();

/* ── Handle POST actions ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = '❌ Invalid CSRF token';
        $_SESSION['flash_type'] = 'error';
        header('Location: users.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username = sanitize_string($_POST['username'] ?? '', 50);
        $password = $_POST['password'] ?? '';
        $email = sanitize_string($_POST['email'] ?? '', 100);
        $role = in_array($_POST['role'] ?? '', array('admin', 'editor', 'viewer')) ? $_POST['role'] : 'viewer';

        if (empty($username) || empty($password)) {
            $_SESSION['flash'] = '❌ Username and password required';
            $_SESSION['flash_type'] = 'error';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare('INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)');
            try {
                $stmt->execute(array($username, $hash, $email ?: null, $role));
                log_activity($_SESSION['user_id'], 'user_create', $username);
                $_SESSION['flash'] = '✅ User "' . $username . '" created';
                $_SESSION['flash_type'] = 'success';
            } catch (Exception $e) {
                $_SESSION['flash'] = '❌ Username already exists';
                $_SESSION['flash_type'] = 'error';
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('UPDATE users SET is_active = NOT is_active WHERE id = ?');
        $stmt->execute(array($id));
        log_activity($_SESSION['user_id'], 'user_toggle', 'ID:' . $id);
        $_SESSION['flash'] = '✅ User toggled';
        $_SESSION['flash_type'] = 'success';
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id !== (int) $_SESSION['user_id']) {
            $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute(array($id));
            log_activity($_SESSION['user_id'], 'user_delete', 'ID:' . $id);
            $_SESSION['flash'] = '✅ User deleted';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash'] = '❌ Cannot delete yourself';
            $_SESSION['flash_type'] = 'error';
        }
    }

    header('Location: users.php');
    exit;
}

/* ── Fetch users ── */
$users = $db->query('SELECT id, username, email, role, is_active, last_login, created_at FROM users ORDER BY created_at DESC')->fetchAll();

require_once 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">👥 All Users (<?php echo count($users); ?>)</h3>
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('addUserModal').style.display='flex'">+ Add User</button>
    </div>

    <div class="table-wrap">
        <table id="usersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="text-mono"><?php echo $u['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td class="text-muted"><?php echo htmlspecialchars($u['email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <span class="badge <?php echo $u['role'] === 'admin' ? 'badge-danger' : ($u['role'] === 'editor' ? 'badge-warning' : 'badge-neutral'); ?>">
                                <?php echo htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $u['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $u['is_active'] ? 'Active' : 'Disabled'; ?>
                            </span>
                        </td>
                        <td class="text-muted text-mono" style="font-size:11px;">
                            <?php echo $u['last_login'] ? date('M d H:i', strtotime($u['last_login'])) : 'Never'; ?>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-ghost" data-confirm="Toggle this user?">
                                    <?php echo $u['is_active'] ? '🔒 Disable' : '🔓 Enable'; ?>
                                </button>
                            </form>
                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this user permanently?">🗑</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addUserModal" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <h3>+ Add User</h3>
            <button onclick="document.getElementById('addUserModal').style.display='none'" style="background:none;border:none;color:var(--text-muted);font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Email (optional)</label>
                <input type="email" name="email">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="viewer">Viewer</option>
                    <option value="editor">Editor</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Create User</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
