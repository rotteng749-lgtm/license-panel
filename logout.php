<?php
/* © 2026 Panxcz & Freebuff */
session_start();
session_destroy();
header('Location: index.php');
exit;
