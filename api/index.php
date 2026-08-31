<?php
/* © 2026 Panxcz & Freebuff — API Router */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Get the requested path ── */
$path = $_GET['path'] ?? '';
if (empty($path)) {
    /* Try to extract from REQUEST_URI */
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

/* ── Check if it's a built-in API file (skip router) ── */
$builtins = array('/connect.php', '/config.php', '/device-report.php', '/version.php', '/health.php',
    '/hook/config.php', '/hook/device-report.php', '/hook/version.php', '/hook/convex-connect.php',
    '/v1/connect.php', '/game/presets.php', '/cheat/report.php', '/cheat/features.php');

/* Check if path maps to an existing PHP file */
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

/* ── Custom Endpoint Lookup ── */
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

/* ── Auth ── */
$auth_vars = array();

if ($endpoint['auth_mode'] === 'license') {
    $license_key = null;
    $device_id = null;

    /* Try headers first */
    $license_key = $_SERVER['HTTP_X_LICENSE_KEY'] ?? null;
    $device_id = $_SERVER['HTTP_X_DEVICE_ID'] ?? null;

    /* Then try JSON body */
    if (!$license_key) {
        $body = json_decode(file_get_contents('php://input'), true);
        if (is_array($body)) {
            $license_key = $body['license'] ?? $body['license_key'] ?? null;
            $device_id = $body['device'] ?? $body['device_id'] ?? null;
        }
    }

    /* Then try query params */
    if (!$license_key) {
        $license_key = $_GET['license'] ?? $_GET['license_key'] ?? null;
    }

    if (!$license_key) {
        api_json(array('status' => 'error', 'error_code' => 'UNAUTHORIZED', 'message' => 'License key required'), 401);
    }

    /* Connect/license validation */
    $result = connect_license($license_key, $device_id ?: 'web-' . client_ip());
    if ($result['status'] === 'error') {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    $auth_vars = $result;
    $auth_vars['vip_status'] = in_array($result['tier'], array('vip', 'unlimited')) ? '1' : '0';
    $auth_vars['username'] = $result['license'] ?? '';
    $auth_vars['custom_data'] = '{}';

} elseif ($endpoint['auth_mode'] === 'admin') {
    if (empty($_SESSION['user_id'])) {
        api_json(array('status' => 'error', 'error_code' => 'UNAUTHORIZED', 'message' => 'Admin login required'), 401);
    }
    $auth_vars['username'] = $_SESSION['username'] ?? '';
}

/* ── Render response with placeholders ── */
$response = render_template($endpoint['response_body'], $auth_vars);

/* ── Increment hit count ── */
$stmt = $db->prepare('UPDATE endpoints SET hit_count = hit_count + 1, last_hit = NOW() WHERE id = ?');
$stmt->execute(array($endpoint['id']));

/* ── Return response ── */
http_response_code((int) $endpoint['status_code']);
if ($endpoint['response_type'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
} else {
    header('Content-Type: text/plain; charset=utf-8');
}
echo $response;
exit;
