<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/shared/php/layout.php';

ob_start();
?>
<header class="topbar">
    <div>
        <p class="muted">Dokumentasi interaktif hardware, kontrol PID, UART2 &amp; MQTT</p>
        <h1>Informasi Sistem IoT</h1>
    </div>
    <div class="top-tools">
        <a href="/kamera" class="btn btn-primary" style="padding:8px 14px;border-radius:999px;font-size:13px;"><svg class="icon" style="width:16px;height:16px;"><use href="#ic-scan"/></svg>Lihat Kamera</a>
        <span class="pill"><span class="dot" id="info-live-dot"></span><span id="info-live-text">Mengecek ESP32…</span></span>
    </div>
</header>

<nav class="info-jump" aria-label="Navigasi cepat informasi">
    <a class="jump-pill" href="#sec-pinout">1. Pinout ESP32 &amp; Wiring</a>
    <a class="jump-pill" href="#sec-plotter">2. Serial Plotter PID vs PWM</a>
    <a class="jump-pill" href="#sec-logic">3. Code Logic &amp; Rumus</a>
    <a class="jump-pill" href="#sec-mqtt">4. Topik MQTT &amp; Arsitektur</a>
</nav>

<!-- ================= 1. PINOUT DATASHEET ESP32 & WIRING ================= -->
<section class="card" id="sec-pinout">
    <div class="sec-head">
        <div>
            <span class="kicker">Datasheet Interaktif · ESP32 DevKit V1 (30-Pin)</span>
            <h2>Pinout ESP32, Fungsi Bawaan &amp; Pemetaan Rig Silo</h2>
        </div>
        <div class="chip-bar" id="pin-filters" role="group" aria-label="Filter kategori pin">
            <button type="button" class="chip is-active" data-filter="all">Semua</button>
            <button type="button" class="chip" data-filter="used">Pin Terpakai (17)</button>
            <button type="button" class="chip" data-filter="sensor">Sensor</button>
            <button type="button" class="chip" data-filter="aktuator">Aktuator</button>
            <button type="button" class="chip" data-filter="display">LCD &amp; LED</button>
            <button type="button" class="chip" data-filter="uart">UART2 Raspi</button>
            <button type="button" class="chip" data-filter="power">Power/GND</button>
        </div>
    </div>

    <div class="pinout-layout">
        <div class="pinout-scroll">
            <div class="esp-sheet" aria-label="Diagram pinout ESP32 DevKit 30-pin">
                <div class="pin-col left" id="esp-left"></div>
                <div class="esp-pcb">
                    <div style="display:flex;flex-direction:column;align-items:center;">
                        <div class="esp-ant" title="PCB Wi-Fi / BT Antenna"></div>
                        <div class="esp-shield">
                            <strong>ESP-WROOM-32</strong>
                            <small>Dual-Core 240 MHz</small>
                            <small>3.3V Logic · Wi-Fi/BT</small>
                        </div>
                    </div>
                    <div class="esp-meta">
                        DEVKIT V1 (30-PIN)<br>
                        I²C: D21/D22<br>
                        UART2: D32/D33<br>
                        (GPIO Matrix)
                    </div>
                    <div style="width:100%;display:flex;flex-direction:column;align-items:center;">
                        <div class="esp-btns">
                            <span class="esp-btn">EN</span>
                            <span class="esp-btn">BOOT</span>
                        </div>
                        <div class="esp-usb">USB</div>
                    </div>
                </div>
                <div class="pin-col right" id="esp-right"></div>
            </div>
        </div>

        <aside class="pin-inspector" id="pin-inspector" aria-live="polite">
            <div class="pin-ins-head">
                <div>
                    <span class="kicker">Inspektor Pin (Klik pin di diagram)</span>
                    <h3 id="ins-title">D21 · GPIO 21</h3>
                </div>
                <span class="pin-use cat-display" id="ins-badge">LCD &amp; LED</span>
            </div>
            <dl class="pin-kv">
                <div><dt>Fungsi Datasheet</dt><dd id="ins-ds">I²C SDA (Default), VSPI_HD, GPIO</dd></div>
                <div><dt>Dipakai di Proyek</dt><dd id="ins-use">LCD 16×2 I²C — Jalur Data (SDA), alamat 0x27 / 0x3F</dd></div>
                <div><dt>Arah Sinyal &amp; Tegangan</dt><dd id="ins-dir">Bidirectional Open-Drain · 3.3V logic (backpack PCF8574 5V)</dd></div>
                <div><dt>Catatan Wiring / Proteksi</dt><dd id="ins-note">Dipasangkan dengan GPIO 22 (SCL). Alamat dipindai otomatis oleh lcdInit() saat boot.</dd></div>
            </dl>
        </aside>
    </div>

    <div class="uart-bridge" aria-label="Wiring silang UART2 ESP32 dan Raspberry Pi 3">
        <div class="uart-node">
            <strong>ESP32 DevKit (UART2 — GPIO Matrix)</strong>
            <ul>
                <li>D33 (GPIO 33 / TX2) — Kirim TELEM &amp; SCAN_REQ</li>
                <li>D32 (GPIO 32 / RX2) — Terima VALID/INVALID &amp; Kontrol</li>
                <li>GND — Common Ground Sistem</li>
            </ul>
        </div>
        <div class="uart-wires">
            <span class="wire-pill wire-tx">D33 TX2 ──► Pin 10 RXD0 (115200 bps)</span>
            <span class="wire-pill wire-rx">D32 RX2 ◄── Pin 8 TXD0 (PL011 ttyAMA0)</span>
            <span class="wire-pill wire-gnd">ESP32 GND ◄──► Pin 6 GND (Wajib)</span>
        </div>
        <div class="uart-node">
            <strong>Raspberry Pi 3 (Header 40-Pin · PL011)</strong>
            <ul>
                <li>Pin 10 (GPIO 15 / RXD0) — /dev/serial0 → ttyAMA0</li>
                <li>Pin 8 (GPIO 14 / TXD0) — Wajib dtoverlay=disable-bt</li>
                <li>Pin 6 (GND) — Common Ground (5V pisah micro-USB)</li>
            </ul>
        </div>
    </div>

    <div class="table-wrap" style="margin-top:18px;">
        <table class="tbl info-tbl">
            <thead>
                <tr>
                    <th>Pin ESP32</th>
                    <th>Fungsi Datasheet</th>
                    <th>Komponen Terhubung</th>
                    <th>Kategori</th>
                    <th>Catatan Teknis</th>
                </tr>
            </thead>
            <tbody id="wiring-tbody"></tbody>
        </table>
    </div>
</section>

<!-- ================= 2. GRAFIK SERIAL PLOTTER PID VS PWM ================= -->
<section class="card" id="sec-plotter">
    <div class="plotter-top">
        <div>
            <span class="kicker">Visualisasi Respon Kendali Tertutup (Closed-Loop)</span>
            <h2>Grafik PID Conveyor vs PWM (Serial Plotter)</h2>
        </div>
        <div class="seg" style="width:270px;" role="group" aria-label="Mode plotter">
            <button type="button" id="mode-sim" class="is-active">Simulasi PID</button>
            <button type="button" id="mode-live">Live ESP32</button>
        </div>
    </div>

    <div class="plotter-shell">
        <div class="plotter-legend">
            <div class="legend-items">
                <span class="leg"><i style="background:#38bdf8"></i>Jarak Aktual (cm)</span>
                <span class="leg"><i style="background:#fbbf24;border-top:2px dashed #fbbf24;height:0"></i>Setpoint (20,5 cm ±0,4)</span>
                <span class="leg"><i style="background:#f472b6"></i>Output PWM (0–125)</span>
                <span class="leg"><i style="background:#34d399"></i>Error e(t) (cm)</span>
            </div>
            <span class="mono" id="plotter-status" style="color:#c4b5fd;">SIMULASI · pidStep() ESP32 (dt = 60 ms)</span>
        </div>
        <div class="plotter-canvas-wrap">
            <canvas id="pid-canvas" aria-label="Grafik Serial Plotter PID vs PWM"></canvas>
        </div>
        <div class="plotter-stats">
            <div class="pstat"><small>Jarak (meas)</small><strong id="ps-dist">0.0 cm</strong></div>
            <div class="pstat"><small>Error (SP−meas)</small><strong id="ps-err">0.0 cm</strong></div>
            <div class="pstat"><small>Output PWM</small><strong id="ps-pwm" style="color:#f472b6;">0</strong></div>
            <div class="pstat"><small>P · I · D</small><strong id="ps-pid" style="font-size:12.5px;">0 / 0 / 0</strong></div>
            <div class="pstat"><small>Anti-Stall Boost</small><strong id="ps-boost" style="color:#fde047;">+0</strong></div>
            <div class="pstat"><small>State Conveyor</small><strong id="ps-state" style="color:#34d399;">IDLE</strong></div>
        </div>
    </div>

    <div id="sim-panel">
        <div class="sim-controls">
            <div class="sim-field">
                <label for="sl-kp">Kp <span id="val-kp">6.5</span></label>
                <input id="sl-kp" type="range" min="1" max="15" step="0.5" value="6.5">
            </div>
            <div class="sim-field">
                <label for="sl-ki">Ki <span id="val-ki">0.45</span></label>
                <input id="sl-ki" type="range" min="0" max="2" step="0.05" value="0.45">
            </div>
            <div class="sim-field">
                <label for="sl-kd">Kd <span id="val-kd">4.0</span></label>
                <input id="sl-kd" type="range" min="0" max="10" step="0.5" value="4.0">
            </div>
            <div class="sim-field">
                <label for="sl-sp">Setpoint (cm) <span id="val-sp">20.5</span></label>
                <input id="sl-sp" type="range" min="15" max="22" step="0.5" value="20.5">
            </div>
            <div class="sim-field">
                <label for="sl-start">Jarak Awal (cm) <span id="val-start">5.0</span></label>
                <input id="sl-start" type="range" min="2" max="16" step="0.5" value="5.0">
            </div>
        </div>
        <div class="sim-actions">
            <button type="button" class="btn btn-primary" id="btn-sim-restart">Mulai Ulang Plotter</button>
            <button type="button" class="btn" id="btn-sim-pause">Jeda</button>
            <button type="button" class="btn" id="btn-sim-reset">Reset Default Rig</button>
            <label class="sim-check"><input type="checkbox" id="chk-stall"> Simulasikan Belt Seret (Anti-Stall +12 PWM)</label>
        </div>
    </div>
    <p class="hint" id="live-hint" hidden style="margin-top:10px;">Mode <strong>Live ESP32</strong> membaca <code>dist</code>, <code>pwm</code>, dan <code>state</code> langsung dari Raspberry Pi bridge setiap 250 ms. Letakkan kotak di awal konveyor untuk melihat grafik bergerak real-time.</p>
</section>

<!-- ================= 3. POTONGAN CODE LOGIC & PERHITUNGAN ================= -->
<section class="card" id="sec-logic" data-tab-group>
    <div class="sec-head">
        <div>
            <span class="kicker">Source Logic Aktual · ESP32 &amp; Raspberry Pi 3</span>
            <h2>Potongan Code Logic, Rumus &amp; Protokol TX/RX</h2>
        </div>
    </div>

    <div class="code-tabs" role="tablist" aria-label="Pilih modul logic">
        <button type="button" class="chip is-active" data-tab="pane-env" role="tab">1. DHT22, MQ-2 → Kipas &amp; Vent</button>
        <button type="button" class="chip" data-tab="pane-pid" role="tab">2. HC-SR04 &amp; L298N (PID)</button>
        <button type="button" class="chip" data-tab="pane-reject" role="tab">3. Servo Rejector, LED &amp; LCD</button>
        <button type="button" class="chip" data-tab="pane-uart" role="tab">4. TX/RX UART2</button>
        <button type="button" class="chip" data-tab="pane-qr" role="tab">5. Kamera QR &amp; V4L2</button>
    </div>

    <!-- PANE 1: ENV HYSTERESIS -->
    <div class="code-pane is-active" id="pane-env">
        <div class="formula-grid">
            <div class="formula-box">
                <strong>Filter EMA Gas MQ-2 (α = 0,15)</strong>
                <div class="formula-eq">y[k] = 0,15 · x[k] + 0,85 · y[k−1]</div>
                <p>Rata-rata 8 sampel ADC GPIO 34 lalu diperhalus EMA agar lonjakan sesaat tidak memicu alarm palsu.</p>
            </div>
            <div class="formula-box">
                <strong>Histeresis Suhu &amp; Gas → Kipas (NC)</strong>
                <div class="formula-eq">Fan ON: T &gt; 28°C atau Gas &gt; 2000</div>
                <p>Fan OFF saat T &lt; 27°C dan Gas &lt; 1800. Relay memakai kontak <strong>NC</strong> (<code>RELAY_ACTIVE_LOW</code>: coil OFF = kipas NYALA).</p>
            </div>
            <div class="formula-box">
                <strong>Histeresis Kelembapan → Servo Vent</strong>
                <div class="formula-eq">Buka 90°: RH &lt; 50% atau Gas Alarm</div>
                <p>Tutup kembali ke 0° saat RH ≥ 70%, dan paksa tutup jika RH &gt; 80% (kecuali alarm gas aktif).</p>
            </div>
        </div>
        <div class="code-card">
            <div class="code-bar">
                <span>esp32_silo_raspi.ino · DHT22, MQ-2 EMA, Relay Kipas (GPIO 19 NC) &amp; Servo Ventilasi (GPIO 18)</span>
                <button type="button" class="btn-copy" data-copy="code-env">Salin</button>
            </div>
            <pre id="code-env"><span class="tok-cmt">// 1) Sensor DHT22 (GPIO 4) dengan validasi anti-NaN (sampling tiap 2 detik)</span>
<span class="tok-kw">void</span> <span class="tok-fn">sampleDht</span>() {
  <span class="tok-kw">float</span> t = dht.<span class="tok-fn">readTemperature</span>(), h = dht.<span class="tok-fn">readHumidity</span>();
  <span class="tok-kw">if</span> (!<span class="tok-fn">isnan</span>(t) &amp;&amp; !<span class="tok-fn">isnan</span>(h) &amp;&amp; t &gt; -<span class="tok-num">20</span> &amp;&amp; t &lt; <span class="tok-num">80</span> &amp;&amp; h &gt;= <span class="tok-num">0</span> &amp;&amp; h &lt;= <span class="tok-num">100</span>) {
    lastTemp = t; lastHum = h; lastDhtOkMs = <span class="tok-fn">millis</span>(); dhtEverOk = <span class="tok-kw">true</span>;
  }
  dhtOk = dhtEverOk &amp;&amp; (<span class="tok-fn">millis</span>() - lastDhtOkMs &lt; <span class="tok-num">10000</span>);
}

<span class="tok-cmt">// 2) Sensor Gas MQ-2 (GPIO 34): rata-rata 8 sampel ADC + EMA alpha = 0.15</span>
<span class="tok-kw">void</span> <span class="tok-fn">sampleGas</span>() {
  <span class="tok-kw">long</span> sum = <span class="tok-num">0</span>;
  <span class="tok-kw">for</span> (<span class="tok-kw">int</span> i = <span class="tok-num">0</span>; i &lt; <span class="tok-num">8</span>; i++) sum += <span class="tok-fn">analogRead</span>(MQ_PIN);
  gasRaw = sum / <span class="tok-num">8.0f</span>;
  gasF = !gasInit ? gasRaw : (<span class="tok-num">0.15f</span> * gasRaw + <span class="tok-num">0.85f</span> * gasF);
  gasInit = <span class="tok-kw">true</span>;
}

<span class="tok-cmt">// 3) Relay Kipas (GPIO 19, kontak NC) &amp; Servo Ventilasi (GPIO 18, 0°/90°)</span>
<span class="tok-kw">void</span> <span class="tok-fn">setFan</span>(<span class="tok-kw">bool</span> on) {
  <span class="tok-kw">if</span> (on == fanOn) <span class="tok-kw">return</span>;
  fanOn = on;
  <span class="tok-fn">setRelay</span>(!on); <span class="tok-cmt">// NC: relay OFF = kipas NYALA, relay ON = kipas MATI</span>
}
<span class="tok-kw">void</span> <span class="tok-fn">setServo</span>(<span class="tok-kw">int</span> angle) {
  <span class="tok-kw">if</span> (angle == servoAngle) <span class="tok-kw">return</span>;
  servoAngle = angle; myServo.<span class="tok-fn">write</span>(angle);
}

<span class="tok-cmt">// 4) Evaluasi Histeresis Dua Ambang (anti-chattering)</span>
<span class="tok-kw">void</span> <span class="tok-fn">evaluateEnv</span>() {
  <span class="tok-kw">if</span> (!gasAlarm &amp;&amp; gasF &gt; <span class="tok-num">2000</span>)      gasAlarm = <span class="tok-kw">true</span>;
  <span class="tok-kw">else if</span> (gasAlarm &amp;&amp; gasF &lt; <span class="tok-num">1800</span>)  gasAlarm = <span class="tok-kw">false</span>;

  <span class="tok-kw">if</span> (dhtOk) {
    <span class="tok-kw">if</span> (!tempHot &amp;&amp; lastTemp &gt; <span class="tok-num">28.0f</span>)      tempHot = <span class="tok-kw">true</span>;
    <span class="tok-kw">else if</span> (tempHot &amp;&amp; lastTemp &lt; <span class="tok-num">27.0f</span>)  tempHot = <span class="tok-kw">false</span>;

    <span class="tok-kw">if</span> (!humOpen &amp;&amp; lastHum &lt; <span class="tok-num">50.0f</span>)       humOpen = <span class="tok-kw">true</span>;
    <span class="tok-kw">else if</span> (humOpen &amp;&amp; lastHum &gt;= <span class="tok-num">70.0f</span>)  humOpen = <span class="tok-kw">false</span>;
    <span class="tok-kw">if</span> (lastHum &gt; <span class="tok-num">80.0f</span>)                   humOpen = <span class="tok-kw">false</span>;
  }

  <span class="tok-fn">setFan</span>(fanAuto ? (tempHot || gasAlarm) : fanManualOn);
  <span class="tok-fn">setServo</span>(ventAuto ? ((gasAlarm || humOpen) ? <span class="tok-num">90</span> : <span class="tok-num">0</span>) : ventManualAngle);
}</pre>
        </div>
    </div>

    <!-- PANE 2: HC-SR04 & L298N PID -->
    <div class="code-pane" id="pane-pid">
        <div class="formula-grid">
            <div class="formula-box">
                <strong>Sensor HC-SR04 (Median-5 + Anti-Jump)</strong>
                <div class="formula-eq">d = echo_us × 0,0343 / 2 · zona 1–22 cm</div>
                <p>Ambil median dari 5 ping (<code>TRIG 16 / ECHO 17</code>), tolak lonjakan &gt;6 cm, lalu smoothing <code>0,3·lama + 0,7·baru</code>.</p>
            </div>
            <div class="formula-box">
                <strong>Persamaan PID Diskrit + Anti-Stall</strong>
                <div class="formula-eq">u = 62 + 6,5·e + 0,45·∫e dt − 4,0·(Δy/Δt) + boost</div>
                <p>Anti-windup <code>∫e ≤ 35/Ki</code>, clamp <code>[62..125]</code>. Jika belt seret (&lt;0,35 cm / 400 ms), <code>boost += 12</code> (maks +45).</p>
            </div>
            <div class="formula-box">
                <strong>Driver Motor L298N + Rem Dinamis</strong>
                <div class="formula-eq">Maju: IN1=1, IN2=0 · Rem: IN1=1, IN2=1 (180 ms)</div>
                <p>Begitu <code>dist ≥ SP − 0,35 cm</code>, rem aktif penuh <code>ENA=255</code> selama 180 ms agar kotak berhenti tepat di ROI kamera.</p>
            </div>
        </div>
        <div class="fsm-strip" aria-label="State machine conveyor">
            <span class="fsm-node">IDLE (≤17,5 cm)</span><span class="fsm-arr">→</span>
            <span class="fsm-node">APPROACH (PID 125→62)</span><span class="fsm-arr">→</span>
            <span class="fsm-node">WAIT_SCAN (20,5 cm)</span><span class="fsm-arr">→</span>
            <span class="fsm-node ok">VALID_HOLD (LED Hijau 2s) → RELEASE</span>
            <span class="fsm-arr">/</span>
            <span class="fsm-node bad">INVALID_HOLD (LED Merah + Rejector 0°→90°→0°)</span>
        </div>
        <div class="code-card">
            <div class="code-bar">
                <span>esp32_silo_raspi.ino · HC-SR04 (16/17), L298N (25/26/27) &amp; pidStep()</span>
                <button type="button" class="btn-copy" data-copy="code-pid">Salin</button>
            </div>
            <pre id="code-pid"><span class="tok-cmt">// 1) HC-SR04 (TRIG=16, ECHO=17): median 5 ping + filter lonjakan</span>
<span class="tok-kw">float</span> <span class="tok-fn">pingOnce</span>() {
  <span class="tok-fn">digitalWrite</span>(TRIG_PIN, LOW); <span class="tok-fn">delayMicroseconds</span>(<span class="tok-num">2</span>);
  <span class="tok-fn">digitalWrite</span>(TRIG_PIN, HIGH); <span class="tok-fn">delayMicroseconds</span>(<span class="tok-num">10</span>);
  <span class="tok-fn">digitalWrite</span>(TRIG_PIN, LOW);
  <span class="tok-kw">long</span> d = <span class="tok-fn">pulseIn</span>(ECHO_PIN, HIGH, <span class="tok-num">12000</span>);
  <span class="tok-kw">return</span> d == <span class="tok-num">0</span> ? -<span class="tok-num">1</span> : (d * <span class="tok-num">0.0343f</span> / <span class="tok-num">2.0f</span>);
}

<span class="tok-cmt">// 2) Driver L298N (ENA=25 PWM, IN1=26, IN2=27)</span>
<span class="tok-kw">void</span> <span class="tok-fn">motorRun</span>(<span class="tok-kw">int</span> pwm) { <span class="tok-fn">digitalWrite</span>(IN1, HIGH); <span class="tok-fn">digitalWrite</span>(IN2, LOW);  <span class="tok-fn">analogWrite</span>(ENA, pwm); }
<span class="tok-kw">void</span> <span class="tok-fn">motorBrake</span>()      { <span class="tok-fn">digitalWrite</span>(IN1, HIGH); <span class="tok-fn">digitalWrite</span>(IN2, HIGH); <span class="tok-fn">analogWrite</span>(ENA, <span class="tok-num">255</span>); }
<span class="tok-kw">void</span> <span class="tok-fn">motorOff</span>()        { <span class="tok-fn">analogWrite</span>(ENA, <span class="tok-num">0</span>); <span class="tok-fn">digitalWrite</span>(IN1, LOW); <span class="tok-fn">digitalWrite</span>(IN2, LOW); }

<span class="tok-cmt">// 3) PID Diskrit + Anti-Windup + Anti-Stall Booster (dt = 60 ms)</span>
<span class="tok-kw">int</span> <span class="tok-fn">pidStep</span>(<span class="tok-kw">float</span> meas, <span class="tok-kw">float</span> dt, <span class="tok-kw">uint32_t</span> now) {
  <span class="tok-kw">float</span> e = <span class="tok-fn">max</span>(<span class="tok-num">0.0f</span>, SETPOINT_CM - meas); <span class="tok-cmt">// SETPOINT_CM = 20.5 cm</span>
  <span class="tok-kw">float</span> dMeas = firstPid ? <span class="tok-num">0.0f</span> : (meas - prevMeas) / dt;
  prevMeas = meas; firstPid = <span class="tok-kw">false</span>;

  <span class="tok-kw">if</span> (<span class="tok-fn">fabsf</span>(meas - stallRefDist) &gt;= <span class="tok-num">0.35f</span>) {
    stallRefDist = meas; stallRefMs = now;
    stallBoost = (stallBoost * <span class="tok-num">0.65f</span> &lt; <span class="tok-num">1.0f</span>) ? <span class="tok-num">0.0f</span> : stallBoost * <span class="tok-num">0.65f</span>;
  } <span class="tok-kw">else if</span> (e &gt; TOL_CM &amp;&amp; (now - stallRefMs &gt;= <span class="tok-num">400</span>)) {
    stallBoost = <span class="tok-fn">min</span>(stallBoost + <span class="tok-num">12.0f</span>, <span class="tok-num">45.0f</span>);
    stallRefMs = now;
  }

  integ = <span class="tok-fn">constrain</span>(integ + e * dt, <span class="tok-num">0.0f</span>, <span class="tok-num">35.0f</span> / KI);
  <span class="tok-kw">float</span> u = PWM_MIN + (KP * e) + (KI * integ) - (KD * dMeas) + stallBoost;
  <span class="tok-kw">return</span> <span class="tok-fn">constrain</span>((<span class="tok-kw">int</span>)<span class="tok-fn">roundf</span>(u), <span class="tok-num">62</span>, <span class="tok-num">125</span>);
}</pre>
        </div>
    </div>

    <!-- PANE 3: SERVO REJECTOR + LED + LCD I2C -->
    <div class="code-pane" id="pane-reject">
        <div class="formula-grid">
            <div class="formula-box">
                <strong>Servo Rejector SG90 (GPIO 23)</strong>
                <div class="formula-eq">INVALID → Hentak 0° → 90° (450 ms) → 0°</div>
                <p>Gerak hentak langsung (<em>full speed</em> tanpa stepping) untuk mendorong barang invalid keluar sabuk, dikontrol timer non-blocking <code>millis()</code>.</p>
            </div>
            <div class="formula-box">
                <strong>LED Hijau (13) &amp; LED Merah (14)</strong>
                <div class="formula-eq">VALID: Hijau 2 dtk · INVALID: Merah s.d. clear</div>
                <p>Indikator visual langsung di rig (Active-HIGH via resistor 220–330 Ω ke GND).</p>
            </div>
            <div class="formula-box">
                <strong>LCD 16×2 I²C (SDA 21 / SCL 22)</strong>
                <div class="formula-eq">Auto-scan 0x27 / 0x3F · 4 layar + prioritas QR</div>
                <p>Menampilkan bergilir Suhu/RH, Gas, Kipas/Vent, Conveyor, dan langsung beralih ke status saat <code>SCANNING / VALID / INVALID</code>.</p>
            </div>
        </div>
        <div class="code-card">
            <div class="code-bar">
                <span>esp32_silo_raspi.ino · Servo Rejector (GPIO 23), LED (13/14) &amp; LCD I²C (21/22)</span>
                <button type="button" class="btn-copy" data-copy="code-reject">Salin</button>
            </div>
            <pre id="code-reject"><span class="tok-cmt">// 1) Servo Rejector SG90 (GPIO 23): hentak penuh 0° -&gt; 90° saat INVALID, balik 0° setelah 450 ms</span>
<span class="tok-kw">void</span> <span class="tok-fn">triggerRejectPush</span>() {
  rejectServo.<span class="tok-fn">write</span>(<span class="tok-num">90</span>);        <span class="tok-cmt">// Hentak langsung (tanpa smooth delay)</span>
  rejectAngle   = <span class="tok-num">90</span>;
  rejectPushing = <span class="tok-kw">true</span>;
  rejectPushMs  = <span class="tok-fn">millis</span>();
  <span class="tok-fn">sendTelemetryToRaspi</span>();
}

<span class="tok-kw">void</span> <span class="tok-fn">updateRejectServo</span>(<span class="tok-kw">uint32_t</span> now) {
  <span class="tok-kw">if</span> (rejectPushing &amp;&amp; (now - rejectPushMs &gt;= <span class="tok-num">450</span>)) {
    rejectServo.<span class="tok-fn">write</span>(<span class="tok-num">0</span>);       <span class="tok-cmt">// Hentak balik ke standby 0°</span>
    rejectAngle   = <span class="tok-num">0</span>;
    rejectPushing = <span class="tok-kw">false</span>;
    <span class="tok-fn">sendTelemetryToRaspi</span>();
  }
}

<span class="tok-cmt">// 2) LED Indikator (GPIO 13 Hijau = VALID, GPIO 14 Merah = INVALID)</span>
<span class="tok-kw">void</span> <span class="tok-fn">setLeds</span>(<span class="tok-kw">bool</span> greenOn, <span class="tok-kw">bool</span> redOn) {
  <span class="tok-fn">digitalWrite</span>(LED_GREEN_PIN, greenOn ? HIGH : LOW);
  <span class="tok-fn">digitalWrite</span>(LED_RED_PIN,   redOn   ? HIGH : LOW);
}

<span class="tok-cmt">// 3) LCD I²C 16x2 (SDA=21, SCL=22): prioritas status scan + 4 layar bergilir</span>
<span class="tok-kw">void</span> <span class="tok-fn">updateLcd</span>() {
  <span class="tok-kw">if</span> (!lcdOk) <span class="tok-kw">return</span>;
  <span class="tok-kw">if</span> (state == WAIT_SCAN)    { <span class="tok-fn">lcdWriteRow</span>(<span class="tok-num">0</span>, <span class="tok-str">"SCANNING QR..."</span>); <span class="tok-kw">return</span>; }
  <span class="tok-kw">if</span> (state == VALID_HOLD)   { <span class="tok-fn">lcdWriteRow</span>(<span class="tok-num">0</span>, <span class="tok-str">"VALID! [HIJAU]"</span>); <span class="tok-kw">return</span>; }
  <span class="tok-kw">if</span> (state == INVALID_HOLD) { <span class="tok-fn">lcdWriteRow</span>(<span class="tok-num">0</span>, <span class="tok-str">"INVALID! [MERAH]"</span>); <span class="tok-kw">return</span>; }
  <span class="tok-kw">int</span> screen = (<span class="tok-fn">millis</span>() / <span class="tok-num">2000</span>) % <span class="tok-num">4</span>; <span class="tok-cmt">// 0:DHT | 1:Gas | 2:Fan/Vent | 3:Conveyor</span>
}</pre>
        </div>
    </div>

    <!-- PANE 4: UART2 TX/RX -->
    <div class="code-pane" id="pane-uart">
        <div class="formula-grid">
            <div class="formula-box">
                <strong>TX ESP32 → RX Raspberry Pi (NDJSON)</strong>
                <div class="formula-eq">D33 (TX2) → Pin 10 (ttyAMA0) · 115200 8N1</div>
                <p>Kirim <code>TELEM</code> tiap 500 ms (state, mode, dist, pwm, temp, hum, gas, fan, vent, reject, led) dan <code>SCAN_REQ</code> saat barang tiba di kamera.</p>
            </div>
            <div class="formula-box">
                <strong>TX Raspberry Pi → RX ESP32 (Perintah)</strong>
                <div class="formula-eq">Pin 8 (TXD0) → D32 (RX2) · Line-delimited</div>
                <p>Kirim <code>SCAN_VALID</code>, <code>SCAN_INVALID</code>, <code>ITEM_CLEARED</code>, <code>REJECT_PUSH</code>, serta kontrol dashboard (<code>FAN_*</code>, <code>VENT_*</code>, <code>RUN/STOP_CONVEYOR</code>, <code>ALL_AUTO/MANUAL</code>).</p>
            </div>
        </div>
        <div class="code-card">
            <div class="code-bar">
                <span>ESP32 TX/RX (esp32_silo_raspi.ino) ↔ Raspi PL011 (raspi_qr_bridge.py)</span>
                <button type="button" class="btn-copy" data-copy="code-uart">Salin</button>
            </div>
            <pre id="code-uart"><span class="tok-cmt">// --- SISI ESP32: Inisialisasi UART2 di GPIO 32 (RX) &amp; GPIO 33 (TX) ---</span>
HardwareSerial <span class="tok-fn">RaspiSerial</span>(<span class="tok-num">2</span>);
RaspiSerial.<span class="tok-fn">begin</span>(<span class="tok-num">115200</span>, SERIAL_8N1, <span class="tok-num">32</span>, <span class="tok-num">33</span>);

<span class="tok-cmt">// TX ESP32 -> Raspi: Telemetri JSON 1 baris per frame</span>
RaspiSerial.<span class="tok-fn">printf</span>(
  <span class="tok-str">"{\"evt\":\"TELEM\",\"state\":\"%s\",\"mode\":\"%s\",\"dist\":%.1f,\"pwm\":%d,\"temp\":%.1f,\"hum\":%.1f,\"gas\":%.0f,\"fan\":%d,\"vent\":%d,\"reject\":%d}\n"</span>,
  <span class="tok-fn">stateName</span>(), ctrlMode, dist, pwmNow, tOut, hOut, gasF, fanOn, servoAngle, rejectAngle
);

<span class="tok-cmt">// RX ESP32 &lt;- Raspi: Parser perintah non-blocking</span>
<span class="tok-kw">void</span> <span class="tok-fn">processRaspiMessage</span>(String msg) {
  <span class="tok-kw">if</span>      (msg.<span class="tok-fn">indexOf</span>(<span class="tok-str">"SCAN_VALID"</span>)   &gt;= <span class="tok-num">0</span>) <span class="tok-fn">onScanValid</span>(<span class="tok-fn">extractJsonField</span>(msg, <span class="tok-str">"id"</span>));
  <span class="tok-kw">else if</span> (msg.<span class="tok-fn">indexOf</span>(<span class="tok-str">"SCAN_INVALID"</span>) &gt;= <span class="tok-num">0</span>) <span class="tok-fn">onScanInvalid</span>(<span class="tok-str">"INVALID"</span>);
  <span class="tok-kw">else if</span> (msg.<span class="tok-fn">indexOf</span>(<span class="tok-str">"ITEM_CLEARED"</span>) &gt;= <span class="tok-num">0</span>) <span class="tok-fn">onItemClearedFromRaspi</span>();
  <span class="tok-kw">else if</span> (msg.<span class="tok-fn">indexOf</span>(<span class="tok-str">"REJECT_PUSH"</span>)  &gt;= <span class="tok-num">0</span>) <span class="tok-fn">triggerRejectPush</span>();
  <span class="tok-kw">else if</span> (msg.<span class="tok-fn">indexOf</span>(<span class="tok-str">"FAN_ON"</span>)       &gt;= <span class="tok-num">0</span>) { fanAuto=<span class="tok-kw">false</span>; fanManualOn=<span class="tok-kw">true</span>;  <span class="tok-fn">evaluateEnv</span>(); }
  <span class="tok-kw">else if</span> (msg.<span class="tok-fn">indexOf</span>(<span class="tok-str">"ALL_AUTO"</span>)     &gt;= <span class="tok-num">0</span>) { fanAuto=ventAuto=convAuto=<span class="tok-kw">true</span>; <span class="tok-fn">evaluateEnv</span>(); }
}

<span class="tok-cmt"># --- SISI RASPBERRY PI 3: Hardware PL011 (/dev/serial0 -&gt; ttyAMA0) ---</span>
ser = serial.<span class="tok-fn">Serial</span>(<span class="tok-str">"/dev/serial0"</span>, <span class="tok-num">115200</span>, timeout=<span class="tok-num">0.2</span>)
line = ser.<span class="tok-fn">readline</span>().<span class="tok-fn">decode</span>(<span class="tok-str">"utf-8"</span>, errors=<span class="tok-str">"ignore"</span>).<span class="tok-fn">strip</span>()
data = json.<span class="tok-fn">loads</span>(line)  <span class="tok-cmt"># {"evt": "TELEM" | "SCAN_REQ", ...}</span>
ser.<span class="tok-fn">write</span>((json.<span class="tok-fn">dumps</span>({<span class="tok-str">"cmd"</span>: <span class="tok-str">"SCAN_VALID"</span>, <span class="tok-str">"id"</span>: box_id}) + <span class="tok-str">"\n"</span>).<span class="tok-fn">encode</span>())</pre>
        </div>
    </div>

    <!-- PANE 5: QR VISION -->
    <div class="code-pane" id="pane-qr">
        <div class="formula-grid">
            <div class="formula-box">
                <strong>Lock Fokus V4L2 + Auto-Nudge</strong>
                <div class="formula-eq">--focus 75 → focus_absolute = 301 / 1023</div>
                <p>Kamera USB 640×360 MJPG dikunci fokus manual via 2-step <code>v4l2-ctl</code> + auto-nudge frame ke-5 agar langsung tajam saat boot.</p>
            </div>
            <div class="formula-box">
                <strong>Fast Preview vs Deep Multi-Pass Scan</strong>
                <div class="formula-eq">IDLE: 1-pass pyzbar (23–25 FPS) · SCAN: 4-pass</div>
                <p>Saat <code>SCANNING</code>: Grayscale → Sharpen → Adaptive Threshold → Otsu/CLAHE + validasi pusat QR wajib di dalam ROI konveyor.</p>
            </div>
        </div>
        <div class="code-card">
            <div class="code-bar">
                <span>raspi_qr_bridge.py · apply_camera_focus() &amp; detect_in_roi()</span>
                <button type="button" class="btn-copy" data-copy="code-qr">Salin</button>
            </div>
            <pre id="code-qr"><span class="tok-cmt"># 2-step V4L2 focus lock di Linux (matikan autofocus dulu baru set focus_absolute)</span>
v4l2_val = <span class="tok-fn">int</span>(<span class="tok-fn">round</span>(focus_val * <span class="tok-num">1023</span> / <span class="tok-num">255.0</span>))  <span class="tok-cmt"># 75 -&gt; 301</span>
subprocess.<span class="tok-fn">run</span>([<span class="tok-str">"v4l2-ctl"</span>, <span class="tok-str">"-d"</span>, <span class="tok-str">"/dev/video0"</span>, <span class="tok-str">"--set-ctrl=focus_automatic_continuous=0"</span>])
subprocess.<span class="tok-fn">run</span>([<span class="tok-str">"v4l2-ctl"</span>, <span class="tok-str">"-d"</span>, <span class="tok-str">"/dev/video0"</span>, <span class="tok-str">f"--set-ctrl=focus_absolute={v4l2_val}"</span>])
subprocess.<span class="tok-fn">run</span>([<span class="tok-str">"v4l2-ctl"</span>, <span class="tok-str">"-d"</span>, <span class="tok-str">"/dev/video0"</span>, <span class="tok-str">"--set-ctrl=brightness=4,contrast=13,sharpness=11"</span>])

<span class="tok-cmt"># Multi-pass QR decode dengan validasi posisi pusat QR di dalam kotak ROI</span>
hits = self.<span class="tok-fn">_scan_gray</span>(gray, cx1, cy1, fast_only=fast_only)
<span class="tok-kw">if not</span> hits <span class="tok-kw">and not</span> fast_only:
    sharp = cv2.<span class="tok-fn">addWeighted</span>(gray, <span class="tok-num">1.6</span>, cv2.<span class="tok-fn">GaussianBlur</span>(gray, (<span class="tok-num">0</span>, <span class="tok-num">0</span>), <span class="tok-num">1.5</span>), -<span class="tok-num">0.6</span>, <span class="tok-num">0</span>)
    hits = self.<span class="tok-fn">_scan_gray</span>(sharp, cx1, cy1)  <span class="tok-cmt"># lanjut Adaptive / Otsu / CLAHE</span></pre>
        </div>
    </div>
</section>

<!-- ================= 4. TOPIK MQTT, KATEGORI PUB/SUB & LAYANAN ================= -->
<section class="card" id="sec-mqtt" data-tab-group>
    <div class="sec-head">
        <div class="sec-head-row">
            <div>
                <span class="kicker">Broker Lokal Mosquitto · tcp://127.0.0.1:1883 (QoS 1)</span>
                <h2>Topik MQTT, Kategori Publish / Subscribe &amp; Program MQTT</h2>
            </div>
            <span class="badge tag-info">3 Topik Inti · JSON Payload</span>
        </div>
    </div>

    <div class="table-wrap">
        <table class="tbl info-tbl">
            <thead>
                <tr>
                    <th>Topik MQTT</th>
                    <th>Kategori / Arah</th>
                    <th>Publisher → Subscriber</th>
                    <th style="text-align:center;">QoS</th>
                    <th>Fungsi &amp; Pemicu</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong class="mono" style="color:var(--ink);">silo/scm/telemetry/data</strong></td>
                    <td style="white-space:nowrap;"><span class="badge badge-pub">PUBLISH</span> <span class="badge badge-sub">SUBSCRIBE</span></td>
                    <td><strong>Raspi Bridge</strong> → <strong>Go API + SQLite</strong></td>
                    <td class="col-qos"><code>1</code></td>
                    <td>Telemetri sensor (suhu, RH, gas, jarak, status kipas/vent/konveyor/mode) tiap 2 dtk</td>
                </tr>
                <tr>
                    <td><strong class="mono" style="color:var(--ink);">silo/scm/scan</strong></td>
                    <td style="white-space:nowrap;"><span class="badge badge-pub">PUBLISH</span> <span class="badge badge-sub">SUBSCRIBE</span></td>
                    <td><strong>Raspi Bridge</strong> → <strong>Go API + SQLite</strong></td>
                    <td class="col-qos"><code>1</code></td>
                    <td>Event saat QR Code valid terdeteksi + simpan foto <code>snapshot_b64</code> JPEG ke disk</td>
                </tr>
                <tr>
                    <td><strong class="mono" style="color:var(--ink);">silo/scm/telemetry/control</strong></td>
                    <td style="white-space:nowrap;"><span class="badge badge-both">DOWNLINK CMD</span></td>
                    <td><strong>Go API</strong> (dari Web <code>/kendali</code>) → <strong>Raspi Bridge</strong> → <strong>ESP32</strong></td>
                    <td class="col-qos"><code>1</code></td>
                    <td>Perintah operator: pindah mode <code>AUTO/MANUAL</code>, saklar kipas, ventilasi, &amp; konveyor</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="payload-grid">
        <div class="payload-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <strong>1. Telemetri Sensor</strong>
                <span class="badge badge-pub">Bridge PUB</span>
            </div>
            <span class="mono">silo/scm/telemetry/data</span>
            <pre>{
  "device_id": "silo-01",
  "temperature": 29.4,
  "humidity": 84.0,
  "gas_level": 1205.0,
  "exhaust_fan": true,
  "vent_open": false,
  "buzzer_alarm": false,
  "control_mode": "AUTO",
  "conveyor_status": "STOPPED",
  "distance_cm": 20.4
}</pre>
        </div>

        <div class="payload-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <strong>2. Hasil Scan QR + Foto</strong>
                <span class="badge badge-pub">Bridge PUB</span>
            </div>
            <span class="mono">silo/scm/scan</span>
            <pre>{
  "device_id": "silo-01",
  "batch_id": "BOX-2611-001",
  "material": "Arabika-Gayo1",
  "ok": true,
  "snapshot_b64": "/9j/4AAQSkZJRg..."
}</pre>
        </div>

        <div class="payload-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <strong>3. Kontrol Perangkat</strong>
                <span class="badge badge-sub">Bridge SUB</span>
            </div>
            <span class="mono">silo/scm/telemetry/control</span>
            <pre>{
  "mode": "MANUAL",
  "fan": "ON",
  "vent": "OPEN",
  "conveyor": "START",
  "reject": "PUSH"
}
// diteruskan via UART2:
// FAN_ON | VENT_OPEN | RUN_CONVEYOR
// REJECT_PUSH | ALL_AUTO | ALL_MANUAL</pre>
        </div>
    </div>

    <div style="margin-top:20px;">
        <span class="kicker" style="display:block;margin-bottom:8px;">Potongan Program MQTT Aktual (Publisher &amp; Subscriber)</span>
        <div class="code-tabs" role="tablist" aria-label="Pilih program MQTT">
            <button type="button" class="chip is-active" data-tab="pane-mqtt-py" role="tab">1. Raspi Bridge — Python (paho-mqtt)</button>
            <button type="button" class="chip" data-tab="pane-mqtt-go" role="tab">2. Backend API — Go (paho.mqtt.golang)</button>
        </div>

        <div class="code-pane is-active" id="pane-mqtt-py">
            <div class="code-card">
                <div class="code-bar">
                    <span>raspi_qr_bridge.py · class MqttBridge (Publish Telemetri/Scan · Subscribe Kontrol → UART2)</span>
                    <button type="button" class="btn-copy" data-copy="code-mqtt-py">Salin</button>
                </div>
                <pre id="code-mqtt-py"><span class="tok-kw">class</span> <span class="tok-fn">MqttBridge</span>:
    TOPIC_TELEM   = <span class="tok-str">"silo/scm/telemetry/data"</span>
    TOPIC_SCAN    = <span class="tok-str">"silo/scm/scan"</span>
    TOPIC_CONTROL = <span class="tok-str">"silo/scm/telemetry/control"</span>

    <span class="tok-kw">def</span> <span class="tok-fn">_on_connect</span>(self, client, userdata, flags, reason_code, properties=<span class="tok-kw">None</span>):
        <span class="tok-cmt"># Otomatis subscribe topik kontrol saat tersambung ke Mosquitto :1883</span>
        client.<span class="tok-fn">subscribe</span>(self.TOPIC_CONTROL, qos=<span class="tok-num">1</span>)

    <span class="tok-kw">def</span> <span class="tok-fn">_on_message</span>(self, client, userdata, msg):
        <span class="tok-cmt"># Terima JSON kontrol dari Web Dashboard -&gt; teruskan ke ESP32 via UART2</span>
        cmd = json.<span class="tok-fn">loads</span>(msg.payload.<span class="tok-fn">decode</span>(<span class="tok-str">"utf-8"</span>, errors=<span class="tok-str">"ignore"</span>))
        <span class="tok-kw">if</span> cmd.<span class="tok-fn">get</span>(<span class="tok-str">"mode"</span>) == <span class="tok-str">"AUTO"</span>:
            self.state.<span class="tok-fn">send_uart_json</span>({<span class="tok-str">"cmd"</span>: <span class="tok-str">"ALL_AUTO"</span>}); <span class="tok-kw">return</span>
        <span class="tok-kw">if</span> <span class="tok-str">"fan"</span> <span class="tok-kw">in</span> cmd:      self.state.<span class="tok-fn">send_uart_json</span>({<span class="tok-str">"cmd"</span>: <span class="tok-str">f"FAN_{cmd['fan'].upper()}"</span>})
        <span class="tok-kw">if</span> <span class="tok-str">"vent"</span> <span class="tok-kw">in</span> cmd:     self.state.<span class="tok-fn">send_uart_json</span>({<span class="tok-str">"cmd"</span>: <span class="tok-str">f"VENT_{cmd['vent'].upper()}"</span>})
        <span class="tok-kw">if</span> <span class="tok-str">"conveyor"</span> <span class="tok-kw">in</span> cmd:
            c = <span class="tok-str">"RUN_CONVEYOR"</span> <span class="tok-kw">if</span> cmd[<span class="tok-str">"conveyor"</span>].<span class="tok-fn">upper</span>() == <span class="tok-str">"START"</span> <span class="tok-kw">else</span> <span class="tok-str">"STOP_CONVEYOR"</span>
            self.state.<span class="tok-fn">send_uart_json</span>({<span class="tok-str">"cmd"</span>: c})
        <span class="tok-kw">if</span> <span class="tok-str">"reject"</span> <span class="tok-kw">in</span> cmd:   self.state.<span class="tok-fn">send_uart_json</span>({<span class="tok-str">"cmd"</span>: <span class="tok-str">f"REJECT_{cmd['reject'].upper()}"</span>})

    <span class="tok-kw">def</span> <span class="tok-fn">publish_telemetry</span>(self, telem):
        <span class="tok-cmt"># Publish telemetri tiap 2 detik ke Go API + SQLite (QoS 1)</span>
        payload = {
            <span class="tok-str">"device_id"</span>: self.device_id, <span class="tok-str">"temperature"</span>: <span class="tok-fn">round</span>(telem[<span class="tok-str">"temp"</span>], <span class="tok-num">2</span>),
            <span class="tok-str">"humidity"</span>: <span class="tok-fn">round</span>(telem[<span class="tok-str">"hum"</span>], <span class="tok-num">2</span>), <span class="tok-str">"gas_level"</span>: <span class="tok-fn">round</span>(telem[<span class="tok-str">"gas"</span>], <span class="tok-num">1</span>),
            <span class="tok-str">"exhaust_fan"</span>: <span class="tok-fn">bool</span>(telem[<span class="tok-str">"fan"</span>]), <span class="tok-str">"vent_open"</span>: telem[<span class="tok-str">"vent"</span>] &gt; <span class="tok-num">10</span>,
            <span class="tok-str">"control_mode"</span>: ctrl_mode, <span class="tok-str">"conveyor_status"</span>: conv_status,
            <span class="tok-str">"distance_cm"</span>: <span class="tok-fn">round</span>(telem[<span class="tok-str">"dist"</span>], <span class="tok-num">1</span>),
        }
        self.client.<span class="tok-fn">publish</span>(self.TOPIC_TELEM, json.<span class="tok-fn">dumps</span>(payload), qos=<span class="tok-num">1</span>)

    <span class="tok-kw">def</span> <span class="tok-fn">publish_valid_scan</span>(self, info, snap_b64):
        <span class="tok-cmt"># Publish hasil scan QR valid beserta snapshot kamera base64 JPEG</span>
        body = {<span class="tok-str">"device_id"</span>: self.device_id, <span class="tok-str">"batch_id"</span>: info[<span class="tok-str">"box_id"</span>],
                <span class="tok-str">"material"</span>: info[<span class="tok-str">"variety"</span>], <span class="tok-str">"ok"</span>: <span class="tok-kw">True</span>, <span class="tok-str">"snapshot_b64"</span>: snap_b64}
        self.client.<span class="tok-fn">publish</span>(self.TOPIC_SCAN, json.<span class="tok-fn">dumps</span>(body), qos=<span class="tok-num">1</span>)</pre>
            </div>
        </div>

        <div class="code-pane" id="pane-mqtt-go">
            <div class="code-card">
                <div class="code-bar">
                    <span>backend/internal/mqttclient/mqtt.go · Subscribe Telemetri &amp; Scan → SQLite · Publish Kontrol</span>
                    <button type="button" class="btn-copy" data-copy="code-mqtt-go">Salin</button>
                </div>
                <pre id="code-mqtt-go"><span class="tok-cmt">// Auto-reconnect &amp; subscribe ulang otomatis setiap terhubung ke broker lokal</span>
opts.<span class="tok-fn">SetOnConnectHandler</span>(<span class="tok-kw">func</span>(cl mqtt.Client) {
    cl.<span class="tok-fn">Subscribe</span>(m.cfg.TopicTelemetry, <span class="tok-num">1</span>, m.onTelemetry) <span class="tok-cmt">// silo/scm/telemetry/data</span>
    cl.<span class="tok-fn">Subscribe</span>(m.cfg.TopicScan,      <span class="tok-num">1</span>, m.onScan)      <span class="tok-cmt">// silo/scm/scan</span>
})

<span class="tok-kw">func</span> (m *Client) <span class="tok-fn">onTelemetry</span>(_ mqtt.Client, msg mqtt.Message) {
    <span class="tok-kw">var</span> t model.Telemetry
    <span class="tok-kw">if</span> err := json.<span class="tok-fn">Unmarshal</span>(msg.<span class="tok-fn">Payload</span>(), &amp;t); err == <span class="tok-kw">nil</span> {
        m.svc.<span class="tok-fn">IngestTelemetry</span>(t, time.<span class="tok-fn">Now</span>()) <span class="tok-cmt">// evaluasi risiko + simpan SQLite</span>
    }
}

<span class="tok-kw">func</span> (m *Client) <span class="tok-fn">onScan</span>(_ mqtt.Client, msg mqtt.Message) {
    <span class="tok-kw">var</span> p model.ScanPayload
    <span class="tok-kw">if</span> err := json.<span class="tok-fn">Unmarshal</span>(msg.<span class="tok-fn">Payload</span>(), &amp;p); err == <span class="tok-kw">nil</span> {
        m.svc.<span class="tok-fn">IngestScan</span>(p, time.<span class="tok-fn">Now</span>())      <span class="tok-cmt">// simpan batch + decode JPEG snapshot</span>
    }
}

<span class="tok-cmt">// Dipanggil endpoint POST /api/kontrol dari halaman Web /kendali</span>
<span class="tok-kw">func</span> (m *Client) <span class="tok-fn">Publish</span>(payload []<span class="tok-kw">byte</span>) <span class="tok-kw">error</span> {
    t := m.c.<span class="tok-fn">Publish</span>(m.cfg.TopicControl, <span class="tok-num">1</span>, <span class="tok-kw">false</span>, payload)
    t.<span class="tok-fn">WaitTimeout</span>(<span class="tok-num">5</span> * time.Second)
    <span class="tok-kw">return</span> t.<span class="tok-fn">Error</span>()
}</pre>
            </div>
        </div>
    </div>

    <div class="svc-grid" aria-label="Peta service lokal Raspberry Pi">
        <div class="svc-box">
            <span class="badge badge-both">:1883</span>
            <strong>mosquitto.service</strong>
            <small>Broker MQTT lokal untuk pertukaran pesan Pub/Sub.</small>
        </div>
        <div class="svc-box">
            <span class="badge badge-pub">:5000</span>
            <strong>silo-bridge.service</strong>
            <small>Python OpenCV–pyzbar + UART2 PL011 + stream <code>/cam/</code>.</small>
        </div>
        <div class="svc-box">
            <span class="badge badge-sub">:3000</span>
            <strong>silo-api.service</strong>
            <small>Backend Go Fiber + SQLite <code>silo.db</code> &amp; file snapshot JPEG.</small>
        </div>
        <div class="svc-box">
            <span class="badge tag-warning">:8000</span>
            <strong>silo-web.service</strong>
            <small>Dashboard PHP Native (<code>/</code>, <code>/riwayat</code>, <code>/kendali</code>, <code>/kamera</code>, <code>/informasi</code>).</small>
        </div>
        <div class="svc-box">
            <span class="badge tag-info">:8080</span>
            <strong>nginx.service</strong>
            <small>Reverse proxy 1 pintu lokal (<code>/</code>, <code>/api/</code>, <code>/cam/</code>).</small>
        </div>
    </div>
</section>
<?php
$content = (string)ob_get_clean();

silo_render_layout([
    'title'    => 'Informasi Sistem · Silo SCM',
    'active'   => 'informasi',
    'content'  => $content,
    'need_api' => false,
    'styles'   => ['/assets/informasi/informasi.css?v=4'],
    'scripts'  => ['/assets/informasi/informasi.js?v=4'],
]);