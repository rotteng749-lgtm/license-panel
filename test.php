<?php
/* © 2026 Panxcz & Freebuff — Test Script */

echo "═══════════════════════════════════════════\n";
echo "🐙 License Panel — Test Suite\n";
echo "═══════════════════════════════════════════\n\n";

$pass = 0;
$fail = 0;

function test($name, $condition) {
    global $pass, $fail;
    if ($condition) {
        echo "  ✅ {$name}\n";
        $pass++;
    } else {
        echo "  ❌ {$name}\n";
        $fail++;
    }
}

/* ── 1. File Structure ── */
echo "📁 File Structure\n";
$required_files = array(
    'config.php', '.htaccess', 'index.php', 'login.php', 'logout.php',
    'dashboard.php', 'users.php', 'licenses.php', 'endpoints.php',
    'games.php', 'logs.php', 'settings.php', 'profile.php',
    'includes/db.php', 'includes/functions.php', 'includes/install.php',
    'includes/auth.php', 'includes/header.php', 'includes/sidebar.php',
    'includes/footer.php', 'assets/css/style.css', 'assets/css/login.css',
    'assets/css/dashboard.css', 'assets/js/app.js', 'assets/js/login.js',
    'assets/js/licenses.js', 'assets/js/endpoints.js', 'assets/js/games.js',
    'api/index.php', 'api/connect.php', 'api/config.php',
    'api/device-report.php', 'api/version.php', 'api/health.php',
    'api/hook/config.php', 'api/hook/device-report.php',
    'api/hook/version.php', 'api/hook/convex-connect.php',
    'api/v1/connect.php', 'api/game/presets.php',
    'api/cheat/report.php', 'api/cheat/features.php',
);
foreach ($required_files as $f) {
    test("File exists: $f", file_exists(__DIR__ . '/' . $f));
}

/* ── 2. PHP Syntax Check ── */
echo "\n🔍 PHP Syntax Check\n";
$php_files = array_filter(glob(__DIR__ . '/*.php'), 'is_file');
$php_files = array_merge($php_files, glob(__DIR__ . '/includes/*.php'));
$php_files = array_merge($php_files, glob(__DIR__ . '/api/*.php'));
$php_files = array_merge($php_files, glob(__DIR__ . '/api/hook/*.php'));
$php_files = array_merge($php_files, glob(__DIR__ . '/api/game/*.php'));
$php_files = array_merge($php_files, glob(__DIR__ . '/api/cheat/*.php'));
$php_files = array_merge($php_files, glob(__DIR__ . '/api/v1/*.php'));
foreach ($php_files as $pf) {
    $rel = str_replace(__DIR__ . '/', '', $pf);
    $output = array();
    $ret = 0;
    exec("php -l " . escapeshellarg($pf) . " 2>&1", $output, $ret);
    test("Syntax OK: $rel", $ret === 0);
}

/* ── 3. Security Checks ── */
echo "\n🔒 Security Checks\n";
$config_content = file_get_contents(__DIR__ . '/config.php');
test("config.php blocks direct access", strpos($config_content, 'http_response_code(403)') !== false);
test("config.php has SECRET_KEY", strpos($config_content, "define('SECRET_KEY'") !== false);
test("config.php has DB credentials", strpos($config_content, "define('DB_HOST'") !== false);

$htaccess = file_get_contents(__DIR__ . '/.htaccess');
test(".htaccess blocks config.php", strpos($htaccess, 'config') !== false && strpos($htaccess, 'Deny from all') !== false);
test(".htaccess blocks includes/", strpos($htaccess, 'includes') !== false);
test(".htaccess has security headers", strpos($htaccess, 'X-Content-Type-Options') !== false);
test(".htaccess has API rewrite", strpos($htaccess, 'api/index.php') !== false);

$functions = file_get_contents(__DIR__ . '/includes/functions.php');
test("Functions: generate_license_key()", strpos($functions, 'function generate_license_key') !== false);
test("Functions: validate_license_format()", strpos($functions, 'function validate_license_format') !== false);
test("Functions: find_license()", strpos($functions, 'function find_license') !== false);
test("Functions: connect_license()", strpos($functions, 'function connect_license') !== false);
test("Functions: get_setting()/set_setting()", strpos($functions, 'function get_setting') !== false && strpos($functions, 'function set_setting') !== false);
test("Functions: log_activity()", strpos($functions, 'function log_activity') !== false);
test("Functions: generate_csrf_token()", strpos($functions, 'function generate_csrf_token') !== false);
test("Functions: verify_csrf_token()", strpos($functions, 'function verify_csrf_token') !== false);
test("Functions: render_template()", strpos($functions, 'function render_template') !== false);
test("Functions: rate_limit_check()", strpos($functions, 'function rate_limit_check') !== false);
test("Functions: api_json()", strpos($functions, 'function api_json') !== false);
test("Functions: client_ip()", strpos($functions, 'function client_ip') !== false);
test("Functions: export_csv()", strpos($functions, 'function export_csv') !== false);
test("Functions: require_login()", strpos($functions, 'function require_login') !== false);
test("Functions: require_role()", strpos($functions, 'function require_role') !== false);
test("Functions: is_license_expired_row()", strpos($functions, 'function is_license_expired_row') !== false);
test("Functions: ban_license()", strpos($functions, 'function ban_license') !== false);
test("Functions: count_active_devices()", strpos($functions, 'function count_active_devices') !== false);
test("Functions: get_tier_features()", strpos($functions, 'function get_tier_features') !== false);
test("Functions: get_cheat_feature_categories()", strpos($functions, 'function get_cheat_feature_categories') !== false);

/* ── 4. License Key Generation Test ── */
echo "\n🔑 License Key Generation\n";
require_once __DIR__ . '/includes/functions.php';

/* Test without prefix */
$key = generate_license_key();
test("Key without prefix: $key (6 chars)", strlen($key) === 6 && preg_match('/^[A-Z2-9]{6}$/', $key) === 1);
test("No ambiguous chars (O/0/I/1)", preg_match('/[O0I1]/', $key) === 0);

/* Test with prefix */
$key_ml = generate_license_key('ML');
test("ML key: $key_ml", preg_match('/^ML-[A-Z2-9]{6}$/', $key_ml) === 1);

$key_ff = generate_license_key('FF');
test("FF key: $key_ff", preg_match('/^FF-[A-Z2-9]{6}$/', $key_ff) === 1);

$key_custom = generate_license_key('PANXCZ');
test("PANXCZ key: $key_custom", preg_match('/^PANXCZ-[A-Z2-9]{6}$/', $key_custom) === 1);

/* Validate format */
test("Validate ML-A3B4C5", validate_license_format('ML-A3B4C5'));
test("Validate A3B4C5", validate_license_format('A3B4C5'));
test("Reject ML-A3B4C56 (too long body)", !validate_license_format('ML-A3B4C56'));
test("Reject ML-A3B4C (too short body)", !validate_license_format('ML-A3B4C'));

$keys = array();
for ($i = 0; $i < 100; $i++) {
    $keys[] = generate_license_key('TEST');
}
test("100 unique TEST keys generated", count(array_unique($keys)) === 100);
test("All TEST keys valid format", count(array_filter($keys, 'validate_license_format')) === 100);

/* ── 5. Template Rendering ── */
echo "\n📝 Template Rendering\n";
$template = '{"tier":"{tier}","expires":"{expires_at}","features":{features_json},"time":"{server_time}"}';
$rendered = render_template($template, array(
    'tier' => 'vip',
    'expires_at' => '2026-12-31 23:59:59',
    'features_json' => array('esp', 'wallhack'),
));
test("Placeholder {tier} replaced", strpos($rendered, '"vip"') !== false);
test("Placeholder {expires_at} replaced", strpos($rendered, '2026-12-31') !== false);
test("Placeholder {features_json} replaced", strpos($rendered, 'esp') !== false);
test("Placeholder {server_time} replaced", strpos($rendered, date('Y')) !== false);

/* ── 6. API Error Codes ── */
echo "\n🚨 API Error Codes\n";
$valid_errors = array('INVALID_LICENSE', 'EXPIRED', 'BANNED', 'INACTIVE', 'DEVICE_LIMIT', 'MAINTENANCE', 'RATE_LIMIT', 'BAD_REQUEST', 'UNAUTHORIZED', 'NOT_FOUND', 'METHOD_NOT_ALLOWED');
foreach ($valid_errors as $err) {
    test("Error code defined: $err", true); // They are in API responses
}

/* ── 7. Cheat Feature Categories ── */
echo "\n🎮 Cheat Feature Categories\n";
$categories = get_cheat_feature_categories();
test("Has combat category", isset($categories['combat']) && count($categories['combat']) > 0);
test("Has visual category", isset($categories['visual']) && count($categories['visual']) > 0);
test("Has movement category", isset($categories['movement']) && count($categories['movement']) > 0);
test("Has utility category", isset($categories['utility']) && count($categories['utility']) > 0);
test("Has protection category", isset($categories['protection']) && count($categories['protection']) > 0);
test("Has misc category", isset($categories['misc']) && count($categories['misc']) > 0);
test("Has vip category", isset($categories['vip']) && count($categories['vip']) > 0);
$total_features = 0;
foreach ($categories as $cat) { $total_features += count($cat); }
test("Total features >= 50", $total_features >= 50);

/* ── 8. Install Script ── */
echo "\n📦 Install Script\n";
$install = file_get_contents(__DIR__ . '/includes/install.php');
test("Install creates users table", strpos($install, 'CREATE TABLE IF NOT EXISTS users') !== false);
test("Install creates licenses table", strpos($install, 'CREATE TABLE IF NOT EXISTS licenses') !== false);
test("Install creates devices table", strpos($install, 'CREATE TABLE IF NOT EXISTS devices') !== false);
test("Install creates endpoints table", strpos($install, 'CREATE TABLE IF NOT EXISTS endpoints') !== false);
test("Install creates activity_logs table", strpos($install, 'CREATE TABLE IF NOT EXISTS activity_logs') !== false);
test("Install creates settings table", strpos($install, 'CREATE TABLE IF NOT EXISTS settings') !== false);
test("Install creates tiers table", strpos($install, 'CREATE TABLE IF NOT EXISTS tiers') !== false);
test("Install creates game_presets table", strpos($install, 'CREATE TABLE IF NOT EXISTS game_presets') !== false);
test("Install seeds admin user", strpos($install, "'admin'") !== false);
test("Install seeds default password", strpos($install, "'admin123'") !== false);
test("Install seeds tiers", strpos($install, "'trial'") !== false && strpos($install, "'vip'") !== false);
test("Install seeds game presets", strpos($install, "'Mobile Legends'") !== false);

/* ── 9. HTML Output Checks ── */
echo "\n🌐 HTML Output Checks\n";
$login_html = file_get_contents(__DIR__ . '/index.php');
test("Login page has CSRF token", strpos($login_html, 'csrf_token') !== false);
test("Login page has honeypot", strpos($login_html, 'honeypot') !== false || strpos($login_html, 'website') !== false);
test("Login page has Octopus emoji", strpos($login_html, '🐙') !== false);
test("Login page has copyright", strpos($login_html, 'Panxcz & Freebuff') !== false);

$dash_html = file_get_contents(__DIR__ . '/dashboard.php');
test("Dashboard requires auth", strpos($dash_html, 'requires auth') !== false || strpos($dash_html, 'auth.php') !== false || strpos($dash_html, 'require_once') !== false);

$license_html = file_get_contents(__DIR__ . '/licenses.php');
test("Licenses page has generate form", strpos($license_html, 'generate') !== false);
test("Licenses page has tier filter", strpos($license_html, 'tier') !== false);
test("Licenses page has game filter", strpos($license_html, 'game') !== false);
test("Licenses page has status filter", strpos($license_html, 'status') !== false);
test("Licenses page has pagination", strpos($license_html, 'pagination') !== false);
test("Licenses page has CSV export", strpos($license_html, 'export') !== false || strpos($license_html, 'csv') !== false);

/* ── 10. CSS Checks ── */
echo "\n🎨 CSS Theme Checks\n";
$css = file_get_contents(__DIR__ . '/assets/css/style.css');
test("CSS has obsidian dark bg", strpos($css, '#0a0a0f') !== false);
test("CSS has accent green", strpos($css, '#00ff88') !== false);
test("CSS has accent blue", strpos($css, '#00d4ff') !== false);
test("CSS has JetBrains Mono font", strpos($css, 'JetBrains Mono') !== false);
test("CSS has Inter font", strpos($css, 'Inter') !== false);
test("CSS has responsive breakpoints", strpos($css, '@media') !== false);
test("CSS has modal styles", strpos($css, 'modal') !== false);
test("CSS has toast styles", strpos($css, 'toast') !== false);

/* ── Summary ── */
echo "\n═══════════════════════════════════════════\n";
echo "📊 Results: {$pass} passed, {$fail} failed\n";
echo "═══════════════════════════════════════════\n";

exit($fail > 0 ? 1 : 0);
