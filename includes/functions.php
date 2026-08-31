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

/* ═══════════════════════════════════════════════════════ */
/* ── MD5 Seal + Token + Feature Flags (NEW) ──          */
/* ═══════════════════════════════════════════════════════ */

/**
 * Generate MD5 seal for client validation
 * Seal = md5(license + device + timestamp + secret)
 */
function generate_seal($license = '', $device = '') {
    $secret = SECRET_KEY;
    $ts = time();
    $raw = $license . $device . $ts . $secret;
    return md5($raw);
}

/**
 * Generate session token per request
 * Format: PREFIX-XXXXXXXX-XXXXXXXX
 */
function generate_token($license = '', $prefix = '') {
    if (empty($prefix)) {
        $prefix = 'SYS';
    }
    $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $prefix), 0, 4));
    $part1 = strtoupper(bin2hex(random_bytes(4)));
    $part2 = strtoupper(bin2hex(random_bytes(4)));
    return $prefix . '-' . $part1 . '-' . $part2;
}

/**
 * Generate random number (timestamp-based)
 */
function generate_rng() {
    return (int) (time() + rand(1000, 9999));
}

/**
 * Build feature flags map (on/off per feature)
 * VIP = all ON, Basic/trial = some OFF
 */
function build_feature_flags($features, $tier = 'standard') {
    /* All known mod features */
    $all_features = array(
        'drone_zoom', 'fly', 'steal', 'esp_hero', 'auto_aim', 'map_hack',
        'wallHack', 'speedHack', 'noCooldown', 'autoWin', 'roomInfo',
        'ESP', 'ITEMS', 'AIM', 'BULLETTRACK', 'FLOATING', 'MEMORY', 'SETTING', 'ANTICRACK',
        'ESP_TELE', 'MAGIC_BULLET', 'RECOIL', 'RUSH', 'SMOKE', 'GYRO',
    );

    $flags = array();
    foreach ($all_features as $f) {
        $flags[$f] = in_array($f, $features) ? 'on' : 'off';
    }

    /* VIP gets everything ON */
    if ($tier === 'vip' || $tier === 'unlimited') {
        foreach ($flags as &$v) { $v = 'on'; }
        unset($v);
    }

    return $flags;
}

/**
 * Format date as DD-Mon-YYYY HH:MM (for binary compatibility)
 * Example: 04-Sep-2026 19:17
 */
function format_date_pretty($date = null) {
    if (!$date) $date = date('Y-m-d H:i:s');
    $ts = is_numeric($date) ? (int)$date : strtotime($date);
    return date('d-M-Y H:i', $ts);
}

/**
 * Format date as DD - Mon - YYYY HH:MM:SS (MLBB style)
 * Example: 03 - Sep - 2030 12:00:00
 */
function format_date_mlbb($date = null) {
    if (!$date) $date = date('Y-m-d H:i:s');
    $ts = is_numeric($date) ? (int)$date : strtotime($date);
    return date('d - M - Y H:i:s', $ts);
}

/**
 * Build game-specific success response
 * Supports: PUBGM, MLBB, Generic
 */
function build_game_response($license_row, $device_id, $game_name = '', $format = 'generic') {
    $key = $license_row['license_key'];
    $tier = $license_row['tier'];
    $expires = $license_row['expires_at'] ?: date('Y-m-d H:i:s', time() + 86400 * 365);
    $features = get_tier_features($tier);
    if (!empty($license_row['custom_features'])) {
        $custom = json_decode($license_row['custom_features'], true);
        if (is_array($custom)) $features = $custom;
    }

    $seal = generate_seal($key, $device_id);
    $token = generate_token($key, get_game_prefix($game_name ?: $tier));
    $rng = generate_rng();
    $flags = build_feature_flags($features, $tier);
    $prefix = get_game_prefix($game_name);
    $now = format_date_pretty();
    $expired = format_date_mlbb($expires);
    $devices_used = count_active_devices($license_row['id']);

    if ($format === 'pubgm') {
        /* ── PUBG Mobile format ── */
        return array(
            'status' => true,
            'data'   => array(
                'servername'  => get_setting('server_name', 'EU Main'),
                'modname'     => ' ',
                'mod_status'  => '',
                'credit'      => 'ONLINE MOD',
                'token'       => md5($key . $device_id . $rng),
                'exdate'      => format_date_pretty($expires),
                'EXP'         => format_date_pretty($expires),
                'ESP'         => $flags['ESP'] ?? 'on',
                'ITEMS'       => $flags['ITEMS'] ?? 'on',
                'AIM'         => $flags['AIM'] ?? 'on',
                'BULLETTRACK' => $flags['BULLETTRACK'] ?? 'off',
                'FLOATING'    => $flags['FLOATING'] ?? 'off',
                'MEMORY'      => $flags['MEMORY'] ?? 'off',
                'SETTING'     => $flags['SETTING'] ?? 'off',
                'ANTICRACK'   => 'on',
                'rng'         => $rng,
            ),
        );

    } elseif ($format === 'mlbb') {
        /* ── MLBB format ── */
        return array(
            'ok'      => true,
            'status'  => true,
            'reason'  => 'success',
            'seal'    => $seal,
            'data'    => array(
                'Datte'     => $now,
                'server'    => array('name' => get_setting('server_name', 'EU Main'), 'code' => strtolower(str_replace(' ', '-', get_setting('server_name', 'EU Main')))),
                'instance'  => get_setting('server_name', 'EU Main'),
                'key'       => array(
                    'expiresAt'   => (int) strtotime($expires) * 1000,
                    'uses'        => 1,
                    'maxUses'     => 0,
                    'maxDevices'  => (int) $license_row['max_devices'],
                    'devicesCount'=> $devices_used,
                ),
                'token'     => $token,
                'rng'       => $rng,
                'tittle'    => strtoupper($prefix ?: 'GAME'),
                'expired'   => $expired,
                'features'  => $flags,
            ),
            'token'   => $token,
            'rng'     => $rng,
            'tittle'  => strtoupper($prefix ?: 'GAME'),
            'expired' => $expired,
            'features'=> $flags,
        );

    } else {
        /* ── Generic format ── */
        return array(
            'ok'     => true,
            'status'=> 'success',
            'message'=> 'connected',
            'seal'   => $seal,
            'server' => array(
                'name' => get_setting('server_name', 'EU Main'),
                'code' => strtolower(str_replace(' ', '-', get_setting('server_name', 'EU Main'))),
            ),
            'key'    => array(
                'expiresAt'   => (int) strtotime($expires) * 1000,
                'uses'        => 1,
                'maxUses'     => 0,
                'maxDevices'  => (int) $license_row['max_devices'],
                'devicesCount'=> $devices_used,
            ),
            'features' => $flags,
            'hookUrl' => '',
            'token'   => $token,
            'rng'     => $rng,
        );
    }
}

/**
 * Build game-specific error response
 */
function build_error_response($reason = 'UNKNOWN', $format = 'generic') {
    $seal = md5(SECRET_KEY . time());

    if ($format === 'pubgm') {
        return array('status' => false, 'reason' => $reason);

    } elseif ($format === 'mlbb') {
        return array(
            'ok'      => false,
            'status'  => false,
            'reason'  => $reason,
            'seal'    => $seal,
            'data'    => array(),
        );

    } else {
        return array(
            'ok'     => false,
            'status'=> false,
            'reason' => $reason,
            'error'  => $reason,
            'message'=> $reason,
            'seal'   => $seal,
            'data'   => array(),
        );
    }
}

/**
 * Map internal error codes to user-friendly reasons
 */
function get_error_reason($error_code) {
    $map = array(
        'INVALID_LICENSE' => 'MEMBER KEY NOT REGISTERED',
        'EXPIRED'         => 'License expired: ' . date('d-M-Y H:i:s'),
        'BANNED'          => 'Key banned',
        'INACTIVE'        => 'Key inactive',
        'DEVICE_LIMIT'    => 'HWID tidak cocok',
        'MAINTENANCE'     => 'Server is offline',
        'RATE_LIMIT'      => 'Rate limit exceeded',
        'BAD_REQUEST'     => 'USER OR GAME NOT REGISTERED',
    );
    return isset($map[$error_code]) ? $map[$error_code] : 'UNKNOWN ERROR';
}

/* ═══════════════════════════════════════════════════════ */
/* ── Core Connect (unchanged) ──                         */
/* ═══════════════════════════════════════════════════════ */

function connect_license($key, $device_id, $meta = array()) {
    $db = db();

    $maint = get_setting('maintenance_mode', '0');
    if ($maint === '1') {
        return array('status' => 'error', 'error_code' => 'MAINTENANCE', 'message' => 'Server is under maintenance');
    }

    $rl = get_setting('api_rate_limit', '60');
    if (!rate_limit_check('connect:' . client_ip(), (int)$rl, 60)) {
        return array('status' => 'error', 'error_code' => 'RATE_LIMIT', 'message' => 'Rate limit exceeded. Try again later.');
    }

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

    $license_id = (int) $row['id'];
    $max_devices = (int) $row['max_devices'];

    $stmt = $db->prepare('SELECT id FROM devices WHERE license_id = ? AND device_id = ?');
    $stmt->execute(array($license_id, $device_id));
    $existing = $stmt->fetch();

    if ($existing) {
        $stmt = $db->prepare('UPDATE devices SET last_seen = NOW(), is_active = 1, ip_address = ? WHERE id = ?');
        $stmt->execute(array(client_ip(), $existing['id']));
    } else {
        $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM devices WHERE license_id = ? AND is_active = 1');
        $stmt->execute(array($license_id));
        $count = (int) $stmt->fetch()['cnt'];

        if ($count >= $max_devices) {
            return array('status' => 'error', 'error_code' => 'DEVICE_LIMIT', 'message' => 'Device limit reached (' . $max_devices . ' max)');
        }

        $stmt = $db->prepare('INSERT INTO devices (license_id, device_id, device_name, ip_address, last_seen) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute(array($license_id, $device_id, $meta['device_name'] ?? null, client_ip()));
    }

    $stmt = $db->prepare('UPDATE licenses SET last_used = NOW() WHERE id = ?');
    $stmt->execute(array($license_id));

    $features = get_tier_features($row['tier']);
    if (!empty($row['custom_features'])) {
        $custom = json_decode($row['custom_features'], true);
        if (is_array($custom)) { $features = $custom; }
    }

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

/* ── Rate Limit ── */
function rate_limit_check($bucket, $limit, $window_seconds) {
    $now = time();
    if (!isset($_SESSION['rate_limit'][$bucket])) {
        $_SESSION['rate_limit'][$bucket] = array();
    }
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

    $seal = $vars['seal'] ?? generate_seal($vars['license'] ?? '', $vars['device_id'] ?? '');
    $token = $vars['token'] ?? generate_token($vars['license'] ?? '', 'SYS');
    $rng = $vars['rng'] ?? generate_rng();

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
        /* NEW: seal + token + rng */
        '{seal}'            => $seal,
        '{token}'           => $token,
        '{rng}'             => (string) $rng,
        '{expire_date}'     => format_date_pretty($vars['expires_at'] ?? null),
        '{expire_date_mlbb}'=> format_date_mlbb($vars['expires_at'] ?? null),
        '{server_name}'     => get_setting('server_name', 'EU Main'),
        '{now_date}'        => format_date_pretty(),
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
