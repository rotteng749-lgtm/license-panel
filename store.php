<?php
/* ═══════════════════════════════════════════════════════
   Store — Public Product Page (putramode.store style)
   Shows game products with pricing tiers + stock
   ═══════════════════════════════════════════════════════ */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$db = db();

/* ── Get products from tiers table ── */
$products = array();
try {
    $stmt = $db->query('SELECT * FROM tiers ORDER BY sort_order ASC, price ASC');
    $products = $stmt->fetchAll();
} catch (Exception $e) { /* fallback */ }

/* ── Get settings ── */
$site_name = get_setting('site_name', 'Store');
$site_version = get_setting('site_version', '1.0.0');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($site_name); ?></title>
<style>
  :root{--bg:#0f1115;--card:#1a1d24;--card2:#21252e;--border:#2a2e38;--text:#eee;--muted:#8a8f99;--accent:#4f7cff;--accent2:#3d63d6;--green:#7eeb8f;--yellow:#f5c563;--red:#ff8080;--pink:#ff6b9d;--purple:#a855f7}
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:system-ui,-apple-system,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;padding:0 16px 60px}

  /* ── Header ── */
  header{max-width:900px;margin:0 auto;padding:32px 0 8px;text-align:center}
  header h1{font-size:28px;margin:0;background:linear-gradient(135deg,var(--accent),var(--purple));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
  header p{color:var(--muted);font-size:14px;margin:8px 0 0}
  .badge{display:inline-block;background:linear-gradient(135deg,var(--pink),var(--purple));color:#fff;font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;margin-top:10px}

  /* ── Grid ── */
  .wrap{max-width:900px;margin:0 auto}
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;margin-top:20px}

  /* ── Card ── */
  .card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;transition:all .3s ease}
  .card:hover{border-color:var(--accent);transform:translateY(-2px);box-shadow:0 8px 32px rgba(79,124,255,.15)}
  .card h3{margin:0 0 14px;font-size:17px;display:flex;align-items:center;gap:8px}
  .card h3 .icon{font-size:22px}

  /* ── Duration rows ── */
  .durs{display:flex;flex-direction:column;gap:8px}
  .dur{display:flex;align-items:center;justify-content:space-between;background:var(--card2);border-radius:10px;padding:10px 14px;transition:all .2s}
  .dur:hover{background:#282c36}
  .dur-info{display:flex;flex-direction:column;gap:2px}
  .dur-label{font-size:13px;font-weight:600}
  .dur-price{font-size:12px;color:var(--muted)}
  .dur-stock{font-size:11px;margin-top:2px;font-weight:600}
  .stock-ok{color:var(--green)}
  .stock-low{color:var(--yellow)}
  .stock-empty{color:var(--red)}

  /* ── Buy button ── */
  .btn-buy{background:linear-gradient(135deg,var(--accent),var(--purple));color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap;transition:all .2s}
  .btn-buy:hover{transform:scale(1.05);box-shadow:0 4px 16px rgba(79,124,255,.3)}
  .btn-buy:active{transform:scale(.98)}
  .btn-buy:disabled{background:var(--card2);color:#555;cursor:not-allowed;transform:none;box-shadow:none}

  /* ── Footer ── */
  footer{max-width:900px;margin:40px auto 0;text-align:center;color:var(--muted);font-size:12px;padding:20px 0;border-top:1px solid var(--border)}
  footer a{color:var(--accent);text-decoration:none}

  /* ── Floating particles ── */
  .particles{position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;overflow:hidden;z-index:-1}
  .particle{position:absolute;width:4px;height:4px;background:var(--accent);border-radius:50%;opacity:.15;animation:float-up linear infinite}
  @keyframes float-up{0%{transform:translateY(100vh) scale(0);opacity:0}10%{opacity:.15}90%{opacity:.15}100%{transform:translateY(-10vh) scale(1);opacity:0}}

  /* ── Toast ── */
  .toast{position:fixed;bottom:20px;right:20px;background:var(--card);border:1px solid var(--accent);border-radius:12px;padding:12px 20px;color:var(--text);font-size:13px;display:none;z-index:999;animation:slideIn .3s ease}
  @keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
</style>
</head>
<body>

<!-- Particles -->
<div class="particles" id="particles"></div>

<div class="wrap">
  <header>
    <h1>🎮 <?php echo htmlspecialchars($site_name); ?></h1>
    <p>Pilih produk dan durasi, bayar via QRIS, key terkirim otomatis.</p>
    <span class="badge">v<?php echo htmlspecialchars($site_version); ?></span>
  </header>

  <?php if (empty($products)): ?>
  <div style="text-align:center;padding:60px 20px;color:var(--muted)">
    <div style="font-size:48px;margin-bottom:16px">📦</div>
    <h3 style="margin-bottom:8px">Belum ada produk</h3>
    <p style="font-size:14px">Tambahkan tier/produk dari admin panel.</p>
    <a href="index.php" style="display:inline-block;margin-top:16px;background:var(--accent);color:#fff;padding:10px 24px;border-radius:10px;text-decoration:none;font-weight:600;font-size:14px">Admin Login →</a>
  </div>
  <?php else: ?>

  <!-- Group by game_name if available -->
  <?php
  $grouped = array();
  foreach ($products as $p) {
      $group = $p['tier_key'] ?: 'Produk';
      $grouped[$group][] = $p;
  }
  ?>

  <?php foreach ($grouped as $group_name => $items): ?>
  <div class="section-title"><?php echo htmlspecialchars($group_name); ?></div>
  <div class="grid">
    <?php foreach ($items as $item): ?>
    <div class="card">
      <h3><span class="icon">🎫</span> <?php echo htmlspecialchars($item['tier_key']); ?></h3>
      <div class="durs">
        <div class="dur">
          <div class="dur-info">
            <span class="dur-label"><?php echo htmlspecialchars($item['tier_key']); ?></span>
            <span class="dur-price">
              Rp<?php echo number_format($item['price'] ?? 0, 0, ',', '.'); ?>
              <?php if (!empty($item['duration_days'])): ?>
                · <?php echo (int)$item['duration_days']; ?> Hari
              <?php endif; ?>
            </span>
            <?php if (($item['stock'] ?? 0) > 0): ?>
              <span class="dur-stock stock-ok">Stok: <?php echo (int)$item['stock']; ?></span>
            <?php else: ?>
              <span class="dur-stock stock-empty">Stok habis</span>
            <?php endif; ?>
          </div>
          <?php if (($item['stock'] ?? 0) > 0): ?>
            <button class="btn-buy" onclick="buyTier('<?php echo htmlspecialchars($item['tier_key']); ?>', <?php echo (int)($item['id'] ?? 0); ?>)">Beli</button>
          <?php else: ?>
            <button class="btn-buy" disabled>Habis</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>

  <?php endif; ?>
</div>

<footer>
  <p>Powered by <a href="#">License Panel</a> · v<?php echo htmlspecialchars($site_version); ?></p>
  <p style="margin-top:4px">Support: WhatsApp / Telegram</p>
</footer>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
// Particles
(function(){
  const c=document.getElementById('particles');
  for(let i=0;i<20;i++){
    const p=document.createElement('div');
    p.className='particle';
    p.style.left=Math.random()*100+'%';
    p.style.animationDuration=(8+Math.random()*12)+'s';
    p.style.animationDelay=Math.random()*8+'s';
    p.style.width=p.style.height=(2+Math.random()*4)+'px';
    c.appendChild(p);
  }
})();

// Buy handler
function buyTier(name, id){
  window.location.href='checkout.php?tier_id='+id;
}

// Toast
function showToast(msg){
  const t=document.getElementById('toast');
  t.textContent=msg;
  t.style.display='block';
  setTimeout(()=>{t.style.display='none'},3000);
}
</script>
</body>
</html>
