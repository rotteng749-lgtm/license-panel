<?php
/* © 2026 Panxcz & Freebuff — Built-in License Connect API */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_json(array('status' => 'error', 'error_code' => 'METHOD_NOT_ALLOWED', 'message' => 'POST required'), 405);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = array();
}

$license_key = trim($body['license'] ?? $body['license_key'] ?? $_SERVER['HTTP_X_LICENSE_KEY'] ?? '');
$device_id = trim($body['device'] ?? $body['device_id'] ?? $_SERVER['HTTP_X_DEVICE_ID'] ?? '');

if (empty($license_key)) {
    api_json(array('status' => 'error', 'error_code' => 'BAD_REQUEST', 'message' => 'License key is required'), 400);
}
if (empty($device_id)) {
    $device_id = 'web-' . client_ip();
}

$result = connect_license($license_key, $device_id, array(
    'device_name' => $body['device_name'] ?? null,
));

if ($result['status'] === 'error') {
    $code = 401;
    if ($result['error_code'] === 'MAINTENANCE') $code = 503;
    if ($result['error_code'] === 'RATE_LIMIT') $code = 429;
    api_json($result, $code);
}

api_json($result, 200);
