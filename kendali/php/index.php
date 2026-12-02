<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/shared/php/layout.php';

ob_start();
?>
<header class="topbar">
    <div>
        <p class="muted">Silo 01 · Kontrol aktuator &amp; mode operasi</p>
        <h1>Kendali Perangkat</h1>
    </div>
    <div class="top-tools">
        <span class="pill"><span class="dot" id="conn-dot"></span><span id="conn-text">Menghubungkan…</span></span>
    </div>
</header>

<section class="card stack" id="kendali" aria-label="Kendali operator" style="max-width:680px;gap:18px;">
    <div class="profile">
        <span class="av av-lg">O</span>
        <strong>Operator</strong>
        <span class="muted">Silo 01 · <span id="v-mode">--</span></span>
    </div>

    <div class="stack">
        <span class="kicker">Mode kendali</span>
        <div class="seg">
            <button type="button" id="btn-mode-auto" data-cmd='{"mode":"AUTO"}'>Otomatis</button>
            <button type="button" id="btn-mode-manual" data-cmd='{"mode":"MANUAL"}'>Manual</button>
        </div>
    </div>

    <div class="stack">
        <span class="kicker">Aktuator perangkat</span>
        <div class="sw-row">
            <span class="sw-ico"><svg class="icon"><use href="#ic-fan"/></svg></span>
            <div class="grow"><strong>Kipas</strong><small id="s-fan">--</small></div>
            <button type="button" class="switch" id="sw-fan" role="switch" aria-checked="false" aria-label="Kipas"
                    data-on='{"mode":"MANUAL","fan":"ON"}' data-off='{"mode":"MANUAL","fan":"OFF"}'></button>
        </div>
        <div class="sw-row">
            <span class="sw-ico"><svg class="icon"><use href="#ic-wind"/></svg></span>
            <div class="grow"><strong>Ventilasi</strong><small id="s-vent">--</small></div>
            <button type="button" class="switch" id="sw-vent" role="switch" aria-checked="false" aria-label="Ventilasi"
                    data-on='{"mode":"MANUAL","vent":"OPEN"}' data-off='{"mode":"MANUAL","vent":"CLOSE"}'></button>
        </div>
        <div class="sw-row">
            <span class="sw-ico"><svg class="icon"><use href="#ic-box"/></svg></span>
            <div class="grow"><strong>Konveyor</strong><small id="s-conv">--</small></div>
            <button type="button" class="switch" id="sw-conv" role="switch" aria-checked="false" aria-label="Konveyor"
                    data-on='{"mode":"MANUAL","conveyor":"START"}' data-off='{"mode":"MANUAL","conveyor":"STOP"}'></button>
        </div>
        <div class="sw-row">
            <span class="sw-ico"><svg class="icon"><use href="#ic-arrow-right"/></svg></span>
            <div class="grow"><strong>Servo Rejector</strong><small id="s-reject">Standby 0° · GPIO 23 (otomatis dorong saat INVALID)</small></div>
            <button type="button" class="btn btn-primary" id="btn-reject-push" data-action='{"reject":"PUSH"}' style="padding:8px 13px;border-radius:12px;font-size:12.5px;white-space:nowrap;">Dorong</button>
        </div>
    </div>

    <p class="hint">Menyentuh kipas, ventilasi, atau konveyor memindahkan mode ke Manual. Tombol <strong>Dorong</strong> menghentak Servo Rejector (<code>0° → 90° → 0°</code>) tanpa mematikan mode Otomatis.</p>
    <div class="ctl-msg" id="ctl-msg" role="status" aria-live="polite"></div>
</section>
<?php
$content = (string)ob_get_clean();

silo_render_layout([
    'title'   => 'Kendali Perangkat · Silo SCM',
    'active'  => 'kendali',
    'content' => $content,
    'styles'  => [silo_asset('kendali', 'kendali.css')],
    'scripts' => [silo_asset('kendali', 'kendali.js')],
]);
