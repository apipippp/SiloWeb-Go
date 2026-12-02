<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/shared/php/layout.php';

$kode = isset($kode) ? (string)$kode : '';

ob_start();
?>
<header class="topbar">
    <div>
        <a class="back" href="/riwayat"><svg class="icon"><use href="#ic-arrow-left"/></svg> Riwayat</a>
        <h1 id="det-title"><?= h($kode) ?></h1>
        <p class="muted" id="det-sub">Memuat data…</p>
    </div>
    <span class="pill" id="det-time">—</span>
</header>

<div id="detail-root" data-kode="<?= h($kode) ?>" class="stack-main">
    <section class="card">
        <div class="card-head"><div><span class="kicker">Data batch</span><h2>Detail lengkap</h2></div></div>
        <dl class="fields" id="det-fields"></dl>
        <p class="muted" id="det-status"></p>
    </section>

    <section class="card" id="det-snap-card" style="display:none">
        <div class="card-head"><div><span class="kicker">Tangkapan kamera</span><h2>Screenshot saat barang VALID</h2></div></div>
        <div style="text-align:center">
            <a id="det-snap-link" href="#" target="_blank" rel="noopener">
                <img id="det-snap-img" alt="Snapshot Kamera Barang Valid" style="max-width:100%;max-height:420px;border-radius:12px;border:1px solid #e5d8f7;box-shadow:0 6px 20px rgba(0,0,0,0.08)">
            </a>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><div><span class="kicker">Data mentah</span><h2>JSON dari perangkat</h2></div></div>
        <pre class="raw" id="det-raw"></pre>
    </section>
</div>
<?php
$content = (string)ob_get_clean();

silo_render_layout([
    'title'   => $kode . ' · Silo SCM',
    'active'  => 'riwayat',
    'content' => $content,
    'styles'  => [silo_asset('riwayat', 'riwayat.css')],
    'scripts' => [silo_asset('riwayat', 'riwayat.js')],
]);
