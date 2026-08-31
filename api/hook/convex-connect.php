<?php
/* © 2026 Panxcz & Freebuff — Hook Tool Convex Connect */

require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_json(array('status' => 'error', 'error_code' => 'METHOD_NOT_ALLOWED', 'message' => 'POST required'), 405);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = array();

$license_key = trim($body['license'] ?? $body['license_key'] ?? $_SERVER['HTTP_X_LICENSE_KEY'] ?? '');
$device_id = trim($body['device'] ?? $body['device_id'] ?? '');

if (empty($license_key)) {
    api_json(array('status' => 'error', 'error_code' => 'BAD_REQUEST', 'message' => 'License key required'), 400);
}
if (empty($device_id)) {
    $device_id = 'convex-' . client_ip();
}

$result = connect_license($license_key, $device_id);

if ($result['status'] === 'error') {
    $code = in_array($result['error_code'] ?? '', array('INVALID_LICENSE', 'EXPIRED', 'BANNED', 'INACTIVE', 'DEVICE_LIMIT')) ? 401 : 500;
    api_json($result, $code);
}

/* Additional convex-specific fields */
$result['convex'] = true;
$result['platform'] = 'convex';

api_json($result, 200);
