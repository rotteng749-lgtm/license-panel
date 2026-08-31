<?php
/* © 2026 Panxcz & Freebuff */
$page_title = 'Settings';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_role('admin');

$db = db();

/* ── Save settings ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = '❌ Invalid CSRF token';
        $_SESSION['flash_type'] = 'error';
        header('Location: settings.php');
        exit;
    }

    $keys = array('site_name', 'site_version', 'server_name', 'maintenance_mode', 'default_expiry_days',
        'max_devices_per_license', 'api_rate_limit', 'allow_registration', 'webhook_url',
        'download_url', 'latest_version', 'min_version', 'support_url',
        'upload_max_size', 'upload_base_url');
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            set_setting($k, trim($_POST[$k]));
        }
    }

    log_activity($_SESSION['user_id'], 'settings_update');
    $_SESSION['flash'] = '✅ Settings saved';
    $_SESSION['flash_type'] = 'success';
    header('Location: settings.php');
    exit;
}

$settings = array();
$stmt = $db->query('SELECT setting_key, setting_value, setting_type, description FROM settings ORDER BY setting_key');
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row;
}

require_once 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">⚙️ Settings</h3>
    </div>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

        <h4 class="mb-16 text-accent">🌐 General</h4>

        <div class="form-row">
            <div class="form-group">
                <label>Site Name</label>
                <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']['setting_value'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label>Site Version</label>
                <input type="text" name="site_version" value="<?php echo htmlspecialchars($settings['site_version']['setting_value'] ?? '1.0.0', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label>Server Name (API responses)</label>
                <input type="text" name="server_name" value="<?php echo htmlspecialchars($settings['server_name']['setting_value'] ?? 'EU Main', ENT_QUOTES, 'UTF-8'); ?>" placeholder="EU Main">
                <small class="text-muted">Shown in server name field of API responses</small>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Maintenance Mode</label>
                <select name="maintenance_mode">
                    <option value="0" <?php echo ($settings['maintenance_mode']['setting_value'] ?? '') === '0' ? 'selected' : ''; ?>>Off</option>
                    <option value="1" <?php echo ($settings['maintenance_mode']['setting_value'] ?? '') === '1' ? 'selected' : ''; ?>>On</option>
                </select>
            </div>
            <div class="form-group">
                <label>Allow Registration</label>
                <select name="allow_registration">
                    <option value="0" <?php echo ($settings['allow_registration']['setting_value'] ?? '') === '0' ? 'selected' : ''; ?>>No</option>
                    <option value="1" <?php echo ($settings['allow_registration']['setting_value'] ?? '') === '1' ? 'selected' : ''; ?>>Yes</option>
                </select>
            </div>
        </div>

        <h4 class="mb-16 mt-24 text-accent">🔑 License Defaults</h4>

        <div class="form-row">
            <div class="form-group">
                <label>Default Expiry Days (0 = never)</label>
                <input type="number" name="default_expiry_days" value="<?php echo htmlspecialchars($settings['default_expiry_days']['setting_value'] ?? '7', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label>Default Max Devices</label>
                <input type="number" name="max_devices_per_license" value="<?php echo htmlspecialchars($settings['max_devices_per_license']['setting_value'] ?? '1', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label>API Rate Limit (req/min/IP)</label>
                <input type="number" name="api_rate_limit" value="<?php echo htmlspecialchars($settings['api_rate_limit']['setting_value'] ?? '60', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <h4 class="mb-16 mt-24 text-accent">📦 Version & Download</h4>

        <div class="form-row">
            <div class="form-group">
                <label>Latest Version</label>
                <input type="text" name="latest_version" value="<?php echo htmlspecialchars($settings['latest_version']['setting_value'] ?? '1.0.0', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label>Min Version</label>
                <input type="text" name="min_version" value="<?php echo htmlspecialchars($settings['min_version']['setting_value'] ?? '1.0.0', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Download URL</label>
            <input type="url" name="download_url" value="<?php echo htmlspecialchars($settings['download_url']['setting_value'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://...">
        </div>

        <div class="form-group">
            <label>Support URL</label>
            <input type="url" name="support_url" value="<?php echo htmlspecialchars($settings['support_url']['setting_value'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://t.me/...">
        </div>

        <h4 class="mb-16 mt-24 text-accent">📤 File Upload</h4>

        <div class="form-row">
            <div class="form-group">
                <label>Max Upload Size (bytes, 10485760 = 10MB)</label>
                <input type="number" name="upload_max_size" value="<?php echo htmlspecialchars($settings['upload_max_size']['setting_value'] ?? '10485760', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label>Upload Base URL (for file links)</label>
                <input type="url" name="upload_base_url" value="<?php echo htmlspecialchars($settings['upload_base_url']['setting_value'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://your-domain.com">
            </div>
        </div>

        <h4 class="mb-16 mt-24 text-accent">🔗 Webhook</h4>

        <div class="form-group">
            <label>Webhook URL (optional)</label>
            <input type="url" name="webhook_url" value="<?php echo htmlspecialchars($settings['webhook_url']['setting_value'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://...">
        </div>

        <button type="submit" class="btn btn-primary btn-lg">💾 Save Settings</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
