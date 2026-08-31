<?php
/* © 2026 Panxcz & Freebuff */
require_once 'config.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Auto-install ── */
require_once 'includes/install.php';
if (!is_installed()) {
    try {
        run_install();
        $_SESSION['flash'] = '✅ Installed successfully! Default admin: admin / admin123';
        $_SESSION['flash_type'] = 'success';
    } catch (Exception $e) {
        die('Installation failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}

/* ── Redirect if logged in ── */
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐙</text></svg>">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-brand">
            <span class="brand-icon">🐙</span>
            <h1><?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p>License Endpoint Panel v<?php echo APP_VERSION; ?></p>
        </div>

        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="toast toast-<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($_SESSION['flash'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
        <?php endif; ?>

        <div class="login-error" id="loginError">
            <?php echo htmlspecialchars($_GET['error'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
        </div>

        <form method="POST" action="login.php" class="login-form" id="loginForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

            <div class="honeypot">
                <input type="text" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter username" required autofocus>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" placeholder="Enter password" required>
                    <button type="button" class="toggle-pass" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:16px;">👁</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">🐙 Login</button>
        </form>

        <div class="login-footer">
            © 2026 Panxcz & Freebuff. All rights reserved.
        </div>
    </div>
</div>
<script src="assets/js/login.js"></script>
<script>
(function() {
    var err = document.getElementById('loginError');
    if (err && err.textContent.trim()) { err.style.display = 'block'; }
})();
</script>
</body>
</html>
