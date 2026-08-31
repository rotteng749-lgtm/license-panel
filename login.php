<?php
/* © 2026 Panxcz & Freebuff */
require_once 'config.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

/* CSRF */
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: index.php?error=Invalid+form+submission');
    exit;
}

/* Honeypot */
if (!empty($_POST['website'])) {
    /* Bot detected — silently redirect */
    header('Location: index.php');
    exit;
}

/* Rate limit */
if (!rate_limit_check('login:' . client_ip(), 5, 900)) {
    header('Location: index.php?error=Too+many+login+attempts.+Try+again+in+15+minutes.');
    exit;
}

$username = sanitize_string($_POST['username'] ?? '', 50);
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    header('Location: index.php?error=Please+fill+in+all+fields');
    exit;
}

$db = db();
$stmt = $db->prepare('SELECT id, username, password, role, is_active FROM users WHERE username = ?');
$stmt->execute(array($username));
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    /* Clear old CSRF token to prevent replay */
    unset($_SESSION['csrf_token']);
    header('Location: index.php?error=Invalid+username+or+password');
    exit;
}

if (!$user['is_active']) {
    header('Location: index.php?error=Account+is+disabled');
    exit;
}

/* Login success */
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['last_activity'] = time();
unset($_SESSION['csrf_token']);

/* Update last_login */
$stmt = $db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
$stmt->execute(array($user['id']));

/* Log activity */
log_activity($user['id'], 'login', $user['username']);

header('Location: dashboard.php');
exit;
