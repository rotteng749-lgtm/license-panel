<?php
/* © 2026 Panxcz & Freebuff */
if (basename($_SERVER['SCRIPT_FILENAME']) === 'config.php') {
    http_response_code(403);
    exit('Forbidden');
}

/* ── Database (ByetHost) ── */
define('DB_HOST', 'sql113.byethost33.com');
define('DB_NAME', 'b33_42792235_kont');
define('DB_USER', 'b33_42792235');
define('DB_PASS', 'Opanxxc8890');

/* ── App ── */
define('APP_NAME', '🎮 Panxcz Store');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://p-panxcz.byethost33.com');

/* ── Secret ── */
define('SECRET_KEY', 'panxcz_secret_key_2026_!@#$%^&*');

/* ── Paths ── */
define('BASE_PATH', dirname(__FILE__));
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('ASSETS_URL', 'assets');
