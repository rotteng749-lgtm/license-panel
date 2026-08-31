<?php
/* © 2026 Panxcz & Freebuff — Hook Tool Config API */

require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

api_json(array(
    'status'   => 'success',
    'links'    => array(
        array('name' => 'Config', 'url' => get_setting('download_url', '')),
        array('name' => 'README', 'url' => get_setting('support_url', '')),
    ),
    'version'  => get_setting('latest_version', APP_VERSION),
));
