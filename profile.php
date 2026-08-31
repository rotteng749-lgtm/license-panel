<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Profile';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$db = db();

/* ── Handle POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = '❌ Invalid CSRF token';
        $_SESSION['flash_type'] = 'error';
        header('Location: profile.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $db->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute(array($_SESSION['user_id']));
        $user = $stmt->fetch();

        if (!$user || !password_verify($current, $user['password'])) {
            $_SESSION['flash'] = '❌ Current password is incorrect';
            $_SESSION['flash_type'] = 'error';
        } elseif (strlen($new) < 6) {
            $_SESSION['flash'] = '❌ New password must be at least 6 characters';
            $_SESSION['flash_type'] = 'error';
        } elseif ($new !== $confirm) {
            $_SESSION['flash'] = '❌ Passwords do not match';
            $_SESSION['flash_type'] = 'error';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute(array($hash, $_SESSION['user_id']));
            log_activity($_SESSION['user_id'], 'password_change');
            set_setting('force_admin_password_change', '0');
            $_SESSION['flash'] = '✅ Password changed successfully';
            $_SESSION['flash_type'] = 'success';
        }

    } elseif ($action === 'change_email') {
        $email = sanitize_string($_POST['email'] ?? '', 100);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash'] = '❌ Invalid email address';
            $_SESSION['flash_type'] = 'error';
        } else {
            $stmt = $db->prepare('UPDATE users SET email = ? WHERE id = ?');
            $stmt->execute(array($email, $_SESSION['user_id']));
            log_activity($_SESSION['user_id'], 'email_change', $email);
            $_SESSION['flash'] = '✅ Email updated';
            $_SESSION['flash_type'] = 'success';
        }
    }

    header('Location: profile.php');
    exit;
}

$stmt = $db->prepare('SELECT username, email, role, last_login, created_at FROM users WHERE id = ?');
$stmt->execute(array($_SESSION['user_id']));
$user = $stmt->fetch();

require_once 'includes/header.php';
?>

<div class="two-col">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">👤 Account Info</h3>
        </div>
        <table>
            <tr><td class="text-muted">Username</td><td><strong><?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></strong></td></tr>
            <tr><td class="text-muted">Email</td><td><?php echo htmlspecialchars($user['email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td></tr>
            <tr><td class="text-muted">Role</td><td><span class="badge badge-info"><?php echo strtoupper(htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8')); ?></span></td></tr>
            <tr><td class="text-muted">Last Login</td><td class="text-mono"><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td></tr>
            <tr><td class="text-muted">Member Since</td><td class="text-mono"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td></tr>
        </table>
    </div>

    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">🔒 Change Password</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary">🔒 Change Password</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">📧 Change Email</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="change_email">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">📧 Update Email</button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
