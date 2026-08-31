<?php
/* © 2026 Panxcz & Freebuff — Integration Test (SQLite) */

echo "═══════════════════════════════════════════\n";
echo "🐙 License Panel — Integration Test (SQLite)\n";
echo "═══════════════════════════════════════════\n\n";

$pass = 0;
$fail = 0;

function test($name, $condition, $detail = '') {
    global $pass, $fail;
    if ($condition) {
        echo "  ✅ {$name}\n";
        $pass++;
    } else {
        echo "  ❌ {$name}" . ($detail ? " — $detail" : '') . "\n";
        $fail++;
    }
}

/* ── Single DB connection used everywhere ── */
$db_file = __DIR__ . '/test.db';
if (file_exists($db_file)) unlink($db_file);

$PDO = new PDO('sqlite:' . $db_file);
$PDO->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$PDO->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$PDO->exec('PRAGMA journal_mode=WAL');

echo "📦 Setting up SQLite schema...\n";

$PDO->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    email TEXT DEFAULT NULL,
    role TEXT NOT NULL DEFAULT 'viewer',
    is_active INTEGER NOT NULL DEFAULT 1,
    last_login DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT (datetime('now')),
    updated_at DATETIME DEFAULT (datetime('now'))
)");

$PDO->exec("CREATE TABLE IF NOT EXISTS licenses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    license_key TEXT NOT NULL UNIQUE,
    label TEXT DEFAULT NULL,
    game_package TEXT DEFAULT NULL,
    game_name TEXT DEFAULT NULL,
    tool_name TEXT DEFAULT NULL,
    tier TEXT NOT NULL DEFAULT 'trial',
    max_devices INTEGER NOT NULL DEFAULT 1,
    is_active INTEGER NOT NULL DEFAULT 1,
    is_banned INTEGER NOT NULL DEFAULT 0,
    ban_reason TEXT DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    last_used DATETIME DEFAULT NULL,
    meta_json TEXT DEFAULT NULL,
    custom_features TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT (datetime('now')),
    updated_at DATETIME DEFAULT (datetime('now'))
)");

$PDO->exec("CREATE TABLE IF NOT EXISTS devices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    license_id INTEGER NOT NULL,
    device_id TEXT NOT NULL,
    device_name TEXT DEFAULT NULL,
    ip_address TEXT DEFAULT NULL,
    last_seen DATETIME DEFAULT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT (datetime('now')),
    UNIQUE(license_id, device_id)
)");

$PDO->exec("CREATE TABLE IF NOT EXISTS endpoints (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    path TEXT NOT NULL UNIQUE,
    method TEXT NOT NULL DEFAULT 'POST',
    auth_mode TEXT NOT NULL DEFAULT 'license',
    response_type TEXT NOT NULL DEFAULT 'json',
    status_code INTEGER NOT NULL DEFAULT 200,
    response_body TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    description TEXT DEFAULT NULL,
    hit_count INTEGER NOT NULL DEFAULT 0,
    last_hit DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT (datetime('now')),
    updated_at DATETIME DEFAULT (datetime('now'))
)");

$PDO->exec("CREATE TABLE IF NOT EXISTS activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER DEFAULT NULL,
    action TEXT NOT NULL,
    target TEXT DEFAULT NULL,
    details TEXT DEFAULT NULL,
    ip_address TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT (datetime('now'))
)");

$PDO->exec("CREATE TABLE IF NOT EXISTS settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    setting_key TEXT NOT NULL UNIQUE,
    setting_value TEXT NOT NULL,
    setting_type TEXT NOT NULL DEFAULT 'text',
    description TEXT DEFAULT NULL,
    updated_at DATETIME DEFAULT (datetime('now'))
)");

$PDO->exec("CREATE TABLE IF NOT EXISTS tiers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tier_key TEXT NOT NULL UNIQUE,
    display_name TEXT NOT NULL,
    features_json TEXT NOT NULL,
    default_max_devices INTEGER NOT NULL DEFAULT 1,
    default_days INTEGER NOT NULL DEFAULT 7
)");

$PDO->exec("CREATE TABLE IF NOT EXISTS game_presets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    game_name TEXT NOT NULL,
    game_package TEXT NOT NULL,
    tool_name TEXT DEFAULT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    config_json TEXT DEFAULT NULL,
    version TEXT DEFAULT '1.0.0',
    download_url TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT (datetime('now'))
)");

echo "  ✅ Schema created\n\n";

/* ── Seed ── */
echo "🌱 Seeding data...\n";

$PDO->exec("INSERT OR IGNORE INTO tiers (tier_key, display_name, features_json, default_max_devices, default_days) VALUES
    ('trial', 'Trial', '{\"basic\":true,\"esp_only\":true}', 1, 1),
    ('standard', 'Standard', '[\"esp\",\"wallhack\",\"radar\",\"anti_ban\"]', 2, 7),
    ('vip', 'VIP', '[\"esp\",\"wallhack\",\"radar\",\"aimbot\",\"speed_hack\",\"anti_ban\",\"all_visual\",\"all_movement\"]', 3, 30),
    ('unlimited', 'Unlimited', '[\"all_features\",\"unlimited_devices\",\"priority_support\",\"auto_update\"]', 999, 365)");
test("Seeded 4 tiers", $PDO->query('SELECT COUNT(*) FROM tiers')->fetchColumn() === 4);

$PDO->exec("INSERT OR IGNORE INTO settings (setting_key, setting_value, setting_type, description) VALUES
    ('site_name', 'Test Panel', 'text', ''),
    ('site_version', '1.0.0', 'text', ''),
    ('maintenance_mode', '0', 'boolean', ''),
    ('default_expiry_days', '7', 'number', ''),
    ('max_devices_per_license', '1', 'number', ''),
    ('api_rate_limit', '60', 'number', ''),
    ('allow_registration', '0', 'boolean', ''),
    ('webhook_url', '', 'text', ''),
    ('download_url', '', 'text', ''),
    ('support_url', 'https://t.me/test', 'text', ''),
    ('latest_version', '1.0.0', 'text', ''),
    ('min_version', '1.0.0', 'text', '')");
test("Seeded 12 settings", (int)$PDO->query('SELECT COUNT(*) FROM settings')->fetchColumn() >= 12);

$PDO->exec("INSERT OR IGNORE INTO game_presets (game_name, game_package, tool_name) VALUES
    ('Mobile Legends', 'com.mobile.legends', 'herz-kimmy'),
    ('Free Fire', 'com.dts.freefireth', 'dimz'),
    ('PUBG Mobile', 'com.tencent.ig', 'Various')");
test("Seeded 3 game presets", $PDO->query('SELECT COUNT(*) FROM game_presets')->fetchColumn() >= 3);

$hash = password_hash('admin123', PASSWORD_BCRYPT);
$PDO->prepare("INSERT OR IGNORE INTO users (username, password, role, is_active) VALUES (?, ?, ?, ?)")->execute(array('admin', $hash, 'admin', 1));
test("Admin user created", $PDO->query("SELECT COUNT(*) FROM users WHERE username='admin'")->fetchColumn() === 1);

echo "\n";

/* ── All functions use the global $PDO ── */
define('KEY_CHARSET', 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789');

function generate_license_key($prefix = '') {
    $chars = KEY_CHARSET;
    $len = strlen($chars);
    $body = '';
    for ($i = 0; $i < 6; $i++) {
        $body .= $chars[ord(random_bytes(1)) % $len];
    }
    if (!empty($prefix)) {
        $prefix = strtoupper(trim($prefix, '- '));
        return $prefix . '-' . $body;
    }
    return $body;
}

function validate_license_format($key) {
    return (bool) preg_match('/^[A-Z2-9]{1,20}-[A-Z2-9]{6}$/', $key) || preg_match('/^[A-Z2-9]{6}$/', $key);
}

function get_setting($key, $default = null) {
    global $PDO;
    $stmt = $PDO->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute(array($key));
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function set_setting($key, $value) {
    global $PDO;
    $PDO->prepare('INSERT OR REPLACE INTO settings (setting_key, setting_value, setting_type) VALUES (?, ?, ?)')->execute(array($key, $value, 'text'));
}

function get_tier_features($tier_key) {
    global $PDO;
    $stmt = $PDO->prepare('SELECT features_json FROM tiers WHERE tier_key = ?');
    $stmt->execute(array($tier_key));
    $row = $stmt->fetch();
    if ($row && !empty($row['features_json'])) {
        $decoded = json_decode($row['features_json'], true);
        return is_array($decoded) ? $decoded : array($row['features_json']);
    }
    return array('basic');
}

function log_activity($user_id, $action, $target = null, $details = null) {
    global $PDO;
    $PDO->prepare('INSERT INTO activity_logs (user_id, action, target, details, ip_address) VALUES (?, ?, ?, ?, ?)')
        ->execute(array($user_id, $action, $target, $details, '127.0.0.1'));
}

function client_ip() { return '127.0.0.1'; }
function rate_limit_check($bucket, $limit, $window_seconds) { return true; }

function render_template($body, $vars = array()) {
    $latest_ver = '1.0.0';
    $placeholders = array(
        '{server_time}' => date('c'),
        '{tier}' => $vars['tier'] ?? '',
        '{expires_at}' => $vars['expires_at'] ?? '',
        '{license}' => $vars['license'] ?? '',
        '{device_id}' => $vars['device_id'] ?? '',
        '{features_json}' => isset($vars['features_json']) ? (is_string($vars['features_json']) ? $vars['features_json'] : json_encode($vars['features_json'])) : '[]',
        '{username}' => $vars['username'] ?? '',
        '{game_package}' => $vars['game_package'] ?? '',
        '{game_name}' => $vars['game_name'] ?? '',
        '{tool_name}' => $vars['tool_name'] ?? '',
        '{force_update}' => $vars['force_update'] ?? 'false',
        '{latest_version}' => $vars['latest_version'] ?? $latest_ver,
        '{min_version}' => $vars['min_version'] ?? '1.0.0',
        '{download_url}' => $vars['download_url'] ?? '',
        '{message}' => $vars['message'] ?? '',
        '{expire_at}' => $vars['expires_at'] ?? '',
        '{config_url}' => $vars['config_url'] ?? '',
        '{readme_url}' => $vars['readme_url'] ?? '',
        '{vip_status}' => $vars['vip_status'] ?? '0',
        '{custom_data}' => $vars['custom_data'] ?? '{}',
        '{max_devices}' => $vars['max_devices'] ?? '1',
        '{devices_used}' => $vars['devices_used'] ?? '0',
        '{devices_remaining}' => $vars['devices_remaining'] ?? '0',
    );
    return str_replace(array_keys($placeholders), array_values($placeholders), $body);
}

function find_license($key) {
    global $PDO;
    $stmt = $PDO->prepare('SELECT l.*, GROUP_CONCAT(d.device_id) AS bound_devices FROM licenses l LEFT JOIN devices d ON d.license_id = l.id WHERE l.license_key = ? GROUP BY l.id');
    $stmt->execute(array($key));
    return $stmt->fetch();
}

function is_license_expired_row($row) {
    if (empty($row['expires_at'])) return false;
    return strtotime($row['expires_at']) < time();
}

function count_active_devices($license_id) {
    global $PDO;
    $stmt = $PDO->prepare('SELECT COUNT(*) FROM devices WHERE license_id = ? AND is_active = 1');
    $stmt->execute(array($license_id));
    return (int) $stmt->fetchColumn();
}

function connect_license($key, $device_id, $meta = array()) {
    global $PDO;
    $maint = get_setting('maintenance_mode', '0');
    if ($maint === '1') {
        return array('status' => 'error', 'error_code' => 'MAINTENANCE', 'message' => 'Server is under maintenance');
    }
    if (!validate_license_format($key)) {
        return array('status' => 'error', 'error_code' => 'INVALID_LICENSE', 'message' => 'Invalid license key format');
    }
    $row = find_license($key);
    if (!$row) {
        return array('status' => 'error', 'error_code' => 'INVALID_LICENSE', 'message' => 'License key not found');
    }
    if ($row['is_banned']) {
        return array('status' => 'error', 'error_code' => 'BANNED', 'message' => 'This license has been banned');
    }
    if (!$row['is_active']) {
        return array('status' => 'error', 'error_code' => 'INACTIVE', 'message' => 'This license is inactive');
    }
    if (is_license_expired_row($row)) {
        return array('status' => 'error', 'error_code' => 'EXPIRED', 'message' => 'This license has expired');
    }
    $license_id = (int) $row['id'];
    $max_devices = (int) $row['max_devices'];
    $stmt = $PDO->prepare('SELECT id FROM devices WHERE license_id = ? AND device_id = ?');
    $stmt->execute(array($license_id, $device_id));
    $existing = $stmt->fetch();
    if ($existing) {
        $PDO->prepare('UPDATE devices SET last_seen = datetime(\'now\') WHERE id = ?')->execute(array($existing['id']));
    } else {
        $count = count_active_devices($license_id);
        if ($count >= $max_devices) {
            return array('status' => 'error', 'error_code' => 'DEVICE_LIMIT', 'message' => 'Device limit reached (' . $max_devices . ' max)');
        }
        $PDO->prepare('INSERT INTO devices (license_id, device_id, device_name, ip_address, last_seen) VALUES (?, ?, ?, ?, datetime(\'now\'))')
            ->execute(array($license_id, $device_id, $meta['device_name'] ?? null, client_ip()));
    }
    $PDO->prepare('UPDATE licenses SET last_used = datetime(\'now\') WHERE id = ?')->execute(array($license_id));
    $features = get_tier_features($row['tier']);
    if (!empty($row['custom_features'])) {
        $custom = json_decode($row['custom_features'], true);
        if (is_array($custom)) { $features = $custom; }
    }
    $devices_used = count_active_devices($license_id);
    return array(
        'status' => 'success', 'message' => 'OK', 'license' => $row['license_key'],
        'tier' => $row['tier'], 'expires_at' => $row['expires_at'] ? $row['expires_at'] : 'never',
        'features' => $features, 'max_devices' => $max_devices, 'devices_used' => $devices_used,
        'server_time' => date('c'),
    );
}

function get_all_game_presets() {
    global $PDO;
    return $PDO->query('SELECT * FROM game_presets ORDER BY game_name')->fetchAll();
}

/* ════════════════════════════════════════════════════════ */
echo "🔑 License Key Tests\n";

/* Without prefix */
$key = generate_license_key();
test("Key without prefix: $key", validate_license_format($key) && strlen($key) === 6);

/* With prefix */
$key_ml = generate_license_key('ML');
test("ML key: $key_ml", preg_match('/^ML-[A-Z2-9]{6}$/', $key_ml) === 1);

$key_ff = generate_license_key('FF');
test("FF key: $key_ff", preg_match('/^FF-[A-Z2-9]{6}$/', $key_ff) === 1);

/* Validate format */
test("Validate ML-A3B4C5", validate_license_format('ML-A3B4C5'));
test("Validate A3B4C5", validate_license_format('A3B4C5'));
test("Reject ML-A3B4C56 (too long)", !validate_license_format('ML-A3B4C56'));
test("Reject ML-A3B4C (too short)", !validate_license_format('ML-A3B4C'));

$keys = array();
for ($i = 0; $i < 100; $i++) { $keys[] = generate_license_key('TST'); }
test("100 unique keys", count(array_unique($keys)) === 100);
test("All keys valid format", count(array_filter($keys, 'validate_license_format')) === 100);

echo "\n";
echo "🔗 Connect Flow Tests\n";

// Invalid key
$result = connect_license('AAAAA-BBBBB-CCCCC-DDDDD-EEEE', 'test-device-1');
test("Invalid key → INVALID_LICENSE", $result['status'] === 'error' && $result['error_code'] === 'INVALID_LICENSE');

// Bad format
$result = connect_license('INVALID', 'test-device-1');
test("Bad format → INVALID_LICENSE", $result['status'] === 'error' && $result['error_code'] === 'INVALID_LICENSE');

// Banned
$PDO->exec("INSERT INTO licenses (license_key, tier, max_devices, is_banned, ban_reason) VALUES ('BAN-A3B4C5', 'vip', 3, 1, 'Cheating')");
$result = connect_license('BAN-A3B4C5', 'test-device-1');
test("Banned key → BANNED", $result['status'] === 'error' && $result['error_code'] === 'BANNED');

// Expired
$PDO->exec("INSERT INTO licenses (license_key, tier, max_devices, expires_at) VALUES ('EXP-X7Y8Z2', 'standard', 1, '2020-01-01 00:00:00')");
$result = connect_license('EXP-X7Y8Z2', 'test-device-1');
test("Expired key → EXPIRED", $result['status'] === 'error' && $result['error_code'] === 'EXPIRED');

// Valid connect
$PDO->exec("INSERT INTO licenses (license_key, tier, max_devices, expires_at) VALUES ('GOOD-A3B4C5', 'vip', 2, '2027-12-31 23:59:59')");
$result = connect_license('GOOD-A3B4C5', 'test-device-1');
test("Valid connect → success", $result['status'] === 'success');
test("Returns tier 'vip'", $result['tier'] === 'vip');
test("Returns features array", is_array($result['features']) && count($result['features']) > 0);
test("Features include 'esp'", in_array('esp', $result['features']));
test("devices_used = 1", $result['devices_used'] === 1);
test("Has server_time", !empty($result['server_time']));

// Same device re-connect
$r2 = connect_license('GOOD-A3B4C5', 'test-device-1');
test("Same device re-connect → success", $r2['status'] === 'success');
test("devices_used still 1", $r2['devices_used'] === 1);

// Second device
$r3 = connect_license('GOOD-A3B4C5', 'test-device-2');
test("Second device → success", $r3['status'] === 'success');
test("devices_used now 2", $r3['devices_used'] === 2);

// Device limit
$r4 = connect_license('GOOD-A3B4C5', 'test-device-3');
test("Third device → DEVICE_LIMIT", $r4['status'] === 'error' && $r4['error_code'] === 'DEVICE_LIMIT');

// Maintenance mode
set_setting('maintenance_mode', '1');
$r5 = connect_license('GOOD-A3B4C5', 'test-device-5');
test("Maintenance mode → MAINTENANCE", $r5['status'] === 'error' && $r5['error_code'] === 'MAINTENANCE');
set_setting('maintenance_mode', '0');

// Inactive license
$PDO->exec("INSERT INTO licenses (license_key, tier, max_devices, is_active) VALUES ('INAC-X7Y8Z2', 'trial', 1, 0)");
$r6 = connect_license('INAC-X7Y8Z2', 'test-device-1');
test("Inactive license → INACTIVE", $r6['status'] === 'error' && $r6['error_code'] === 'INACTIVE');

echo "\n";
echo "📝 Template Rendering\n";
$t = render_template('{"tier":"{tier}","features":{features_json},"time":"{server_time}","vip":"{vip_status}"}', array(
    'tier' => 'unlimited',
    'features_json' => array('all_features'),
    'vip_status' => '1',
));
test("{tier} → unlimited", strpos($t, '"unlimited"') !== false);
test("{features_json} → [all_features]", strpos($t, 'all_features') !== false);
test("{server_time} → ISO 8601", strpos($t, date('Y')) !== false);
test("{vip_status} → 1", strpos($t, '"1"') !== false);

echo "\n";
echo "⚙️ Settings Tests\n";
test("get_setting('site_name')", get_setting('site_name') === 'Test Panel');
set_setting('site_name', 'Updated');
test("set_setting + get_setting", get_setting('site_name') === 'Updated');
set_setting('site_name', 'Test Panel');

echo "\n";
echo "🎮 Tier Features\n";
$trial = get_tier_features('trial');
test("Trial has 'basic'", in_array('basic', $trial));
$vip = get_tier_features('vip');
test("VIP has 'aimbot'", in_array('aimbot', $vip));
test("VIP has 'esp'", in_array('esp', $vip));
$unl = get_tier_features('unlimited');
test("Unlimited has 'all_features'", in_array('all_features', $unl));

echo "\n";
echo "📋 Activity Log\n";
log_activity(null, 'test_action', 'test_target', 'details');
$last = $PDO->query('SELECT * FROM activity_logs ORDER BY id DESC LIMIT 1')->fetch();
test("Log entry created", $last['action'] === 'test_action');
test("Log target stored", $last['target'] === 'test_target');
test("Log IP stored", $last['ip_address'] === '127.0.0.1');

echo "\n";
echo "🎮 Game Presets\n";
$presets = get_all_game_presets();
test("3+ game presets loaded", count($presets) >= 3);
$names = array_column($presets, 'game_name');
test("MLBB preset exists", in_array('Mobile Legends', $names));
test("FF preset exists", in_array('Free Fire', $names));
test("PUBG preset exists", in_array('PUBG Mobile', $names));

echo "\n";
echo "🔐 Password Hash Test\n";
test("password_hash works", !empty(password_hash('test', PASSWORD_BCRYPT)));
test("password_verify works", password_verify('admin123', $hash));

echo "\n";
echo "📊 DB Counts\n";
test("4 tiers", $PDO->query('SELECT COUNT(*) FROM tiers')->fetchColumn() === 4);
test("12+ settings", (int)$PDO->query('SELECT COUNT(*) FROM settings')->fetchColumn() >= 12);
test("3+ game presets", (int)$PDO->query('SELECT COUNT(*) FROM game_presets')->fetchColumn() >= 3);
test("1 admin user", $PDO->query('SELECT COUNT(*) FROM users')->fetchColumn() === 1);
$lic_count = (int)$PDO->query('SELECT COUNT(*) FROM licenses')->fetchColumn();
test("$lic_count licenses created (>=4)", $lic_count >= 4);

echo "\n═══════════════════════════════════════════\n";
echo "📊 Results: {$pass} passed, {$fail} failed\n";
echo "═══════════════════════════════════════════\n";

unlink($db_file);
exit($fail > 0 ? 1 : 0);
