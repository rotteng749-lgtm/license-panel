<?php
/* © 2026 Panxcz & Freebuff */
if (basename($_SERVER['SCRIPT_FILENAME']) === 'config.php') {
    http_response_code(403);
    exit('Forbidden');
}

/* ── Database ── */
define('DB_HOST', 'localhost');
define('DB_NAME', 'license_panel');
define('DB_USER', 'license_user');
define('DB_PASS', 'test_pass_123');

/* ── App ── */
define('APP_NAME', '🐙 License Panel');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'https://your-domain.com');  // ← edit this

/* ── Secret ── */
define('SECRET_KEY', 'CHANGE_ME_TO_RANDOM_32_CHARS!');  // ← edit this

/* ── Paths ── */
define('BASE_PATH', dirname(__FILE__));
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('ASSETS_URL', 'assets');
