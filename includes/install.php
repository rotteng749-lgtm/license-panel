<?php
/* © 2026 Panxcz & Freebuff */

require_once __DIR__ . '/functions.php';

function run_install() {
    $db = db();

    /* ── Create Tables ── */
    $sql = '
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) DEFAULT NULL,
        role ENUM(\'admin\',\'editor\',\'viewer\') NOT NULL DEFAULT \'viewer\',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        last_login DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS licenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        license_key VARCHAR(29) NOT NULL UNIQUE,
        label VARCHAR(100) DEFAULT NULL,
        game_package VARCHAR(100) DEFAULT NULL,
        game_name VARCHAR(50) DEFAULT NULL,
        tool_name VARCHAR(50) DEFAULT NULL,
        tier ENUM(\'trial\',\'standard\',\'vip\',\'unlimited\') NOT NULL DEFAULT \'trial\',
        max_devices INT NOT NULL DEFAULT 1,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        is_banned TINYINT(1) NOT NULL DEFAULT 0,
        ban_reason VARCHAR(255) DEFAULT NULL,
        expires_at DATETIME DEFAULT NULL,
        last_used DATETIME DEFAULT NULL,
        meta_json TEXT DEFAULT NULL,
        custom_features TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS devices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        license_id INT NOT NULL,
        device_id VARCHAR(128) NOT NULL,
        device_name VARCHAR(100) DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        last_seen DATETIME DEFAULT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_license_device (license_id, device_id),
        CONSTRAINT fk_devices_license FOREIGN KEY (license_id) REFERENCES licenses(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS endpoints (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        path VARCHAR(255) NOT NULL UNIQUE,
        method ENUM(\'GET\',\'POST\',\'PUT\',\'DELETE\') NOT NULL DEFAULT \'POST\',
        auth_mode ENUM(\'none\',\'license\',\'admin\') NOT NULL DEFAULT \'license\',
        response_type ENUM(\'json\',\'text\') NOT NULL DEFAULT \'json\',
        status_code INT NOT NULL DEFAULT 200,
        response_body MEDIUMTEXT NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        description VARCHAR(255) DEFAULT NULL,
        hit_count BIGINT NOT NULL DEFAULT 0,
        last_hit DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS activity_logs (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        action VARCHAR(50) NOT NULL,
        target VARCHAR(100) DEFAULT NULL,
        details TEXT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL,
        setting_type ENUM(\'text\',\'number\',\'boolean\',\'json\') NOT NULL DEFAULT \'text\',
        description VARCHAR(255) DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS tiers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tier_key VARCHAR(30) NOT NULL UNIQUE,
        display_name VARCHAR(50) NOT NULL,
        features_json TEXT NOT NULL,
        default_max_devices INT NOT NULL DEFAULT 1,
        default_days INT NOT NULL DEFAULT 7
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS game_presets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        game_name VARCHAR(50) NOT NULL,
        game_package VARCHAR(100) NOT NULL,
        tool_name VARCHAR(50) DEFAULT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        config_json TEXT DEFAULT NULL,
        version VARCHAR(20) DEFAULT \'1.0.0\',
        download_url VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ';

    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $stmt) {
        if (!empty($stmt)) {
            $db->exec($stmt);
        }
    }

    /* ── Seed Settings ── */
    $defaults = array(
        'site_name'         => array('License Panel', 'text', 'Site name'),
        'site_version'      => array('1.0.0', 'text', 'App version'),
        'server_name'       => array('EU Main', 'text', 'Server name shown in API responses'),
        'maintenance_mode'  => array('0', 'boolean', 'Maintenance mode toggle'),
        'default_expiry_days' => array('7', 'number', 'Default license expiry days'),
        'max_devices_per_license' => array('1', 'number', 'Default max devices'),
        'api_rate_limit'    => array('60', 'number', 'API rate limit per minute per IP'),
        'allow_registration' => array('0', 'boolean', 'Allow public registration'),
        'webhook_url'       => array('', 'text', 'Webhook URL for events'),
        'config_links'      => array('{}', 'json', 'Config download links JSON'),
        'latest_version'    => array('1.0.0', 'text', 'Latest app version'),
        'min_version'       => array('1.0.0', 'text', 'Minimum required version'),
        'download_url'      => array('', 'text', 'Default download URL'),
        'support_url'       => array('https://t.me/your_support', 'text', 'Support contact URL'),
        'upload_max_size'   => array('10485760', 'number', 'Max upload size in bytes (10MB)'),
        'upload_base_url'   => array('', 'text', 'Base URL for uploaded files'),
        'installed'         => array('1', 'boolean', 'Install lock'),
    );
    foreach ($defaults as $k => $v) {
        $stmt = $db->prepare('INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, ?, ?)');
        $stmt->execute(array($k, $v[0], $v[1], $v[2]));
    }

    /* ── Seed Tiers ── */
    $tiers = array(
        array('trial', 'Trial', json_encode(array('basic', 'esp_only')), 1, 1),
        array('standard', 'Standard', json_encode(array('esp', 'wallhack', 'radar', 'anti_ban')), 2, 7),
        array('vip', 'VIP', json_encode(array('esp', 'wallhack', 'radar', 'aimbot', 'speed_hack', 'anti_ban', 'all_visual', 'all_movement')), 3, 30),
        array('unlimited', 'Unlimited', json_encode(array('all_features', 'unlimited_devices', 'priority_support', 'auto_update')), 999, 365),
    );
    foreach ($tiers as $t) {
        $stmt = $db->prepare('INSERT IGNORE INTO tiers (tier_key, display_name, features_json, default_max_devices, default_days) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute($t);
    }

    /* ── Seed Game Presets ── */
    $games = array(
        array('Mobile Legends', 'com.mobile.legends', 'herz-kimmy'),
        array('Free Fire', 'com.dts.freefireth', 'dimz'),
        array('Free Fire MAX', 'com.dts.freefiremax', 'dimz'),
        array('PUBG Mobile', 'com.tencent.ig', 'Various'),
        array('PUBG Mobile KR', 'com.tencent.igkr', 'Various'),
        array('Call of Duty Mobile', 'com.activision.callofduty.shooter', 'Various'),
        array('Genshin Impact', 'com.miHoYo.GenshinImpact', 'Various'),
        array('Blood Strike', 'com.nllbloodstrike', 'Various'),
        array('Brawl Stars', 'com.supercell.brawlstars', 'Various'),
        array('Standoff 2', 'com.axlebolt.standoff2', 'Various'),
        array('Honor of Kings', 'com.tencent.tmgp.sgame', 'Various'),
        array('Apex Legends Mobile', 'com.ea.gp.apexlegendsmobilefps', 'Various'),
        array('Arena of Valor', 'com.garena.game.kgtw', 'Various'),
    );
    foreach ($games as $g) {
        $stmt = $db->prepare('INSERT IGNORE INTO game_presets (game_name, game_package, tool_name) VALUES (?, ?, ?)');
        $stmt->execute($g);
    }

    /* ── Seed Admin User ── */
    $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $stmt->execute(array('admin'));
    if ((int) $stmt->fetchColumn() === 0) {
        $hash = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt = $db->prepare('INSERT INTO users (username, password, role, is_active) VALUES (?, ?, ?, ?)');
        $stmt->execute(array('admin', $hash, 'admin', 1));
    }

    set_setting('force_admin_password_change', '1');

    return true;
}

function is_installed() {
    try {
        $db = db();
        $stmt = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $stmt->execute(array('installed'));
        $row = $stmt->fetch();
        return $row && $row['setting_value'] === '1';
    } catch (Exception $e) {
        return false;
    }
}
