<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/shared/php/layout.php';

ob_start();
?>
<header class="topbar">
    <div>
        <p class="muted">Kamera QR Code (Raspberry Pi V4L2) &amp; Galeri Snapshot Valid</p>
        <h1>Lihat Kamera</h1>
    </div>
    <div class="top-tools">
        <a href="/cam/" target="_blank" rel="noopener" id="cam-full-link" class="btn btn-primary" style="padding:8px 14px;border-radius:999px;font-size:13px;"><svg class="icon" style="width:16px;height:16px;"><use href="#ic-eye"/></svg>Buka Layar Penuh</a>
        <span class="pill"><span class="dot" id="cam-dot"></span><span id="cam-status-text">Mengecek kamera…</span></span>
    </div>
</header>

<div class="cam-layout">
    <section class="card cam-stage-card">
        <div class="card-head">
            <div>
                <span class="kicker">Siaran langsung MJPEG · OpenCV + pyzbar</span>
                <h2>Stream Kamera Konveyor</h2>
            </div>
            <span class="pill mono" id="cam-state-pill">STATE: --</span>
        </div>

        <div class="cam-viewport">
            <img id="cam-stream" alt="Live Stream Kamera Konveyor" />
            <div class="cam-fallback" id="cam-fallback">
                <strong>Stream kamera belum terhubung</strong>
                <p class="muted">Pastikan layanan <code>silo-bridge.service</code> (port 5000 / <code>/cam/</code>) aktif di Raspberry Pi.</p>
                <button type="button" class="btn btn-primary" id="cam-retry-btn" style="padding:8px 14px;border-radius:10px;font-size:13px;">Coba Muat Ulang</button>
            </div>
        </div>

        <div class="cam-metrics">
            <div class="cam-metric"><span>Jarak HC-SR04</span><strong id="cam-dist" class="mono">-- cm</strong></div>
            <div class="cam-metric"><span>PWM Motor</span><strong id="cam-pwm" class="mono">--</strong></div>
            <div class="cam-metric"><span>Status Scan QR</span><strong id="cam-qr" class="mono">--</strong></div>
            <div class="cam-metric"><span>Batch Terakhir</span><strong id="cam-batch" class="mono">--</strong></div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <span class="kicker">Arsip Go API (/api/kamera/snapshots)</span>
                <h2>Tangkapan Barang VALID Terbaru</h2>
            </div>
            <span class="pill"><span id="snap-count">0</span> foto</span>
        </div>
        <div class="snap-grid" id="snap-grid">
            <div class="empty">Memuat galeri snapshot…</div>
        </div>
    </section>
</div>
<?php
$content = (string)ob_get_clean();

silo_render_layout([
    'title'   => 'Lihat Kamera · Silo SCM',
    'active'  => 'kamera',
    'content' => $content,
    'styles'  => [silo_asset('kamera', 'kamera.css')],
    'scripts' => [silo_asset('kamera', 'kamera.js')],
]);
