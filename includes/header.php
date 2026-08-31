<?php
/* © 2026 Panxcz & Freebuff — ✨ Waifu Header ✨ */
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    generate_csrf_token();
}

$active_page = basename($_SERVER['SCRIPT_FILENAME'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Dashboard', ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/dashboard.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐙</text></svg>">
</head>
<body>
<!-- ✨ Floating Sakura Petals ✨ -->
<div style="position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:0;overflow:hidden;">
    <span style="position:absolute;left:5%;font-size:14px;animation:sakuraFloat 12s linear infinite;opacity:.4;">🌸</span>
    <span style="position:absolute;left:25%;font-size:10px;animation:sakuraFloat 15s linear infinite 2s;opacity:.3;">✨</span>
    <span style="position:absolute;left:50%;font-size:12px;animation:sakuraFloat 10s linear infinite 5s;opacity:.35;">🌸</span>
    <span style="position:absolute;left:75%;font-size:11px;animation:sakuraFloat 14s linear infinite 1s;opacity:.25;">💫</span>
    <span style="position:absolute;left:90%;font-size:13px;animation:sakuraFloat 11s linear infinite 4s;opacity:.3;">🌸</span>
</div>
<div class="app-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <header class="top-bar">
            <div class="top-bar-left">
                <button class="menu-toggle" id="menuToggle">☰</button>
                <h1 class="page-title"><?php echo htmlspecialchars($page_title ?? 'Dashboard', ENT_QUOTES, 'UTF-8'); ?></h1>
            </div>
            <div class="top-bar-right">
                <span class="user-badge"> <?php echo htmlspecialchars($_SESSION['username'] ?? 'admin', ENT_QUOTES, 'UTF-8'); ?></span>
                <a href="logout.php" class="btn btn-sm btn-ghost"> Logout</a>
            </div>
        </header>
        <div class="content-area">
            <?php if (!empty($_SESSION['flash'])): ?>
                <div class="toast toast-<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($_SESSION['flash'], ENT_QUOTES, 'UTF-8'); ?>
                    <button class="toast-close" onclick="this.parentElement.remove()">×</button>
                </div>
                <?php unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
            <?php endif; ?>
