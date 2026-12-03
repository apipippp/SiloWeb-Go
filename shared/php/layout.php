<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Membangun URL aset per modul dengan auto cache-busting berdasarkan filemtime().
 */
function silo_asset(string $modul, string $file): string
{
    $full = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $modul . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . $file;
    $ver = is_file($full) ? (string)filemtime($full) : '1';
    return "/assets/{$modul}/{$file}?v={$ver}";
}

/**
 * Merender kerangka utama aplikasi (sidebar, SVG sprite, bottom-nav, dan script klien API).
 *
 * @param array{
 *   title: string,
 *   active: string,
 *   content: string,
 *   styles?: array<int, string>,
 *   scripts?: array<int, string>,
 * } $page
 */
function silo_render_layout(array $page): void
{
    $cfg     = silo_config();
    $title   = $page['title'] ?? 'Silo SCM Monitor';
    $active  = $page['active'] ?? '';
    $content = $page['content'] ?? '';
    $styles  = $page['styles'] ?? [];
    $scripts = $page['scripts'] ?? [];

    $menu = [
        ['url' => '/',        'ikon' => 'ic-grid',    'label' => 'Ringkasan',         'short' => 'Ringkasan', 'key' => 'ringkasan'],
        ['url' => '/riwayat', 'ikon' => 'ic-package', 'label' => 'Riwayat tracking',  'short' => 'Riwayat',   'key' => 'riwayat'],
        ['url' => '/kendali', 'ikon' => 'ic-sliders', 'label' => 'Kendali perangkat', 'short' => 'Kendali',   'key' => 'kendali'],
        ['url' => '/kamera',  'ikon' => 'ic-scan',    'label' => 'Lihat Kamera',      'short' => 'Kamera',    'key' => 'kamera'],
    ];
    ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#a78bfa">
    <title><?= h($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(silo_asset('shared', 'base.css')) ?>">
    <?php foreach ($styles as $href): ?>
    <link rel="stylesheet" href="<?= h($href) ?>">
    <?php endforeach; ?>
</head>
<body>
<svg xmlns="http://www.w3.org/2000/svg" class="icon-sprite" aria-hidden="true" focusable="false">
    <symbol id="ic-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
    <symbol id="ic-wind" viewBox="0 0 24 24"><path d="M3 8h12a3 3 0 1 0-3-3"/><path d="M2 12h18a3 3 0 1 1-3 3"/><path d="M4 16h7a3 3 0 1 1-3 3"/></symbol>
    <symbol id="ic-package" viewBox="0 0 24 24"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="M3 7v10l9 5 9-5V7"/><path d="M12 12v10"/></symbol>
    <symbol id="ic-fan" viewBox="0 0 24 24"><path d="M12 12c-1.5-2.5-1.2-8 2-9 2-.6 4 1 4 3 0 2-2.7 4.2-6 6Z"/><path d="M12 12c2.9 0 7.6 2.6 7.4 5.9-.2 2.1-2.5 3.2-4.3 2.3C13.4 19.4 12 16 12 12Z"/><path d="M12 12c-1.4 2.5-6.1 5.3-8.5 3.4-1.6-1.3-1.4-3.8.4-4.7C5.7 9.9 9.1 10.4 12 12Z"/><circle cx="12" cy="12" r="2"/></symbol>
    <symbol id="ic-cpu" viewBox="0 0 24 24"><rect x="5" y="5" width="14" height="14" rx="2"/><path d="M9 9h6v6H9zM9 1v4m6-4v4M9 19v4m6-4v4M1 9h4m-4 6h4m14-6h4m-4 6h4"/></symbol>
    <symbol id="ic-box" viewBox="0 0 24 24"><path d="m3 6 9-4 9 4v12l-9 4-9-4V6Z"/><path d="m3 6 9 4 9-4M12 10v12"/></symbol>
    <symbol id="ic-scan" viewBox="0 0 24 24"><path d="M4 8V5a1 1 0 0 1 1-1h3m8 0h3a1 1 0 0 1 1 1v3m0 8v3a1 1 0 0 1-1 1h-3m-8 0H5a1 1 0 0 1-1-1v-3M4 12h16"/></symbol>
    <symbol id="ic-arrow-right" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
    <symbol id="ic-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5m6 6-6-6 6-6"/></symbol>
    <symbol id="ic-sliders" viewBox="0 0 24 24"><path d="M4 7h9m4 0h3M4 17h3m4 0h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/></symbol>
    <symbol id="ic-eye" viewBox="0 0 24 24"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/></symbol>
</svg>

<div class="app">
    <aside class="sidebar" aria-label="Menu utama">
        <a href="/" class="brand">
            <span class="logo"><svg class="icon"><use href="#ic-cpu"/></svg></span>
            <span class="brand-text"><strong>Silo SCM</strong><small>Go API &amp; PHP Native</small></span>
        </a>
        <span class="menu-label">Menu</span>
        <nav class="menu">
            <?php foreach ($menu as $m): ?>
                <a href="<?= h($m['url']) ?>" title="<?= h($m['label']) ?>" class="nav-link <?= $active === $m['key'] ? 'is-active' : '' ?>">
                    <svg class="icon"><use href="#<?= h($m['ikon']) ?>"/></svg><span><?= h($m['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="device-card">
            <svg class="icon"><use href="#ic-box"/></svg>
            <div><strong>Silo 01</strong><small>Raw material</small></div>
        </div>
        <form method="post" action="/logout" style="margin-top:10px;">
            <button type="submit" title="Keluar dari sesi" style="
                display:flex; align-items:center; gap:8px; width:100%;
                padding:9px 14px; border-radius:12px; cursor:pointer;
                background:#fff; border:1.5px solid #d5c1f7; color:var(--ink);
                font:inherit; font-size:12.5px; font-weight:700;
                transition:border-color .15s, box-shadow .15s;">
                <svg class="icon" style="width:16px;height:16px;"><use href="#ic-cpu"/></svg>
                <span>Keluar (<?= h(silo_current_operator() ?? '') ?>)</span>
            </button>
        </form>
    </aside>

    <main class="main"><?= $content ?></main>

    <nav class="bottom-nav" aria-label="Menu bawah">
        <?php foreach ($menu as $m): ?>
            <a href="<?= h($m['url']) ?>" class="<?= $active === $m['key'] ? 'is-active' : '' ?>">
                <svg class="icon"><use href="#<?= h($m['ikon']) ?>"/></svg><span><?= h($m['short']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</div>

<script src="https://cdn.jsdelivr.net/npm/axios@1/dist/axios.min.js"></script>
<script>
window.SILO_CONFIG = <?= json_encode([
    'apiUrl'      => $cfg['api_public_url'],
    'camUrl'      => $cfg['cam_public_url'],
], JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= h(silo_asset('shared', 'silo.js')) ?>"></script>
<?php foreach ($scripts as $src): ?>
<script src="<?= h($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}
