<?php
/* © 2026 Panxcz & Freebuff — Built-in Device Report API */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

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

if (empty($license_key) || empty($device_id)) {
    api_json(array('status' => 'error', 'error_code' => 'BAD_REQUEST', 'message' => 'license and device required'), 400);
}

$license = find_license($license_key);
if (!$license) {
    api_json(array('status' => 'error', 'error_code' => 'INVALID_LICENSE', 'message' => 'License not found'), 404);
}

register_or_touch_device($license['id'], $device_id, array(
    'device_name' => $body['device_name'] ?? null,
));

$max = (int) $license['max_devices'];
$used = count_active_devices($license['id']);
$remaining = max(0, $max - $used);

api_json(array(
    'status'           => 'success',
    'message'          => 'Device registered',
    'device_id'        => $device_id,
    'devices_remaining' => (string) $remaining,
    'max_devices'      => (string) $max,
));
