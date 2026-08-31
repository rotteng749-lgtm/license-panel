<?php
/* © 2026 Panxcz & Freebuff — Health Check API */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

api_json(array(
    'status'    => 'ok',
    'version'   => APP_VERSION,
    'php'       => phpversion(),
    'time'      => date('c'),
));
