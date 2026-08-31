<?php
/* © 2026 Panxcz & Freebuff — API Router (with game format support) */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Get the requested path ── */
$path = $_GET['path'] ?? '';
if (empty($path)) {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $base = dirname($_SERVER['SCRIPT_NAME']);
    if (strpos($uri, $base) === 0) {
        $path = substr($uri, strlen($base));
    }
    if (empty($path) || $path === '/') {
        $path = '/';
    }
}
$path = '/' . ltrim($path, '/');

/* ── Check if it's a built-in API file ── */
$builtins = array('/connect.php', '/config.php', '/device-report.php', '/version.php', '/health.php', '/upload.php',
    '/hook/config.php', '/hook/device-report.php', '/hook/version.php', '/hook/convex-connect.php',
    '/v1/connect.php', '/game/presets.php', '/cheat/report.php', '/cheat/features.php');

$scriptDir = __DIR__;
foreach ($builtins as $b) {
    if ($path === $b || $path === preg_replace('#^/api#', '', $b)) {
        $file = $scriptDir . $b;
        if (file_exists($file)) {
            require $file;
            exit;
        }
    }
}

/* ═══════════════════════════════════════════════════════ */
/* ── Custom Endpoint with Game Format Support ──         */
/* ═══════════════════════════════════════════════════════ */

$db = db();

$stmt = $db->prepare('SELECT * FROM endpoints WHERE path = ? AND is_active = 1');
$stmt->execute(array($path));
$endpoint = $stmt->fetch();

if (!$endpoint) {
    api_json(array('status' => 'error', 'error_code' => 'NOT_FOUND', 'message' => 'Endpoint not found: ' . $path), 404);
}

/* ── Method check ── */
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($endpoint['method'] !== $method) {
    api_json(array('status' => 'error', 'error_code' => 'METHOD_NOT_ALLOWED', 'message' => 'Method not allowed. Expected: ' . $endpoint['method']), 405);
}

/* ── Auth + License Validation ── */
$auth_vars = array();
$license_row = null;

if ($endpoint['auth_mode'] === 'license') {
    /* Try multiple input methods */
    $license_key = $_SERVER['HTTP_X_LICENSE_KEY'] ?? null;
    $device_id = $_SERVER['HTTP_X_DEVICE_ID'] ?? null;

    if (!$license_key) {
        $body = json_decode(file_get_contents('php://input'), true);
        if (is_array($body)) {
            $license_key = $body['license'] ?? $body['license_key'] ?? $body['user_key'] ?? null;
            $device_id = $body['device'] ?? $body['device_id'] ?? $body['serial'] ?? null;
        }
    }

    /* Also try form-encoded POST (like game tools send) */
    if (!$license_key && $method === 'POST') {
        $license_key = $_POST['license'] ?? $_POST['user_key'] ?? $_POST['key'] ?? null;
        $device_id = $_POST['device'] ?? $_POST['serial'] ?? $_POST['device_id'] ?? null;
    }

    /* Also try query params */
    if (!$license_key) {
        $license_key = $_GET['license'] ?? $_GET['user_key'] ?? $_GET['key'] ?? null;
    }

    if (!$license_key) {
        api_json(array('status' => 'error', 'error_code' => 'UNAUTHORIZED', 'message' => 'License key required'), 401);
    }

    /* Connect/license validation */
    $result = connect_license($license_key, $device_id ?: 'web-' . client_ip());
    if ($result['status'] === 'error') {
        $reason = get_error_reason($result['error_code']);
        $format = $_GET['format'] ?? $_POST['format'] ?? 'generic';
        api_json(build_error_response($reason, $format), 401);
    }

    /* Get full license row for game response */
    $license_row = find_license($license_key);

    $auth_vars = $result;
    $auth_vars['vip_status'] = in_array($result['tier'], array('vip', 'unlimited')) ? '1' : '0';
    $auth_vars['username'] = $result['license'] ?? '';
    $auth_vars['custom_data'] = '{}';
    $auth_vars['seal'] = generate_seal($license_key, $device_id ?: '');
    $auth_vars['token'] = generate_token($license_key, $license_row ? get_game_prefix($license_row['game_name'] ?? '') : 'SYS');
    $auth_vars['rng'] = (string) generate_rng();
    $auth_vars['expire_date'] = format_date_pretty($result['expires_at'] !== 'never' ? $result['expires_at'] : null);
    $auth_vars['expire_date_mlbb'] = format_date_mlbb($result['expires_at'] !== 'never' ? $result['expires_at'] : null);
    $auth_vars['server_name'] = get_setting('server_name', 'EU Main');

    /* Build feature flags */
    $features = $result['features'] ?? array();
    $auth_vars['features_json'] = json_encode(build_feature_flags($features, $result['tier'] ?? 'standard'));

} elseif ($endpoint['auth_mode'] === 'admin') {
    if (empty($_SESSION['user_id'])) {
        api_json(array('status' => 'error', 'error_code' => 'UNAUTHORIZED', 'message' => 'Admin login required'), 401);
    }
    $auth_vars['username'] = $_SESSION['username'] ?? '';
}

/* ── Check for game format override ── */
$format = $_GET['format'] ?? $_POST['format'] ?? null;

/* Auto-detect format from endpoint name or game */
if (!$format && $license_row) {
    $ep_name = strtolower($endpoint['name']);
    $game = strtolower($license_row['game_name'] ?? '');

    if (strpos($ep_name, 'pubg') !== false || strpos($game, 'pubg') !== false) {
        $format = 'pubgm';
    } elseif (strpos($ep_name, 'mlbb') !== false || strpos($ep_name, 'ml') !== false || strpos($game, 'mobile legends') !== false) {
        $format = 'mlbb';
    } else {
        $format = 'generic';
    }
}
if (!$format) $format = 'generic';

/* ── Build game-specific response if auth_mode=license ── */
if ($endpoint['auth_mode'] === 'license' && $license_row && $result['status'] === 'success') {
    $response = build_game_response($license_row, $device_id ?: 'web-' . client_ip(), $license_row['game_name'] ?? '', $format);

    /* Increment hit count */
    $stmt = $db->prepare('UPDATE endpoints SET hit_count = hit_count + 1, last_hit = NOW() WHERE id = ?');
    $stmt->execute(array($endpoint['id']));

    http_response_code((int) $endpoint['status_code']);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/* ── Standard template rendering for non-license or custom endpoints ── */
$response = render_template($endpoint['response_body'], $auth_vars);

$stmt = $db->prepare('UPDATE endpoints SET hit_count = hit_count + 1, last_hit = NOW() WHERE id = ?');
$stmt->execute(array($endpoint['id']));

http_response_code((int) $endpoint['status_code']);
if ($endpoint['response_type'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
} else {
    header('Content-Type: text/plain; charset=utf-8');
}
echo $response;
exit;
