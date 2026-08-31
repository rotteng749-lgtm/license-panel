<?php
/* © 2026 Panxcz & Freebuff */

require_once __DIR__ . '/db.php';

/* ── License Key ── */
define('KEY_CHARSET', 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789');

/* Game prefix map for auto-detection */
function get_game_prefix($game_name) {
    $map = array(
        'Mobile Legends' => 'ML',
        'Free Fire'      => 'FF',
        'Free Fire MAX'  => 'FFM',
        'PUBG Mobile'    => 'PUBG',
        'PUBG Mobile KR' => 'PUBGKR',
        'Call of Duty Mobile' => 'CODM',
        'Genshin Impact' => 'GENSHIN',
        'Blood Strike'   => 'BS',
        'Brawl Stars'    => 'BS',
        'Standoff 2'     => 'SO2',
        'Honor of Kings' => 'HOK',
        'Apex Legends Mobile' => 'APEX',
        'Arena of Valor' => 'AOV',
    );
    return isset($map[$game_name]) ? $map[$game_name] : strtoupper(preg_replace('/[^A-Za-z]/', '', $game_name));
}

/**
 * Generate license key
 * Format: PREFIX-XXXXXX (short + clean)
 * Examples: ML-A3B4C5, FF-X7Y8Z2, PANXCZ-K9M2N4
 */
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

/**
 * Validate license key format
 * Accepts: PREFIX-XXXXXX or XXXXXX (6-20 chars total)
 */
function validate_license_format($key) {
    return (bool) preg_match('/^[A-Z2-9]{1,20}-[A-Z2-9]{6}$/', $key) || preg_match('/^[A-Z2-9]{6}$/', $key);
}

function find_license($key) {
    $db = db();
    $stmt = $db->prepare('SELECT l.*, GROUP_CONCAT(d.device_id) AS bound_devices FROM licenses l LEFT JOIN devices d ON d.license_id = l.id WHERE l.license_key = ? GROUP BY l.id');
    $stmt->execute(array($key));
    return $stmt->fetch();
}

function is_license_expired_row($row) {
    if (empty($row['expires_at'])) return false;
    return strtotime($row['expires_at']) < time();
}

function connect_license($key, $device_id, $meta = array()) {
    $db = db();

    // Check maintenance
    $maint = get_setting('maintenance_mode', '0');
    if ($maint === '1') {
        return array('status' => 'error', 'error_code' => 'MAINTENANCE', 'message' => 'Server is under maintenance');
    }

    // Rate limit
    $rl = get_setting('api_rate_limit', '60');
    if (!rate_limit_check('connect:' . client_ip(), (int)$rl, 60)) {
        return array('status' => 'error', 'error_code' => 'RATE_LIMIT', 'message' => 'Rate limit exceeded. Try again later.');
    }

    // Validate format
    if (!validate_license_format($key)) {
        return array('status' => 'error', 'error_code' => 'INVALID_LICENSE', 'message' => 'Invalid license key format');
    }

    $row = find_license($key);

    if (!$row) {
        return array('status' => 'error', 'error_code' => 'INVALID_LICENSE', 'message' => 'License key not found');
    }
    if ($row['is_banned']) {
        return array('status' => 'error', 'error_code' => 'BANNED', 'message' => 'This license has been banned' . ($row['ban_reason'] ? ': ' . $row['ban_reason'] : ''));
    }
    if (!$row['is_active']) {
        return array('status' => 'error', 'error_code' => 'INACTIVE', 'message' => 'This license is inactive');
    }
    if (is_license_expired_row($row)) {
        return array('status' => 'error', 'error_code' => 'EXPIRED', 'message' => 'This license has expired');
    }

    // Device binding
    $license_id = (int) $row['id'];
    $max_devices = (int) $row['max_devices'];

    // Check if device already bound
    $stmt = $db->prepare('SELECT id FROM devices WHERE license_id = ? AND device_id = ?');
    $stmt->execute(array($license_id, $device_id));
    $existing = $stmt->fetch();

    if ($existing) {
        // Already bound — update last_seen
        $stmt = $db->prepare('UPDATE devices SET last_seen = NOW(), is_active = 1, ip_address = ? WHERE id = ?');
        $stmt->execute(array(client_ip(), $existing['id']));
    } else {
        // Check device limit
        $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM devices WHERE license_id = ? AND is_active = 1');
        $stmt->execute(array($license_id));
        $count = (int) $stmt->fetch()['cnt'];

        if ($count >= $max_devices) {
            return array('status' => 'error', 'error_code' => 'DEVICE_LIMIT', 'message' => 'Device limit reached (' . $max_devices . ' max)');
        }

        // Bind new device
        $stmt = $db->prepare('INSERT INTO devices (license_id, device_id, device_name, ip_address, last_seen) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute(array($license_id, $device_id, $meta['device_name'] ?? null, client_ip()));
    }

    // Update license last_used
    $stmt = $db->prepare('UPDATE licenses SET last_used = NOW() WHERE id = ?');
    $stmt->execute(array($license_id));

    // Get features from tier
    $features = get_tier_features($row['tier']);

    // Custom features override
    if (!empty($row['custom_features'])) {
        $custom = json_decode($row['custom_features'], true);
        if (is_array($custom)) {
            $features = $custom;
        }
    }

    // Count active devices
    $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM devices WHERE license_id = ? AND is_active = 1');
    $stmt->execute(array($license_id));
    $devices_used = (int) $stmt->fetch()['cnt'];

    log_activity(null, 'connect', $row['license_key'], 'Device: ' . $device_id);

    return array(
        'status'       => 'success',
        'message'      => 'OK',
        'license'      => $row['license_key'],
        'tier'         => $row['tier'],
        'expires_at'   => $row['expires_at'] ? $row['expires_at'] : 'never',
        'features'     => $features,
        'max_devices'  => $max_devices,
        'devices_used' => $devices_used,
        'server_time'  => date('c'),
    );
}

function register_or_touch_device($license_id, $device_id, $meta = array()) {
    $db = db();
    $stmt = $db->prepare('SELECT id FROM devices WHERE license_id = ? AND device_id = ?');
    $stmt->execute(array($license_id, $device_id));
    $existing = $stmt->fetch();
    if ($existing) {
        $stmt = $db->prepare('UPDATE devices SET last_seen = NOW(), ip_address = ?, device_name = COALESCE(?, device_name) WHERE id = ?');
        $stmt->execute(array(client_ip(), $meta['device_name'] ?? null, $existing['id']));
    } else {
        $stmt = $db->prepare('INSERT INTO devices (license_id, device_id, device_name, ip_address, last_seen) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute(array($license_id, $device_id, $meta['device_name'] ?? null, client_ip()));
    }
}

function count_active_devices($license_id) {
    $db = db();
    $stmt = $db->prepare('SELECT COUNT(*) FROM devices WHERE license_id = ? AND is_active = 1');
    $stmt->execute(array($license_id));
    return (int) $stmt->fetchColumn();
}

function ban_license($id, $reason) {
    $db = db();
    $stmt = $db->prepare('UPDATE licenses SET is_banned = 1, ban_reason = ? WHERE id = ?');
    $stmt->execute(array($reason, $id));
}

/* ── Settings ── */
function get_setting($key, $default = null) {
    $db = db();
    $stmt = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute(array($key));
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function set_setting($key, $value) {
    $db = db();
    $stmt = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute(array($key, $value));
}

/* ── Tiers ── */
function get_tier_features($tier_key) {
    $db = db();
    $stmt = $db->prepare('SELECT features_json FROM tiers WHERE tier_key = ?');
    $stmt->execute(array($tier_key));
    $row = $stmt->fetch();
    if ($row && !empty($row['features_json'])) {
        $decoded = json_decode($row['features_json'], true);
        return is_array($decoded) ? $decoded : array($row['features_json']);
    }
    return array('basic');
}

/* ── Activity Log ── */
function log_activity($user_id, $action, $target = null, $details = null) {
    $db = db();
    $stmt = $db->prepare('INSERT INTO activity_logs (user_id, action, target, details, ip_address) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute(array($user_id, $action, $target, $details, client_ip()));
}

/* ── CSRF ── */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/* ── Sanitize ── */
function sanitize_string($s, $max_len = 255) {
    $s = trim($s);
    $s = mb_substr($s, 0, $max_len, 'UTF-8');
    return $s;
}

/* ── API Response ── */
function api_json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/* ── Client IP ── */
function client_ip() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        return $_SERVER['HTTP_X_REAL_IP'];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* ── Rate Limit (session-based) ── */
function rate_limit_check($bucket, $limit, $window_seconds) {
    $now = time();
    if (!isset($_SESSION['rate_limit'][$bucket])) {
        $_SESSION['rate_limit'][$bucket] = array();
    }
    // Clean old entries
    $_SESSION['rate_limit'][$bucket] = array_filter($_SESSION['rate_limit'][$bucket], function ($t) use ($now, $window_seconds) {
        return ($now - $t) < $window_seconds;
    });
    if (count($_SESSION['rate_limit'][$bucket]) >= $limit) {
        return false;
    }
    $_SESSION['rate_limit'][$bucket][] = $now;
    return true;
}

/* ── Template Renderer ── */
function render_template($body, $vars = array()) {
    $latest_ver = '1.0.0';
    try { $latest_ver = get_setting('site_version', '1.0.0'); } catch (Exception $e) { /* no db */ }
    $placeholders = array(
        '{server_time}'     => date('c'),
        '{tier}'            => $vars['tier'] ?? '',
        '{expires_at}'      => $vars['expires_at'] ?? '',
        '{license}'         => $vars['license'] ?? '',
        '{device_id}'       => $vars['device_id'] ?? '',
        '{features_json}'   => isset($vars['features_json']) ? (is_string($vars['features_json']) ? $vars['features_json'] : json_encode($vars['features_json'])) : '[]',
        '{username}'        => $vars['username'] ?? '',
        '{game_package}'    => $vars['game_package'] ?? '',
        '{game_name}'       => $vars['game_name'] ?? '',
        '{tool_name}'       => $vars['tool_name'] ?? '',
        '{force_update}'    => $vars['force_update'] ?? 'false',
        '{latest_version}'  => $vars['latest_version'] ?? $latest_ver,
        '{min_version}'     => $vars['min_version'] ?? '1.0.0',
        '{download_url}'    => $vars['download_url'] ?? '',
        '{message}'         => $vars['message'] ?? '',
        '{expire_at}'       => $vars['expires_at'] ?? '',
        '{config_url}'      => $vars['config_url'] ?? '',
        '{readme_url}'      => $vars['readme_url'] ?? '',
        '{vip_status}'      => $vars['vip_status'] ?? '0',
        '{custom_data}'     => $vars['custom_data'] ?? '{}',
        '{max_devices}'     => $vars['max_devices'] ?? '1',
        '{devices_used}'    => $vars['devices_used'] ?? '0',
        '{devices_remaining}' => $vars['devices_remaining'] ?? '0',
    );
    return str_replace(array_keys($placeholders), array_values($placeholders), $body);
}

/* ── Auth Helpers ── */
function require_login() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    $allowed = array('admin');
    if ($role === 'editor') {
        $allowed[] = 'editor';
    }
    if (!in_array($_SESSION['user_role'] ?? '', $allowed, true)) {
        http_response_code(403);
        exit('Access denied');
    }
}

/* ── CSV Export ── */
function export_csv($filename, $rows) {
    if (empty($rows)) {
        exit('No data');
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, array_keys($rows[0]));
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

/* ── Permission Helpers ── */
function can_edit() {
    return in_array($_SESSION['user_role'] ?? '', array('admin', 'editor'), true);
}

function is_admin() {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

/* ── Game Presets ── */
function get_all_game_presets() {
    $db = db();
    $stmt = $db->query('SELECT * FROM game_presets ORDER BY game_name');
    return $stmt->fetchAll();
}

/* ── Cheat Features ── */
function get_cheat_feature_categories() {
    return array(
        'combat'     => array('aimbot', 'silent_aim', 'headshot', 'no_recoil', 'magic_bullets', 'rapid_fire', 'no_spread'),
        'visual'     => array('esp', 'wallhack', 'chams', 'skeleton_esp', 'box_esp', 'distance_esp', 'health_esp', 'name_esp', 'weapon_esp', 'radar', 'drone_view', 'antenna', 'crosshair', 'night_mode', 'xray'),
        'movement'   => array('speed_hack', 'fly_hack', 'teleport', 'no_clip', 'super_jump', 'instant_stop'),
        'utility'    => array('auto_loot', 'auto_heal', 'auto_headshot', 'no_cd', 'infinite_ammo', 'unlimited_health', 'god_mode', 'one_hit_kill', 'anti_knockback'),
        'protection' => array('anti_ban', 'anti_report', 'hide_screen_record', 'hide_root', 'hide_magisk', 'spoofer', 'device_spoofer', 'hwid_spoofer'),
        'misc'       => array('bypass_anti_cheat', 'lobby_finder', 'room_info', 'retribution', 'skin_unlock', 'all_heroes', 'all_characters'),
        'vip'        => array('priority_support', 'auto_update', 'cloud_config', 'encrypted_channel', 'private_server'),
    );
}
