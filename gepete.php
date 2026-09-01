<?php
/* ═══════════════════════════════════════════════════════
   Gepete.php — Game Auth Endpoint (putramode.store style)
   POST: license=XXX&device=XXX
   GET:  ?license=XXX&device=XXX
   ═══════════════════════════════════════════════════════ */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Accept any method ── */
$license = null;
$device  = null;
$game    = null;

/* Try POST form */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $license = $_POST['license'] ?? $body['license'] ?? $body['user_key'] ?? $body['key'] ?? null;
    $device  = $_POST['device']  ?? $body['device']  ?? $body['serial']  ?? $body['device_id'] ?? null;
    $game    = $_POST['game']    ?? $body['game']     ?? null;
}

/* Try GET */
if (!$license) {
    $license = $_GET['license'] ?? $_GET['user_key'] ?? $_GET['key'] ?? null;
    $device  = $_GET['device']  ?? $_GET['serial']   ?? $_GET['device_id'] ?? null;
    $game    = $_GET['game']    ?? null;
}

if (empty($license)) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(404);
    echo json_encode(array(
        'message'   => 'Invalid parameters',
        'error'     => 'Not Found',
        'statusCode'=> 404
    ));
    exit;
}

/* ── Auto-detect format ── */
$format = 'generic';
if ($game) {
    $g = strtolower($game);
    if (strpos($g, 'pubg') !== false) {
        $format = 'pubgm';
    } elseif (strpos($g, 'ml') !== false || strpos($g, 'mobile legend') !== false) {
        $format = 'mlbb';
    }
}
if ($format === 'generic') {
    $prefix = strtoupper(substr($license, 0, strpos($license, '-') ?: strlen($license)));
    $prefix_map = array(
        'PUBG' => 'pubgm', 'PUBGKR' => 'pubgm',
        'ML' => 'mlbb', 'MLBB' => 'mlbb',
    );
    if (isset($prefix_map[$prefix])) {
        $format = $prefix_map[$prefix];
    }
}

/* ── Connect ── */
$result = connect_license($license, $device ?: 'web-' . client_ip());

if ($result['status'] === 'error') {
    $reason = get_error_reason($result['error_code']);
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(build_error_response($reason, $format), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Get license row ── */
$license_row = find_license($license);
if (!$license_row) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(build_error_response('MEMBER KEY NOT REGISTERED', $format), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Build response ── */
$response = build_game_response($license_row, $device ?: 'web-' . client_ip(), $license_row['game_name'] ?? '', $format);

header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
