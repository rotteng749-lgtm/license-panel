<?php
/* ═══════════════════════════════════════════════════════
   Checkout — QRIS Payment Page (putramode.store style)
   ═══════════════════════════════════════════════════════ */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$db = db();

$tier_id = (int)($_GET['tier_id'] ?? 0);
$order_id = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
$status = 'pending';
$message = '';

/* ── Get tier ── */
$tier = null;
if ($tier_id > 0) {
    try {
        $stmt = $db->prepare('SELECT * FROM tiers WHERE id = ?');
        $stmt->execute(array($tier_id));
        $tier = $stmt->fetch();
    } catch (Exception $e) {}
}

if (!$tier) {
    $message = 'Produk tidak ditemukan';
    $status = 'error';
}

/* ── Generate QRIS data (placeholder — integrate Pakasir/QRIS API) ── */
$amount = $tier ? ($tier['price'] ?? 0) : 0;
$qr_data = '';
$merchant_name = get_setting('site_name', 'Store');

/* If Pakasir API configured, create real QR */
$pakasir_key = get_setting('pakasir_api_key', '');
if (!empty($pakasir_key) && $amount > 0) {
    $ch = curl_init('https://qris.website/api/v1/transaction');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => array('Authorization: Bearer ' . $pakasir_key, 'Content-Type: application/json'),
        CURLOPT_POSTFIELDS => json_encode(array(
            'merchant_id' => get_setting('pakasir_merchant', ''),
            'amount'      => $amount,
            'order_id'    => $order_id,
            'customer_name' => 'Customer',
            'customer_email' => 'customer@email.com',
        )),
    ));
    $resp = json_decode(curl_exec($ch), true);
    curl_close($ch);
    if (!empty($resp['data']['qr_string'])) {
        $qr_data = $resp['data']['qr_string'];
    } elseif (!empty($resp['data']['qr_url'])) {
        $qr_data = $resp['data']['qr_url'];
    }
}

/* ── QR Code URL (via API) ── */
$qr_url = '';
if (!empty($qr_data)) {
    $qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($qr_data);
} else {
    /* Placeholder QR */
    $qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode('PANXCZ-' . $order_id . '-' . $amount);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout — <?php echo htmlspecialchars(get_setting('site_name', 'Store')); ?></title>
<style>
  :root{--bg:#0f1115;--card:#1a1d24;--border:#2a2e38;--text:#eee;--muted:#8a8f99;--accent:#4f7cff;--accent2:#3d63d6;--green:#7eeb8f;--yellow:#f5c563;--red:#ff8080;--pink:#ff6b9d;--purple:#a855f7}
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:system-ui,-apple-system,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}

  .box{background:var(--card);border:1px solid var(--border);border-radius:20px;padding:32px;max-width:400px;width:100%;text-align:center;animation:popIn .4s ease}
  @keyframes popIn{from{transform:scale(.9);opacity:0}to{transform:scale(1);opacity:1}}

  .box h2{margin:0 0 4px;font-size:18px}
  .box .sub{color:var(--muted);font-size:13px;margin:0 0 20px}
  .qr-wrap{background:#fff;border-radius:14px;padding:16px;margin:0 auto 20px;display:inline-block}
  .qr-wrap img{display:block;width:220px;height:220px;border-radius:8px}
  .amount{font-size:28px;font-weight:700;margin:8px 0;background:linear-gradient(135deg,var(--accent),var(--purple));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
  .meta{font-size:12px;color:var(--muted);margin-bottom:20px;line-height:1.8}
  .order-id{font-family:monospace;background:var(--card2);padding:4px 10px;border-radius:8px;font-size:11px;display:inline-block;margin-top:4px}
  .status-badge{display:inline-block;padding:6px 16px;border-radius:20px;font-size:12px;font-weight:600;margin-bottom:16px}
  .status-pending{background:#3a2f14;color:var(--yellow);animation:pulse 2s infinite}
  .status-paid{background:#143a1c;color:var(--green)}
  .status-error{background:#3a1414;color:var(--red)}
  @keyframes pulse{0%,100%{opacity:1}50%{opacity:.6}}

  .countdown{font-size:13px;color:var(--muted);margin-top:12px}
  .btn-back{display:inline-block;margin-top:20px;color:var(--accent);text-decoration:none;font-size:13px;font-weight:600;padding:8px 20px;border:1px solid var(--accent);border-radius:10px;transition:all .2s}
  .btn-back:hover{background:var(--accent);color:#fff}

  .note{margin-top:16px;font-size:11px;color:var(--muted);padding:12px;background:var(--card);border:1px solid var(--border);border-radius:10px;text-align:left}
  .note strong{color:var(--yellow)}

  /* Particles */
  .particles{position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;overflow:hidden;z-index:-1}
  .particle{position:absolute;width:4px;height:4px;background:var(--accent);border-radius:50%;opacity:.1;animation:float-up linear infinite}
  @keyframes float-up{0%{transform:translateY(100vh) scale(0);opacity:0}10%{opacity:.1}90%{opacity:.1}100%{transform:translateY(-10vh) scale(1);opacity:0}}
</style>
</head>
<body>

<div class="particles" id="particles"></div>

<div class="box">
  <?php if ($status === 'error'): ?>
    <div class="status-badge status-error">Error</div>
    <h2>Gagal Memuat</h2>
    <p class="sub"><?php echo htmlspecialchars($message); ?></p>
    <a class="btn-back" href="store.php">← Kembali ke katalog</a>

  <?php else: ?>
    <div class="status-badge status-pending">Menunggu Pembayaran</div>
    <h2>Scan QRIS untuk Bayar</h2>
    <p class="sub"><?php echo htmlspecialchars($tier['tier_key'] ?? 'Produk'); ?> · <?php echo ($tier['duration_days'] ?? 0); ?> Hari</p>

    <div class="qr-wrap">
      <img src="<?php echo htmlspecialchars($qr_url); ?>" alt="QR Code" id="qr-img">
    </div>

    <div class="amount">Rp<?php echo number_format($amount, 0, ',', '.'); ?></div>

    <div class="meta">
      Order: <span class="order-id"><?php echo htmlspecialchars($order_id); ?></span>
    </div>

    <div class="countdown" id="countdown"></div>

    <div class="note">
      <strong>⚠️ Catatan:</strong>
      <br>• QR berlaku 15 menit
      <br>• Setelah bayar, key otomatis dikirim
      <br>• Simpan bukti transfer
    </div>

    <a class="btn-back" href="store.php">← Kembali ke katalog</a>
  <?php endif; ?>
</div>

<script>
// Countdown 15 minutes
(function(){
  var remaining = 15 * 60;
  var el = document.getElementById('countdown');
  if(!el) return;
  var timer = setInterval(function(){
    var m = Math.floor(remaining/60);
    var s = remaining%60;
    el.textContent = 'Sisa waktu: '+m+':'+(s<10?'0':'')+s;
    if(remaining <= 0){clearInterval(timer);el.textContent='QR kedaluwarsa';}
    remaining--;
  },1000);
})();

// Particles
(function(){
  var c=document.getElementById('particles');
  for(var i=0;i<15;i++){
    var p=document.createElement('div');
    p.className='particle';
    p.style.left=Math.random()*100+'%';
    p.style.animationDuration=(8+Math.random()*12)+'s';
    p.style.animationDelay=Math.random()*8+'s';
    p.style.width=p.style.height=(2+Math.random()*4)+'px';
    c.appendChild(p);
  }
})();
</script>
</body>
</html>
