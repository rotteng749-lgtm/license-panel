<?php
/* © 2026 Panxcz & Freebuff — Built-in Config API */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$config_links = json_decode(get_setting('config_links', '{}'), true);

api_json(array(
    'status'  => 'success',
    'links'   => $config_links,
    'version' => get_setting('latest_version', APP_VERSION),
    'support' => get_setting('support_url', ''),
));
