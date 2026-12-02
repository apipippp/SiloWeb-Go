<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/shared/php/layout.php';

ob_start();
?>
<header class="topbar">
    <div>
        <p class="muted">Batch dari perangkat IoT · masuk otomatis</p>
        <h1>Riwayat tracking</h1>
    </div>
    <div class="top-tools">
        <span class="pill"><span id="track-count">0</span> batch</span>
        <span class="pill" id="track-update">Memuat…</span>
    </div>
</header>

<section class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>ID box</th>
                    <th>Varietas</th>
                    <th>Proses</th>
                    <th>Grade</th>
                    <th>Berat</th>
                    <th>Silo</th>
                    <th>Waktu</th>
                    <th class="aksi">Aksi</th>
                </tr>
            </thead>
            <tbody id="track-body">
                <tr><td colspan="9" class="empty">Memuat data…</td></tr>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = (string)ob_get_clean();

silo_render_layout([
    'title'   => 'Riwayat tracking · Silo SCM',
    'active'  => 'riwayat',
    'content' => $content,
    'styles'  => [silo_asset('riwayat', 'riwayat.css')],
    'scripts' => [silo_asset('riwayat', 'riwayat.js')],
]);
