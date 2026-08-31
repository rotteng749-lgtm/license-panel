<?php
/* © 2026 Panxcz & Freebuff 🐙 */
$page_title = '🔌 Connect Guide';
require_once 'includes/auth.php';
require_once 'includes/header.php';

$db = db();
$server_name = get_setting('server_name', 'EU Main');
$latest_version = get_setting('latest_version', '1.0.0');
$game_presets = $db->query('SELECT * FROM game_presets WHERE is_active=1 ORDER BY game_name')->fetchAll();
$tiers = $db->query('SELECT * FROM tiers ORDER BY id')->fetchAll();
$game_names = array();
foreach ($game_presets as $gp) {
    $game_names[] = $gp['game_name'];
}
$game_list = implode(', ', $game_names);
?>

<style>
/* Connect Guide Page Styles */
.guide-hero {
    background: linear-gradient(135deg, #ff6b9d22, #a855f722, #38bdf822);
    border: 1px solid #ff6b9d33;
    border-radius: 16px;
    padding: 40px;
    margin-bottom: 30px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.guide-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, #ff6b9d11 0%, transparent 50%);
    animation: heroGlow 8s ease-in-out infinite;
}
@keyframes heroGlow {
    0%, 100% { transform: translate(0, 0); }
    50% { transform: translate(5%, 3%); }
}
.guide-hero h2 {
    font-size: 28px;
    background: linear-gradient(135deg, #ff6b9d, #a855f7, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 10px;
    position: relative;
}
.guide-hero p {
    color: #94a3b8;
    font-size: 15px;
    position: relative;
}

.guide-section {
    background: #1a1535;
    border: 1px solid #2d2450;
    border-radius: 12px;
    padding: 28px;
    margin-bottom: 24px;
    transition: all 0.3s;
}
.guide-section:hover {
    border-color: #ff6b9d55;
    box-shadow: 0 0 20px #ff6b9d11;
}
.guide-section h3 {
    font-size: 18px;
    color: #ff6b9d;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.guide-section h3 .step-num {
    background: linear-gradient(135deg, #ff6b9d, #a855f7);
    color: #fff;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
    flex-shrink: 0;
}

.code-block {
    background: #0d0b1a;
    border: 1px solid #2d2450;
    border-radius: 8px;
    padding: 16px;
    margin: 12px 0;
    overflow-x: auto;
    position: relative;
}
.code-block pre {
    font-family: 'JetBrains Mono', monospace;
    font-size: 13px;
    line-height: 1.6;
    color: #e2e8f0;
    margin: 0;
    white-space: pre-wrap;
    word-wrap: break-word;
}
.code-block .code-lang {
    position: absolute;
    top: 8px;
    right: 12px;
    font-size: 10px;
    color: #a855f7;
    font-family: 'JetBrains Mono', monospace;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.code-block .copy-btn {
    position: absolute;
    top: 8px;
    right: 80px;
    background: #ff6b9d33;
    border: 1px solid #ff6b9d55;
    color: #ff6b9d;
    padding: 3px 10px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 11px;
    transition: all 0.2s;
}
.code-block .copy-btn:hover {
    background: #ff6b9d55;
    color: #fff;
}

.json-key { color: #ff6b9d; }
.json-str { color: #a3e635; }
.json-num { color: #38bdf8; }
.json-bool { color: #fbbf24; }
.json-null { color: #94a3b8; }

.endpoint-card {
    background: #0d0b1a;
    border: 1px solid #2d2450;
    border-radius: 10px;
    padding: 20px;
    margin: 12px 0;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: all 0.3s;
}
.endpoint-card:hover {
    border-color: #38bdf855;
    box-shadow: 0 0 15px #38bdf811;
}
.endpoint-method {
    padding: 5px 14px;
    border-radius: 6px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    flex-shrink: 0;
}
.method-post { background: #22c55e22; color: #22c55e; border: 1px solid #22c55e44; }
.method-get { background: #38bdf822; color: #38bdf8; border: 1px solid #38bdf844; }
.endpoint-url {
    font-family: 'JetBrains Mono', monospace;
    font-size: 13px;
    color: #e2e8f0;
}
.endpoint-desc {
    color: #94a3b8;
    font-size: 12px;
    margin-left: auto;
}

.tier-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    margin: 3px;
}
.tier-trial { background: #94a3b822; color: #94a3b8; border: 1px solid #94a3b844; }
.tier-standard { background: #22c55e22; color: #22c55e; border: 1px solid #22c55e44; }
.tier-vip { background: #a855f722; color: #a855f7; border: 1px solid #a855f744; }
.tier-unlimited { background: #fbbf2422; color: #fbbf24; border: 1px solid #fbbf2444; }

.feature-table {
    width: 100%;
    border-collapse: collapse;
    margin: 12px 0;
}
.feature-table th {
    background: #0d0b1a;
    color: #ff6b9d;
    padding: 10px 14px;
    text-align: left;
    font-size: 13px;
    border-bottom: 2px solid #2d2450;
}
.feature-table td {
    padding: 10px 14px;
    border-bottom: 1px solid #1a1535;
    font-size: 13px;
    color: #cbd5e1;
}
.feature-table tr:hover td {
    background: #ff6b9d08;
}
.feat-on { color: #22c55e; font-weight: 600; }
.feat-off { color: #ef4444; }

.flow-diagram {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    margin: 20px 0;
    flex-wrap: wrap;
}
.flow-step {
    background: #0d0b1a;
    border: 1px solid #2d2450;
    border-radius: 10px;
    padding: 14px 18px;
    text-align: center;
    min-width: 120px;
    transition: all 0.3s;
}
.flow-step:hover {
    border-color: #ff6b9d55;
    transform: translateY(-2px);
}
.flow-step .flow-icon {
    font-size: 24px;
    margin-bottom: 6px;
}
.flow-step .flow-label {
    font-size: 12px;
    color: #e2e8f0;
    font-weight: 600;
}
.flow-step .flow-sub {
    font-size: 10px;
    color: #94a3b8;
    margin-top: 3px;
}
.flow-arrow {
    font-size: 20px;
    color: #ff6b9d;
    padding: 0 8px;
}

.game-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 10px 0;
}
.game-chip {
    background: #0d0b1a;
    border: 1px solid #2d2450;
    border-radius: 20px;
    padding: 5px 14px;
    font-size: 12px;
    color: #cbd5e1;
    transition: all 0.2s;
}
.game-chip:hover {
    border-color: #ff6b9d55;
    color: #ff6b9d;
}

.info-box {
    background: #38bdf811;
    border: 1px solid #38bdf833;
    border-radius: 8px;
    padding: 14px 18px;
    margin: 12px 0;
    font-size: 13px;
    color: #93c5fd;
}
.info-box strong { color: #38bdf8; }

.warning-box {
    background: #fbbf2411;
    border: 1px solid #fbbf2433;
    border-radius: 8px;
    padding: 14px 18px;
    margin: 12px 0;
    font-size: 13px;
    color: #fbbf24;
}
.warning-box strong { color: #fbbf24; }

.success-box {
    background: #22c55e11;
    border: 1px solid #22c55e33;
    border-radius: 8px;
    padding: 14px 18px;
    margin: 12px 0;
    font-size: 13px;
    color: #86efac;
}
.success-box strong { color: #22c55e; }

.tab-nav {
    display: flex;
    gap: 4px;
    margin-bottom: 16px;
    background: #0d0b1a;
    border-radius: 10px;
    padding: 4px;
    border: 1px solid #2d2450;
    overflow-x: auto;
}
.tab-btn {
    padding: 8px 18px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: #94a3b8;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
    font-family: 'Inter', sans-serif;
}
.tab-btn:hover { color: #e2e8f0; background: #1a1535; }
.tab-btn.active {
    background: linear-gradient(135deg, #ff6b9d33, #a855f733);
    color: #ff6b9d;
    font-weight: 600;
}
.tab-content { display: none; }
.tab-content.active { display: block; }
</style>

<!-- Hero -->
<div class="guide-hero">
    <h2>🔌 API Connection Guide</h2>
    <p>Lengkap: cara connect, endpoint list, response format, code samples multi-bahasa</p>
</div>

<!-- FLOW DIAGRAM -->
<div class="guide-section">
    <h3>🔄 Connection Flow</h3>
    <div class="flow-diagram">
        <div class="flow-step">
            <div class="flow-icon">📱</div>
            <div class="flow-label">Client</div>
            <div class="flow-sub">App / Script</div>
        </div>
        <div class="flow-arrow">→</div>
        <div class="flow-step">
            <div class="flow-icon">🔑</div>
            <div class="flow-label">POST /connect</div>
            <div class="flow-sub">license + device</div>
        </div>
        <div class="flow-arrow">→</div>
        <div class="flow-step">
            <div class="flow-icon">🛡️</div>
            <div class="flow-label">Validasi</div>
            <div class="flow-sub">format + expiry + ban</div>
        </div>
        <div class="flow-arrow">→</div>
        <div class="flow-step">
            <div class="flow-icon">📋</div>
            <div class="flow-label">Bind Device</div>
            <div class="flow-sub">max_devices limit</div>
        </div>
        <div class="flow-arrow">→</div>
        <div class="flow-step">
            <div class="flow-icon">✅</div>
            <div class="flow-label">Response</div>
            <div class="flow-sub">features + seal + token</div>
        </div>
    </div>
</div>

<!-- STEP 1: BASIC CONNECT -->
<div class="guide-section">
    <h3><span class="step-num">1</span> Basic Connect — POST /api/connect.php</h3>
    <p style="color:#94a3b8;margin-bottom:12px;">Endpoint utama untuk validasi license key + bind device.</p>

    <div class="endpoint-card">
        <span class="endpoint-method method-post">POST</span>
        <span class="endpoint-url"><?php echo APP_URL; ?>/api/connect.php</span>
        <span class="endpoint-desc">License Connect (Universal)</span>
    </div>

    <h4 style="color:#e2e8f0;margin:16px 0 8px;">📥 Request Body (JSON):</h4>
    <div class="code-block">
        <span class="code-lang">json</span>
        <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
        <pre>{
  <span class="json-key">"license"</span>: <span class="json-str">"ML-A3B4C5"</span>,
  <span class="json-key">"device"</span>:  <span class="json-str">"ANDROID_ABC123XYZ"</span>
}</pre>
    </div>

    <div class="info-box">
        <strong>💡 Tips:</strong> Device ID harus unik per device. Biasanya pakai Android ID, IMEI, atau serial number.
        Format key: <code>PREFIX-XXXXXX</code> (contoh: ML-A3B4C5, FF-X7Y8Z2, PUBG-K9M2N4)
    </div>

    <h4 style="color:#22c55e;margin:16px 0 8px;">✅ Success Response:</h4>
    <div class="code-block">
        <span class="code-lang">json</span>
        <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
        <pre>{
  <span class="json-key">"status"</span>:   <span class="json-str">"success"</span>,
  <span class="json-key">"message"</span>:  <span class="json-str">"OK"</span>,
  <span class="json-key">"license"</span>:  <span class="json-str">"ML-A3B4C5"</span>,
  <span class="json-key">"tier"</span>:     <span class="json-str">"vip"</span>,
  <span class="json-key">"expires_at"</span>: <span class="json-str">"2026-12-31 23:59:59"</span>,
  <span class="json-key">"features"</span>: [<span class="json-str">"esp"</span>, <span class="json-str">"wallhack"</span>, <span class="json-str">"aimbot"</span>, <span class="json-str">"speed"</span>],
  <span class="json-key">"max_devices"</span>:  <span class="json-num">3</span>,
  <span class="json-key">"devices_used"</span>: <span class="json-num">1</span>,
  <span class="json-key">"seal"</span>:      <span class="json-str">"8b3d18363278f9bbaf745f2749b32aca"</span>,
  <span class="json-key">"token"</span>:     <span class="json-str">"VIP-8B3D1836-67A1B2C3"</span>,
  <span class="json-key">"rng"</span>:       <span class="json-num">1788022514</span>,
  <span class="json-key">"server_time"</span>: <span class="json-str">"2026-08-31T12:00:00+00:00"</span>
}</pre>
    </div>

    <h4 style="color:#ef4444;margin:16px 0 8px;">❌ Error Response:</h4>
    <div class="code-block">
        <span class="code-lang">json</span>
        <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
        <pre>{
  <span class="json-key">"status"</span>:     <span class="json-str">"error"</span>,
  <span class="json-key">"error_code"</span>: <span class="json-str">"INVALID_LICENSE"</span>,
  <span class="json-key">"message"</span>:    <span class="json-str">"License key not found"</span>
}</pre>
    </div>

    <h4 style="color:#e2e8f0;margin:16px 0 8px;">📋 Error Codes:</h4>
    <table class="feature-table">
        <thead>
            <tr><th>Error Code</th><th>Artinya</th><th>Action</th></tr>
        </thead>
        <tbody>
            <tr><td><code>INVALID_LICENSE</code></td><td>Key tidak ditemukan / format salah</td><td>Cek format PREFIX-XXXXXX</td></tr>
            <tr><td><code>EXPIRED</code></td><td>Key sudah expired</td><td>Hubungi admin perpanjang</td></tr>
            <tr><td><code>BANNED</code></td><td>Key sudah di-ban</td><td>Hubungi admin</td></tr>
            <tr><td><code>INACTIVE</code></td><td>Key non-aktif</td><td>Hubungi admin activate</td></tr>
            <tr><td><code>DEVICE_LIMIT</code></td><td>Batas device tercapai</td><td>Unbind device lama atau upgrade tier</td></tr>
            <tr><td><code>MAINTENANCE</code></td><td>Server sedang maintenance</td><td>Tunggu</td></tr>
            <tr><td><code>RATE_LIMIT</code></td><td>Terlalu banyak request</td><td>Tunggu beberapa detik</td></tr>
        </tbody>
    </table>
</div>

<!-- STEP 2: GAME-SPECIFIC CONNECT -->
<div class="guide-section">
    <h3><span class="step-num">2</span> Game-Specific Connect — POST /api/custom/{endpoint}</h3>
    <p style="color:#94a3b8;margin-bottom:12px;">Setiap game bisa punya endpoint sendiri dengan response format yang beda.</p>

    <div class="endpoint-card">
        <span class="endpoint-method method-post">POST</span>
        <span class="endpoint-url"><?php echo APP_URL; ?>/api/custom/{game-endpoint}</span>
        <span class="endpoint-desc">Game-specific (auto-detect format)</span>
    </div>

    <div class="info-box">
        <strong>🎮 Supported Games:</strong>
    </div>
    <div class="game-chips">
        <?php foreach ($game_presets as $gp): ?>
            <span class="game-chip">🎮 <?php echo htmlspecialchars($gp['game_name'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endforeach; ?>
    </div>

    <!-- PUBGM Format -->
    <h4 style="color:#ff6b9d;margin:20px 0 8px;">🎯 PUBG Mobile Format</h4>
    <p style="color:#94a3b8;font-size:13px;">Auto-detect kalau game = PUBG Mobile</p>
    <div class="code-block">
        <span class="code-lang">bash</span>
        <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
        <pre><span style="color:#94a3b8;"># Request</span>
curl -X POST <?php echo APP_URL; ?>/api/custom/pubg-connect \
  -d 'game=PUBG&user_key=YOUR_KEY&serial=DEVICE_ID'

<span style="color:#94a3b8;"># Success Response</span>
{
  <span class="json-key">"status"</span>: <span class="json-bool">true</span>,
  <span class="json-key">"data"</span>: {
    <span class="json-key">"servername"</span>: <span class="json-str">"<?php echo $server_name; ?>"</span>,
    <span class="json-key">"modname"</span>: <span class="json-str">" "</span>,
    <span class="json-key">"credit"</span>: <span class="json-str">"ONLINE MOD"</span>,
    <span class="json-key">"token"</span>: <span class="json-str">"a167607493c342bd9f602ca4bd409baa"</span>,
    <span class="json-key">"exdate"</span>: <span class="json-str">"2026-12-31 18:56:43"</span>,
    <span class="json-key">"EXP"</span>: <span class="json-str">"2026-12-31 18:56:43"</span>,
    <span class="json-key">"ESP"</span>: <span class="json-str">"on"</span>,
    <span class="json-key">"ITEMS"</span>: <span class="json-str">"on"</span>,
    <span class="json-key">"AIM"</span>: <span class="json-str">"on"</span>,
    <span class="json-key">"BULLETTRACK"</span>: <span class="json-str">"on"</span>,
    <span class="json-key">"FLOATING"</span>: <span class="json-str">"on"</span>,
    <span class="json-key">"MEMORY"</span>: <span class="json-str">"on"</span>,
    <span class="json-key">"SETTING"</span>: <span class="json-str">"off"</span>,
    <span class="json-key">"ANTICRACK"</span>: <span class="json-str">"on"</span>,
    <span class="json-key">"rng"</span>: <span class="json-num">1788022514</span>
  }
}</pre>
    </div>

    <!-- MLBB Format -->
    <h4 style="color:#ff6b9d;margin:20px 0 8px;">⚔️ Mobile Legends Format</h4>
    <p style="color:#94a3b8;font-size:13px;">Auto-detect kalau game = Mobile Legends</p>
    <div class="code-block">
        <span class="code-lang">bash</span>
        <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
        <pre><span style="color:#94a3b8;"># Request</span>
curl -X POST <?php echo APP_URL; ?>/api/custom/ml-connect \
  -d 'game=MLBB&user_key=YOUR_KEY&serial=DEVICE_ID'

<span style="color:#94a3b8;"># Success Response</span>
{
  <span class="json-key">"ok"</span>: <span class="json-bool">true</span>,
  <span class="json-key">"status"</span>: <span class="json-bool">true</span>,
  <span class="json-key">"reason"</span>: <span class="json-str">"success"</span>,
  <span class="json-key">"seal"</span>: <span class="json-str">"8b3d18363278f9bbaf745f2749b32aca"</span>,
  <span class="json-key">"data"</span>: {
    <span class="json-key">"Datte"</span>: <span class="json-str">"31-Aug-2026 19:17"</span>,
    <span class="json-key">"server"</span>: { <span class="json-key">"name"</span>: <span class="json-str">"<?php echo $server_name; ?>"</span>, <span class="json-key">"code"</span>: <span class="json-str">"eu-main"</span> },
    <span class="json-key">"instance"</span>: <span class="json-str">"<?php echo $server_name; ?>"</span>,
    <span class="json-key">"key"</span>: {
      <span class="json-key">"expiresAt"</span>: <span class="json-num">1788022514000</span>,
      <span class="json-key">"uses"</span>: <span class="json-num">1</span>,
      <span class="json-key">"maxUses"</span>: <span class="json-num">0</span>,
      <span class="json-key">"maxDevices"</span>: <span class="json-num">3</span>,
      <span class="json-key">"devicesCount"</span>: <span class="json-num">1</span>
    },
    <span class="json-key">"token"</span>: <span class="json-str">"MLBB-8B3D1836-67A1B2C3"</span>,
    <span class="json-key">"rng"</span>: <span class="json-num">1788022514</span>,
    <span class="json-key">"tittle"</span>: <span class="json-str">"MLBB"</span>,
    <span class="json-key">"expired"</span>: <span class="json-str">"31 - Dec - 2026 12:00:00"</span>,
    <span class="json-key">"features"</span>: {
      <span class="json-key">"drone_zoom"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"fly"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"steal"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"wallHack"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"speedHack"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"noCooldown"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"autoWin"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"esp_hero"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"auto_aim"</span>: <span class="json-bool">true</span>,
      <span class="json-key">"map_hack"</span>: <span class="json-bool">true</span>
    }
  }
}</pre>
    </div>

    <div class="warning-box">
        <strong>⚠️ Note:</strong> Field <code>"tittle"</code> (typo) di MLBB format itu <strong>intentional</strong> — binary/script client expect field名 seperti itu. Jangan diubah!
    </div>
</div>

<!-- STEP 3: VERIFICATION -->
<div class="guide-section">
    <h3><span class="step-num">3</span> Verifikasi Response — MD5 Seal</h3>
    <p style="color:#94a3b8;margin-bottom:12px;">Setiap response punya <code>seal</code> (MD5 hash) untuk verifikasi di client side.</p>

    <div class="code-block">
        <span class="code-lang">text</span>
        <pre>seal = MD5( license + device_id + timestamp + secret_key )

Contoh:
  license   = "ML-A3B4C5"
  device    = "ANDROID_ABC123XYZ"
  timestamp = 1788022514
  secret    = "px9k2m5n8q1r4s7t0u3v6w9x2y5z8a1b4c7d0e3f"

  seal = MD5("ML-A3B4C5ANDROID_ABC123XYZ1788022514px9k2m5n8q1r4s7t0u3v6w9x2y5z8a1b4c7d0e3f")
       = "8b3d18363278f9bbaf745f2749b32aca"</pre>
    </div>

    <div class="info-box">
        <strong>💡 Kenapa verifikasi seal?</strong> Supaya client bisa pastikan response beneran dari server kita, bukan dari pihak lain yang intercept traffic.
    </div>
</div>

<!-- STEP 4: FEATURE FLAGS -->
<div class="guide-section">
    <h3><span class="step-num">4</span> Feature Flags — Per-Tier Features</h3>
    <p style="color:#94a3b8;margin-bottom:12px;">Setiap tier punya features yang beda. VIP = semua ON, Trial = basic aja.</p>

    <div style="margin:16px 0;">
        <span class="tier-badge tier-trial">Trial</span>
        <span class="tier-badge tier-standard">Standard</span>
        <span class="tier-badge tier-vip">VIP</span>
        <span class="tier-badge tier-unlimited">Unlimited</span>
    </div>

    <table class="feature-table">
        <thead>
            <tr><th>Feature</th><th>Trial</th><th>Standard</th><th>VIP</th><th>Unlimited</th></tr>
        </thead>
        <tbody>
            <tr><td>ESP (Wallhack)</td><td class="feat-off">OFF</td><td class="feat-on">ON</td><td class="feat-on">ON</td><td class="feat-on">ON</td></tr>
            <tr><td>Box / Skeleton ESP</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td><td class="feat-on">ON</td></tr>
            <tr><td>Map Hack / Radar</td><td class="feat-off">OFF</td><td class="feat-on">ON</td><td class="feat-on">ON</td><td class="feat-on">ON</td></tr>
            <tr><td>Aimbot</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td><td class="feat-on">ON</td></tr>
            <tr><td>Speed Hack</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td><td class="feat-on">ON</td></tr>
            <tr><td>Drone View</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td><td class="feat-on">ON</td></tr>
            <tr><td>Anti Ban</td><td class="feat-off">OFF</td><td class="feat-on">ON</td><td class="feat-on">ON</td><td class="feat-on">ON</td></tr>
            <tr><td>Fly Hack / Teleport</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td></tr>
            <tr><td>God Mode</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td></tr>
            <tr><td>Priority Support</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td></tr>
            <tr><td>Auto Update</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-off">OFF</td><td class="feat-on">ON</td></tr>
        </tbody>
    </table>

    <div class="info-box">
        <strong>💡 Admin bisa customize features per tier</strong> dari halaman Settings → Tiers di admin panel.
    </div>
</div>

<!-- STEP 5: CODE SAMPLES -->
<div class="guide-section">
    <h3><span class="step-num">5</span> Code Samples — Multi-Bahasa</h3>
    <p style="color:#94a3b8;margin-bottom:12px;">Pilih bahasa pemrograman sesuai kebutuhan kamu.</p>

    <div class="tab-nav">
        <button class="tab-btn active" onclick="switchTab('curl')">cURL</button>
        <button class="tab-btn" onclick="switchTab('python')">Python</button>
        <button class="tab-btn" onclick="switchTab('kotlin')">Kotlin</button>
        <button class="tab-btn" onclick="switchTab('csharp')">C#</button>
        <button class="tab-btn" onclick="switchTab('java')">Java</button>
        <button class="tab-btn" onclick="switchTab('php')">PHP</button>
    </div>

    <!-- cURL -->
    <div class="tab-content active" id="tab-curl">
        <div class="code-block">
            <span class="code-lang">bash</span>
            <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
            <pre><span style="color:#94a3b8;"># Basic Connect</span>
curl -X POST <?php echo APP_URL; ?>/api/connect.php \
  -H "Content-Type: application/json" \
  -d '{"license":"ML-A3B4C5","device":"ANDROID_ABC123XYZ"}'

<span style="color:#94a3b8;"># Game-Specific (PUBG)</span>
curl -X POST <?php echo APP_URL; ?>/api/custom/pubg-connect \
  -d 'game=PUBG&user_key=ML-A3B4C5&serial=ANDROID_ABC123XYZ'

<span style="color:#94a3b8;"># Health Check</span>
curl <?php echo APP_URL; ?>/api/health.php

<span style="color:#94a3b8;"># Version Check</span>
curl <?php echo APP_URL; ?>/api/version.php

<span style="color:#94a3b8;"># Get Features by Tier</span>
curl <?php echo APP_URL; ?>/api/cheat/features.php?tier=vip

<span style="color:#94a3b8;"># File Upload</span>
curl -X POST <?php echo APP_URL; ?>/api/upload.php \
  -F "file=@config.json" \
  -F "auth_mode=license" \
  -F "license_key=ML-A3B4C5"</pre>
        </div>
    </div>

    <!-- Python -->
    <div class="tab-content" id="tab-python">
        <div class="code-block">
            <span class="code-lang">python</span>
            <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
            <pre><span style="color:#a855f7;">import</span> requests
<span style="color:#a855f7;">import</span> hashlib

BASE_URL = <span class="json-str">"<?php echo APP_URL; ?>"</span>
SECRET  = <span class="json-str">"px9k2m5n8q1r4s7t0u3v6w9x2y5z8a1b4c7d0e3f"</span>

<span style="color:#94a3b8;"># ── Connect ──</span>
<span style="color:#a855f7;">def</span> <span style="color:#ff6b9d;">connect</span>(license_key, device_id):
    resp = requests.post(f<span class="json-str">"{BASE_URL}/api/connect.php"</span>, json={
        <span class="json-str">"license"</span>: license_key,
        <span class="json-str">"device"</span>:  device_id
    })
    data = resp.json()

    <span style="color:#a855f7;">if</span> data[<span class="json-str">"status"</span>] == <span class="json-str">"success"</span>:
        print(f<span class="json-str">"✅ Connected! Tier: {data['tier']}"</span>)
        print(f<span class="json-str">"   Features: {data['features']}"</span>)
        print(f<span class="json-str">"   Expires: {data['expires_at']}"</span>)
        <span style="color:#a855f7;">return</span> data
    <span style="color:#a855f7;">else</span>:
        print(f<span class="json-str">"❌ Error: {data['error_code']} - {data['message']}"</span>)
        <span style="color:#a855f7;">return</span> <span class="json-bool">None</span>

<span style="color:#94a3b8;"># ── Verify Seal ──</span>
<span style="color:#a855f7;">def</span> <span style="color:#ff6b9d;">verify_seal</span>(response, device_id):
    raw = response[<span class="json-str">"license"</span>] + device_id + str(response[<span class="json-str">"rng"</span>]) + SECRET
    expected = hashlib.md5(raw.encode()).hexdigest()
    <span style="color:#a855f7;">return</span> expected == response.get(<span class="json-str">"seal"</span>, <span class="json-str">""</span>)

<span style="color:#94a3b8;"># ── Usage ──</span>
result = connect(<span class="json-str">"ML-A3B4C5"</span>, <span class="json-str">"ANDROID_ABC123XYZ"</span>)</pre>
        </div>
    </div>

    <!-- Kotlin (Android) -->
    <div class="tab-content" id="tab-kotlin">
        <div class="code-block">
            <span class="code-lang">kotlin</span>
            <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
            <pre><span style="color:#a855f7;">import</span> okhttp3.*
<span style="color:#a855f7;">import</span> org.json.JSONObject
<span style="color:#a855f7;">import</span> java.security.MessageDigest

<span style="color:#94a3b8;">// ── Config ──</span>
<span style="color:#a855f7;">val</span> BASE_URL = <span class="json-str">"<?php echo APP_URL; ?>"</span>
<span style="color:#a855f7;">val</span> SECRET   = <span class="json-str">"px9k2m5n8q1r4s7t0u3v6w9x2y5z8a1b4c7d0e3f"</span>
<span style="color:#a855f7;">val</span> client   = OkHttpClient()

<span style="color:#94a3b8;">// ── Connect ──</span>
<span style="color:#a855f7;">fun</span> <span style="color:#ff6b9d;">connect</span>(license: String, device: String): JSONObject? {
    <span style="color:#a855f7;">val</span> body = JSONObject().apply {
        put(<span class="json-str">"license"</span>, license)
        put(<span class="json-str">"device"</span>, device)
    }
    <span style="color:#a855f7;">val</span> request = Request.Builder()
        .url(<span class="json-str">"$BASE_URL/api/connect.php"</span>)
        .post(body.toString().toRequestBody(<span class="json-str">"application/json"</span>.toMediaType()))
        .build()

    <span style="color:#a855f7;">val</span> response = client.newCall(request).execute()
    <span style="color:#a855f7;">return</span> JSONObject(response.body?.string() ?: <span class="json-str">""</span>)
}

<span style="color:#94a3b8;">// ── Verify Seal ──</span>
<span style="color:#a855f7;">fun</span> <span style="color:#ff6b9d;">verifySeal</span>(json: JSONObject, device: String): Boolean {
    <span style="color:#a855f7;">val</span> raw = json.getString(<span class="json-str">"license"</span>) + device +
             json.getLong(<span class="json-str">"rng"</span>).toString() + SECRET
    <span style="color:#a855f7;">val</span> md5 = MessageDigest.getInstance(<span class="json-str">"MD5"</span>)
        .digest(raw.toByteArray())
        .joinToString(<span class="json-str">""</span>) { <span class="json-str">"%02x"</span>.format(it) }
    <span style="color:#a855f7;">return</span> md5 == json.optString(<span class="json-str">"seal"</span>)
}

<span style="color:#94a3b8;">// ── Usage ──</span>
<span style="color:#a855f7;">val</span> result = connect(<span class="json-str">"ML-A3B4C5"</span>, <span class="json-str">"ANDROID_ABC123XYZ"</span>)
result?.let {
    <span style="color:#a855f7;">if</span> (it.getString(<span class="json-str">"status"</span>) == <span class="json-str">"success"</span>) {
        Log.d(<span class="json-str">"License"</span>, <span class="json-str">"Tier: ${it.getString("tier")}"</span>)
    }
}</pre>
        </div>
    </div>

    <!-- C# -->
    <div class="tab-content" id="tab-csharp">
        <div class="code-block">
            <span class="code-lang">csharp</span>
            <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
            <pre><span style="color:#a855f7;">using</span> System;
<span style="color:#a855f7;">using</span> System.Net.Http;
<span style="color:#a855f7;">using</span> System.Text;
<span style="color:#a855f7;">using</span> System.Text.Json;
<span style="color:#a855f7;">using</span> System.Security.Cryptography;

<span style="color:#94a3b8;">// ── Config ──</span>
<span style="color:#a855f7;">const string</span> BASE_URL = <span class="json-str">"<?php echo APP_URL; ?>"</span>;
<span style="color:#a855f7;">const string</span> SECRET   = <span class="json-str">"px9k2m5n8q1r4s7t0u3v6w9x2y5z8a1b4c7d0e3f"</span>;
<span style="color:#a855f7;">static</span> HttpClient client = <span style="color:#a855f7;">new</span> HttpClient();

<span style="color:#94a3b8;">// ── Connect ──</span>
<span style="color:#a855f7;">static async</span> Task&lt;JsonElement?&gt; Connect(<span style="color:#a855f7;">string</span> license, <span style="color:#a855f7;">string</span> device) {
    <span style="color:#a855f7;">var</span> body = JsonSerializer.Serialize(<span style="color:#a855f7;">new</span> { license, device });
    <span style="color:#a855f7;">var</span> content = <span style="color:#a855f7;">new</span> StringContent(body, Encoding.UTF8, <span class="json-str">"application/json"</span>);
    <span style="color:#a855f7;">var</span> resp = <span style="color:#a855f7;">await</span> client.PostAsync($<span class="json-str">"{BASE_URL}/api/connect.php"</span>, content);
    <span style="color:#a855f7;">var</span> json = <span style="color:#a855f7;">await</span> resp.Content.ReadAsStringAsync();
    <span style="color:#a855f7;">return</span> JsonSerializer.Deserialize&lt;JsonElement&gt;(json);
}

<span style="color:#94a3b8;">// ── Verify Seal ──</span>
<span style="color:#a855f7;">static string</span> Md5Hash(<span style="color:#a855f7;">string</span> input) {
    <span style="color:#a855f7;">using var</span> md5 = MD5.Create();
    <span style="color:#a855f7;">var</span> bytes = md5.ComputeHash(Encoding.UTF8.GetBytes(input));
    <span style="color:#a855f7;">return</span> BitConverter.ToString(bytes).Replace(<span class="json-str">"-"</span>, <span class="json-str">""</span>).ToLower();
}

<span style="color:#94a3b8;">// ── Usage ──</span>
<span style="color:#a855f7;">var</span> result = <span style="color:#a855f7;">await</span> Connect(<span class="json-str">"ML-A3B4C5"</span>, <span class="json-str">"ANDROID_ABC123XYZ"</span>);
Console.WriteLine($<span class="json-str">"Status: {result?.GetProperty("status").GetString()}"</span>);</pre>
        </div>
    </div>

    <!-- Java -->
    <div class="tab-content" id="tab-java">
        <div class="code-block">
            <span class="code-lang">java</span>
            <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
            <pre><span style="color:#a855f7;">import</span> java.net.http.*;
<span style="color:#a855f7;">import</span> java.security.MessageDigest;
<span style="color:#a855f7;">import</span> java.net.URI;

<span style="color:#94a3b8;">// ── Config ──</span>
<span style="color:#a855f7;">static final</span> String BASE_URL = <span class="json-str">"<?php echo APP_URL; ?>"</span>;
<span style="color:#a855f7;">static final</span> String SECRET   = <span class="json-str">"px9k2m5n8q1r4s7t0u3v6w9x2y5z8a1b4c7d0e3f"</span>;
<span style="color:#a855f7;">static final</span> HttpClient client = HttpClient.newHttpClient();

<span style="color:#94a3b8;">// ── Connect ──</span>
<span style="color:#a855f7;">public static</span> String connect(String license, String device) <span style="color:#a855f7;">throws</span> Exception {
    String body = String.format(
        <span class="json-str">"{\"license\":\"%s\",\"device\":\"%s\"}"</span>, license, device);
    HttpRequest request = HttpRequest.newBuilder()
        .uri(URI.create(BASE_URL + <span class="json-str">"/api/connect.php"</span>))
        .header(<span class="json-str">"Content-Type"</span>, <span class="json-str">"application/json"</span>)
        .POST(HttpRequest.BodyPublishers.ofString(body))
        .build();
    <span style="color:#a855f7;">return</span> client.send(request, HttpResponse.BodyHandlers.ofString()).body();
}

<span style="color:#94a3b8;">// ── Usage ──</span>
String response = connect(<span class="json-str">"ML-A3B4C5"</span>, <span class="json-str">"ANDROID_ABC123XYZ"</span>);
System.out.println(response);</pre>
        </div>
    </div>

    <!-- PHP -->
    <div class="tab-content" id="tab-php">
        <div class="code-block">
            <span class="code-lang">php</span>
            <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
            <pre><span style="color:#94a3b8;">&lt;?php</span>
<span style="color:#a855f7;">$BASE_URL</span> = <span class="json-str">"<?php echo APP_URL; ?>"</span>;
<span style="color:#a855f7;">$SECRET</span>   = <span class="json-str">"px9k2m5n8q1r4s7t0u3v6w9x2y5z8a1b4c7d0e3f"</span>;

<span style="color:#94a3b8;">// ── Connect ──</span>
<span style="color:#a855f7;">function</span> <span style="color:#ff6b9d;">connect</span>(<span style="color:#a855f7;">$license</span>, <span style="color:#a855f7;">$device</span>) {
    <span style="color:#a855f7;">global</span> $BASE_URL;
    <span style="color:#a855f7;">$ch</span> = curl_init($BASE_URL . <span class="json-str">'/api/connect.php'</span>);
    curl_setopt_array($ch, [
        CURLOPT_POST           => <span style="color:#a855f7;">true</span>,
        CURLOPT_POSTFIELDS     => json_encode([
            <span class="json-str">'license'</span> => $license,
            <span class="json-str">'device'</span>  => $device,
        ]),
        CURLOPT_HTTPHEADER     => [<span class="json-str">'Content-Type: application/json'</span>],
        CURLOPT_RETURNTRANSFER => <span style="color:#a855f7;">true</span>,
    ]);
    <span style="color:#a855f7;">$response</span> = json_decode(curl_exec($ch), <span style="color:#a855f7;">true</span>);
    curl_close($ch);
    <span style="color:#a855f7;">return</span> $response;
}

<span style="color:#94a3b8;">// ── Usage ──</span>
$result = connect(<span class="json-str">'ML-A3B4C5'</span>, <span class="json-str">'ANDROID_ABC123XYZ'</span>);
<span style="color:#a855f7;">if</span> ($result[<span class="json-str">'status'</span>] === <span class="json-str">'success'</span>) {
    echo <span class="json-str">"✅ Tier: "</span> . $result[<span class="json-str">'tier'</span>] . <span class="json-str">"\n"</span>;
    echo <span class="json-str">"   Features: "</span> . implode(<span class="json-str">', '</span>, $result[<span class="json-str">'features'</span>]) . <span class="json-str">"\n"</span>;
} <span style="color:#a855f7;">else</span> {
    echo <span class="json-str">"❌ "</span> . $result[<span class="json-str">'error_code'</span>] . <span class="json-str">"\n"</span>;
}</pre>
        </div>
    </div>
</div>

<!-- STEP 6: OTHER ENDPOINTS -->
<div class="guide-section">
    <h3><span class="step-num">6</span> Built-in Endpoints</h3>
    <p style="color:#94a3b8;margin-bottom:12px;">Endpoints bawaan yang langsung bisa dipake.</p>

    <div class="endpoint-card">
        <span class="endpoint-method method-post">POST</span>
        <span class="endpoint-url">/api/connect.php</span>
        <span class="endpoint-desc">License connect (universal)</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-get">GET</span>
        <span class="endpoint-url">/api/health.php</span>
        <span class="endpoint-desc">Health check — {"status":"ok"}</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-get">GET</span>
        <span class="endpoint-url">/api/version.php</span>
        <span class="endpoint-desc">Version info</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-get">GET</span>
        <span class="endpoint-url">/api/config.php</span>
        <span class="endpoint-desc">Config links + download</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-post">POST</span>
        <span class="endpoint-url">/api/device-report.php</span>
        <span class="endpoint-desc">Report device metadata</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-post">POST</span>
        <span class="endpoint-url">/api/upload.php</span>
        <span class="endpoint-desc">File upload (auth required)</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-get">GET</span>
        <span class="endpoint-url">/api/game/presets.php</span>
        <span class="endpoint-desc">List game presets</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-get">GET</span>
        <span class="endpoint-url">/api/cheat/features.php?tier=vip</span>
        <span class="endpoint-desc">Get features per tier</span>
    </div>
    <div class="endpoint-card">
        <span class="endpoint-method method-post">POST</span>
        <span class="endpoint-url">/api/cheat/report.php</span>
        <span class="endpoint-desc">Cheat usage report</span>
    </div>

    <div class="info-box">
        <strong>🌐 Custom Endpoints:</strong> Admin bisa buat endpoint custom sendiri dari halaman <strong>Endpoints</strong> di admin panel. Endpoint custom diakses via <code>/api/custom/{nama-endpoint}</code>
    </div>
</div>

<!-- STEP 7: CUSTOM ENDPOINTS -->
<div class="guide-section">
    <h3><span class="step-num">7</span> Custom Endpoints — Buat Sendiri</h3>
    <p style="color:#94a3b8;margin-bottom:12px;">Admin bisa buat endpoint dengan response custom + placeholder variables.</p>

    <h4 style="color:#e2e8f0;margin:16px 0 8px;">📝 Available Placeholders:</h4>
    <table class="feature-table">
        <thead>
            <tr><th>Placeholder</th><th>Deskripsi</th><th>Contoh</th></tr>
        </thead>
        <tbody>
            <tr><td><code>{seal}</code></td><td>MD5 hash validasi</td><td>8b3d18363278...</td></tr>
            <tr><td><code>{token}</code></td><td>Session token unik</td><td>VIP-8B3D1836-67A1B2C3</td></tr>
            <tr><td><code>{rng}</code></td><td>Timestamp random</td><td>1788022514</td></tr>
            <tr><td><code>{tier}</code></td><td>Tier license</td><td>vip</td></tr>
            <tr><td><code>{license}</code></td><td>License key</td><td>ML-A3B4C5</td></tr>
            <tr><td><code>{device_id}</code></td><td>Device ID</td><td>ANDROID_ABC123</td></tr>
            <tr><td><code>{expires_at}</code></td><td>Tanggal expired</td><td>2026-12-31 23:59:59</td></tr>
            <tr><td><code>{expire_date}</code></td><td>Expired (general)</td><td>2026-12-31 23:59:59</td></tr>
            <tr><td><code>{expire_date_mlbb}</code></td><td>Expired MLBB format</td><td>31 - Dec - 2026 12:00:00</td></tr>
            <tr><td><code>{features_json}</code></td><td>Features JSON array</td><td>["esp","wallhack"]</td></tr>
            <tr><td><code>{vip_status}</code></td><td>1 atau 0</td><td>1</td></tr>
            <tr><td><code>{server_name}</code></td><td>Nama server</td><td>EU Main</td></tr>
            <tr><td><code>{game_name}</code></td><td>Nama game</td><td>Mobile Legends</td></tr>
            <tr><td><code>{tool_name}</code></td><td>Nama cheat tool</td><td>herz-kimmy</td></tr>
            <tr><td><code>{max_devices}</code></td><td>Batas device</td><td>3</td></tr>
            <tr><td><code>{devices_used}</code></td><td>Device terpakai</td><td>1</td></tr>
            <tr><td><code>{now_date}</code></td><td>Tanggal sekarang</td><td>31-Aug-2026 19:17</td></tr>
            <tr><td><code>{username}</code></td><td>Username admin</td><td>admin</td></tr>
        </tbody>
    </table>

    <h4 style="color:#e2e8f0;margin:16px 0 8px;">🛠️ Cara Buat Custom Endpoint:</h4>
    <div class="success-box">
        <strong>1.</strong> Login admin → klik <strong>🌐 Endpoints</strong><br>
        <strong>2.</strong> Klik <strong>+ Add Endpoint</strong><br>
        <strong>3.</strong> Isi:<br>
        &nbsp;&nbsp;- <strong>Name:</strong> PUBG Connect<br>
        &nbsp;&nbsp;- <strong>Path:</strong> /custom/pubg-connect<br>
        &nbsp;&nbsp;- <strong>Method:</strong> POST<br>
        &nbsp;&nbsp;- <strong>Auth Mode:</strong> license<br>
        &nbsp;&nbsp;- <strong>Response Body:</strong> paste JSON template dengan placeholders<br>
        <strong>4.</strong> Klik <strong>Save</strong><br>
        <strong>5.</strong> Test: <code>POST /api/custom/pubg-connect</code>
    </div>

    <h4 style="color:#e2e8f0;margin:16px 0 8px;">📋 Template Contoh:</h4>
    <div class="code-block">
        <span class="code-lang">json — Custom Endpoint Response</span>
        <button class="copy-btn" onclick="copyCode(this)">📋 Copy</button>
        <pre>{
  <span class="json-key">"status"</span>: <span class="json-str">"success"</span>,
  <span class="json-key">"ok"</span>: <span class="json-bool">true</span>,
  <span class="json-key">"seal"</span>: <span class="json-str">"{seal}"</span>,
  <span class="json-key">"token"</span>: <span class="json-str">"{token}"</span>,
  <span class="json-key">"rng"</span>: <span class="json-str">"{rng}"</span>,
  <span class="json-key">"tier"</span>: <span class="json-str">"{tier}"</span>,
  <span class="json-key">"tittle"</span>: <span class="json-str">"{game_name}"</span>,
  <span class="json-key">"expired"</span>: <span class="json-str">"{expire_date_mlbb}"</span>,
  <span class="json-key">"server"</span>: {
    <span class="json-key">"name"</span>: <span class="json-str">"{server_name}"</span>,
    <span class="json-key">"code"</span>: <span class="json-str">"eu-main"</span>
  },
  <span class="json-key">"features"</span>: {features_json},
  <span class="json-key">"vip"</span>: <span class="json-str">"{vip_status}"</span>,
  <span class="json-key">"max_devices"</span>: <span class="json-str">"{max_devices}"</span>,
  <span class="json-key">"devices_used"</span>: <span class="json-str">"{devices_used}"</span>
}</pre>
    </div>
</div>

<!-- QUICK REFERENCE -->
<div class="guide-section" style="border-color:#ff6b9d44;">
    <h3>⚡ Quick Reference Card</h3>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;margin-top:16px;">
        <div style="background:#0d0b1a;border-radius:10px;padding:16px;border:1px solid #2d2450;">
            <h4 style="color:#ff6b9d;margin-bottom:8px;">🔑 License Format</h4>
            <code style="color:#e2e8f0;font-size:14px;">PREFIX-XXXXXX</code>
            <p style="color:#94a3b8;font-size:12px;margin-top:6px;">ML-A3B4C5, FF-X7Y8Z2, PUBG-K9M2N4</p>
        </div>
        <div style="background:#0d0b1a;border-radius:10px;padding:16px;border:1px solid #2d2450;">
            <h4 style="color:#38bdf8;margin-bottom:8px;">🌐 Base URL</h4>
            <code style="color:#e2e8f0;font-size:14px;"><?php echo APP_URL; ?></code>
            <p style="color:#94a3b8;font-size:12px;margin-top:6px;">Semua endpoint prefix ini</p>
        </div>
        <div style="background:#0d0b1a;border-radius:10px;padding:16px;border:1px solid #2d2450;">
            <h4 style="color:#a855f7;margin-bottom:8px;">🛡️ Secret Key</h4>
            <code style="color:#e2e8f0;font-size:12px;">px9k2m5n8q...3f</code>
            <p style="color:#94a3b8;font-size:12px;margin-top:6px;">Buat verifikasi seal MD5</p>
        </div>
        <div style="background:#0d0b1a;border-radius:10px;padding:16px;border:1px solid #2d2450;">
            <h4 style="color:#22c55e;margin-bottom:8px;">📱 Device ID</h4>
            <code style="color:#e2e8f0;font-size:14px;">Android ID / IMEI</code>
            <p style="color:#94a3b8;font-size:12px;margin-top:6px;">Unik per device, string</p>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Tab switching
function switchTab(tabName) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tabName).classList.add('active');
    event.target.classList.add('active');
}

// Copy code
function copyCode(btn) {
    const pre = btn.parentElement.querySelector('pre');
    const text = pre.innerText;
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.textContent;
        btn.textContent = '✅ Copied!';
        setTimeout(() => btn.textContent = orig, 2000);
    });
}
</script>
