<?php
/* © 2026 Panxcz & Freebuff — Game Presets API */

require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$db = db();

$game_filter = $_GET['game'] ?? '';
if ($game_filter) {
    $stmt = $db->prepare('SELECT * FROM game_presets WHERE game_name = ? AND is_active = 1');
    $stmt->execute(array($game_filter));
} else {
    $stmt = $db->query('SELECT * FROM game_presets WHERE is_active = 1 ORDER BY game_name');
}

$presets = $stmt->fetchAll();

/* Convert config_json to array */
foreach ($presets as &$p) {
    $p['config'] = json_decode($p['config_json'] ?? '{}', true);
    unset($p['config_json']);
}
unset($p);

api_json(array(
    'status'   => 'success',
    'count'    => count($presets),
    'presets'  => $presets,
));
