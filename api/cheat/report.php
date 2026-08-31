<?php
/* © 2026 Panxcz & Freebuff — Cheat Tool Usage Report API */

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

$license_key = trim($body['license'] ?? $_SERVER['HTTP_X_LICENSE_KEY'] ?? '');
$device_id = trim($body['device'] ?? $body['device_id'] ?? '');
$game_name = trim($body['game'] ?? $body['game_name'] ?? '');
$tool_name = trim($body['tool'] ?? $body['tool_name'] ?? '');

if (empty($license_key)) {
    api_json(array('status' => 'error', 'error_code' => 'BAD_REQUEST', 'message' => 'license required'), 400);
}

$license = find_license($license_key);
if (!$license) {
    api_json(array('status' => 'error', 'error_code' => 'INVALID_LICENSE', 'message' => 'License not found'), 404);
}

log_activity(null, 'cheat_report', $license_key, json_encode(array(
    'game'   => $game_name,
    'tool'   => $tool_name,
    'device' => $device_id,
)));

api_json(array(
    'status'  => 'success',
    'message' => 'Report received',
));
