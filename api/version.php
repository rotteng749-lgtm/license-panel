<?php
/* © 2026 Panxcz & Freebuff — Built-in Version API */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

api_json(array(
    'status'         => 'success',
    'force_update'   => false,
    'latestVersion'  => get_setting('latest_version', APP_VERSION),
    'minVersion'     => get_setting('min_version', '1.0.0'),
    'downloadUrl'    => get_setting('download_url', ''),
    'message'        => 'You are up to date',
    'support'        => get_setting('support_url', ''),
));
