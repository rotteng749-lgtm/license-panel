<?php
/* © 2026 Panxcz & Freebuff — ✨ Waifu Sidebar ✨ */
$sidebar_items = array(
    array('key' => 'dashboard',    'label' => '✨ Dashboard',    'url' => 'dashboard.php'),
    array('key' => 'licenses',     'label' => '🔑 Licenses',     'url' => 'licenses.php'),
    array('key' => 'endpoints',    'label' => '🌐 Endpoints',    'url' => 'endpoints.php'),
    array('key' => 'games',        'label' => '🎮 Games',        'url' => 'games.php'),
    array('key' => 'connect-guide','label' => '🔌 Connect Guide', 'url' => 'connect-guide.php'),
    array('key' => 'users',        'label' => '👥 Users',        'url' => 'users.php'),
    array('key' => 'logs',         'label' => '📋 Logs',         'url' => 'logs.php'),
    array('key' => 'settings',     'label' => '⚙️ Settings',     'url' => 'settings.php'),
    array('key' => 'profile',      'label' => '👤 Profile',      'url' => 'profile.php'),
);
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">🐙</span>
        <span class="brand-text">License Panel</span>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($sidebar_items as $item): ?>
            <a href="<?php echo $item['url']; ?>" class="nav-item <?php echo $active_page === $item['key'] ? 'active' : ''; ?>">
                <?php echo $item['label']; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <small>v<?php echo APP_VERSION; ?> — Panxcz & Freebuff</small>
    </div>
</aside>
<script>
document.getElementById('menuToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>
<style>
@keyframes sakuraFloat {
    0% { transform: translateY(-20px) rotate(0deg); opacity: 0; }
    10% { opacity: 0.5; }
    90% { opacity: 0.5; }
    100% { transform: translateY(100vh) rotate(720deg); opacity: 0; }
}
</style>
