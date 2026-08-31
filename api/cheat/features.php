<?php
/* © 2026 Panxcz & Freebuff — Cheat Features API */

require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$tier = $_GET['tier'] ?? 'standard';
$valid_tiers = array('trial', 'standard', 'vip', 'unlimited');

if (!in_array($tier, $valid_tiers)) {
    $tier = 'standard';
}

$features = get_tier_features($tier);

api_json(array(
    'status'     => 'success',
    'tier'       => $tier,
    'features'   => $features,
    'vip_status' => in_array($tier, array('vip', 'unlimited')) ? 1 : 0,
    'all_enabled' => $tier === 'unlimited',
));
