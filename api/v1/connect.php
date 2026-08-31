<?php
/* © 2026 Panxcz & Freebuff — Legacy v1 Connect API */

require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

/* v1 compat: accept both GET and POST */
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = array();

$license_key = trim($body['license'] ?? $_GET['license'] ?? $_SERVER['HTTP_X_LICENSE_KEY'] ?? '');
$device_id = trim($body['device'] ?? $_GET['device'] ?? '');

if (empty($license_key)) {
    api_json(array('status' => 'error', 'error_code' => 'BAD_REQUEST', 'message' => 'license required'), 400);
}
if (empty($device_id)) {
    $device_id = 'v1-' . client_ip();
}

$result = connect_license($license_key, $device_id);

if ($result['status'] === 'error') {
    api_json($result, 401);
}

/* v1 legacy format */
$result['api_version'] = 'v1';
api_json($result, 200);
