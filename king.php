<?php
/* ═══════════════════════════════════════════════════════
   King.php — Game Auth Endpoint (putramode.store style)
   POST: user_key=XXX&serial=XXX
   ═══════════════════════════════════════════════════════ */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Only accept POST ── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(400);
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Invalid parameters',
        'code'   => 400
    ));
    exit;
}

/* ── Accept form-encoded OR JSON ── */
$body = json_decode(file_get_contents('php://input'), true);
$user_key  = $_POST['user_key']  ?? $body['user_key']  ?? $body['license'] ?? $body['key']  ?? null;
$serial    = $_POST['serial']    ?? $body['serial']     ?? $body['device']  ?? $body['device_id'] ?? null;
$game      = $_POST['game']      ?? $body['game']       ?? null;

if (empty($user_key)) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(400);
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Invalid parameters',
        'code'   => 400
    ));
    exit;
}

/* ── Auto-detect format from game param ── */
$format = 'generic';
if ($game) {
    $g = strtolower($game);
    if (strpos($g, 'pubg') !== false) {
        $format = 'pubgm';
    } elseif (strpos($g, 'ml') !== false || strpos($g, 'mobile legend') !== false) {
        $format = 'mlbb';
    }
}

/* ── Auto-detect format from key prefix ── */
if ($format === 'generic') {
    $prefix = strtoupper(substr($user_key, 0, strpos($user_key, '-') ?: strlen($user_key)));
    $prefix_map = array(
        'PUBG' => 'pubgm', 'PUBGKR' => 'pubgm',
        'ML' => 'mlbb', 'MLBB' => 'mlbb',
        'FF' => 'generic', 'FFM' => 'generic', 'CODM' => 'generic',
    );
    if (isset($prefix_map[$prefix])) {
        $format = $prefix_map[$prefix];
    }
}

/* ── Connect license ── */
$result = connect_license($user_key, $serial ?: 'web-' . client_ip());

if ($result['status'] === 'error') {
    $reason = get_error_reason($result['error_code']);
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(build_error_response($reason, $format), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Get license row ── */
$license_row = find_license($user_key);
if (!$license_row) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(build_error_response('MEMBER KEY NOT REGISTERED', $format), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Build game response ── */
$response = build_game_response($license_row, $serial ?: 'web-' . client_ip(), $license_row['game_name'] ?? '', $format);

header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
