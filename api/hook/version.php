<?php
/* © 2026 Panxcz & Freebuff — Hook Tool Version API */

require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

api_json(array(
    'status'         => 'success',
    'forceUpdate'    => false,
    'latestVersion'  => get_setting('latest_version', APP_VERSION),
    'minVersion'     => get_setting('min_version', '1.0.0'),
    'downloadUrl'    => get_setting('download_url', ''),
    'message'        => 'You are up to date',
));
