<?php
/* ═══════════════════════════════════════════════════════
   Connect — General Connect Endpoint (putramode.store style)
   POST: license=XXX&device=XXX
   ═══════════════════════════════════════════════════════ */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

/* ── Accept any method ── */
$license = null;
$device  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $license = $_POST['license'] ?? $body['license'] ?? $body['user_key'] ?? null;
    $device  = $_POST['device']  ?? $body['device']  ?? $body['serial']  ?? null;
}

if (!$license) {
    $license = $_GET['license'] ?? $_GET['user_key'] ?? null;
    $device  = $_GET['device']  ?? $_GET['serial']   ?? null;
}

if (empty($license)) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(400);
    echo json_encode(array(
        'ok'      => false,
        'status'  => false,
        'reason'  => 'Missing license parameter',
        'error'   => 'Missing license parameter',
        'message' => 'Missing license parameter',
        'seal'    => '',
        'data'    => array()
    ));
    exit;
}

/* ── Connect ── */
$result = connect_license($license, $device ?: 'web-' . client_ip());

if ($result['status'] === 'error') {
    $reason = get_error_reason($result['error_code']);
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(build_error_response($reason, 'generic'), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Get license row ── */
$license_row = find_license($license);
if (!$license_row) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(build_error_response('MEMBER KEY NOT REGISTERED', 'generic'), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Build response ── */
$response = build_game_response($license_row, $device ?: 'web-' . client_ip(), $license_row['game_name'] ?? '', 'generic');

header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
