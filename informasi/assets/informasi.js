(function () {
  'use strict';

  // =========================================================================
  // 1. DATASHEET PINOUT ESP32 DEVKIT V1 (30-PIN) + INSPEKTOR INTERAKTIF
  // =========================================================================
  const LEFT_PINS = [
    { id: 'EN',  gpio: 'EN',      ds: 'RESET / CHIP_PU',             cat: 'power',    used: false, use: 'Reset Chip (Enable)', dir: 'Input Active-LOW · 3.3V', note: 'Tombol EN pada board untuk reset ESP32 secara hardware.' },
    { id: 'VP',  gpio: 'GPIO 36', ds: 'ADC1_CH0 · Input Only',       cat: 'unused',   used: false, use: 'Tidak dipakai (Cadangan ADC)', dir: 'Input Only (tanpa internal pull-up)', note: 'Tersedia untuk sensor analog tambahan.' },
    { id: 'VN',  gpio: 'GPIO 39', ds: 'ADC1_CH3 · Input Only',       cat: 'unused',   used: false, use: 'Tidak dipakai (Cadangan ADC)', dir: 'Input Only (tanpa internal pull-up)', note: 'Tersedia untuk sensor analog tambahan.' },
    { id: 'D34', gpio: 'GPIO 34', ds: 'ADC1_CH6 · Input Only',       cat: 'sensor',   used: true,  badge: 'MQ-2 Gas (ADC)', use: 'Sensor Gas MQ-2 (Pin AOUT)', dir: 'Analog Input 12-bit (0–4095) · 0–3.3V', note: 'Dibaca 8× rata-rata + filter EMA α=0,15. Alarm aktif jika >2000 dan mati saat <1800.' },
    { id: 'D35', gpio: 'GPIO 35', ds: 'ADC1_CH7 · Input Only',       cat: 'unused',   used: false, use: 'Tidak dipakai (Cadangan ADC)', dir: 'Input Only', note: 'Aman dipakai untuk ekspansi sensor analog (mis. load cell / kapasitas).' },
    { id: 'D32', gpio: 'GPIO 32', ds: 'ADC1_CH4 · PWM',              cat: 'uart',     used: true,  badge: 'UART2 RX2 ← Pi', use: 'UART2 RX2 ← Raspberry Pi Pin 8 (GPIO 14 TXD0)', dir: 'Serial RX 115200 bps · 3.3V TTL', note: 'Menerima SCAN_VALID, SCAN_INVALID, ITEM_CLEARED, serta perintah kontrol web (FAN/VENT/CONV).' },
    { id: 'D33', gpio: 'GPIO 33', ds: 'ADC1_CH5 · PWM',              cat: 'uart',     used: true,  badge: 'UART2 TX2 → Pi', use: 'UART2 TX2 → Raspberry Pi Pin 10 (GPIO 15 RXD0)', dir: 'Serial TX 115200 bps · 3.3V TTL', note: 'Mengirim JSON TELEM & SCAN_REQ ke /dev/serial0 (PL011 ttyAMA0). Kabel wajib disilang.' },
    { id: 'D25', gpio: 'GPIO 25', ds: 'DAC1 · PWM',                  cat: 'aktuator', used: true,  badge: 'L298N ENA (PWM)', use: 'Driver Motor L298N — Pin ENA (Kecepatan PWM)', dir: 'Output PWM (0–255) · 3.3V TTL', note: 'Dimodulasi PID diskrit pada rentang 62–125 (+ anti-stall) untuk perlambatan halus.' },
    { id: 'D26', gpio: 'GPIO 26', ds: 'DAC2 · PWM',                  cat: 'aktuator', used: true,  badge: 'L298N IN1', use: 'Driver Motor L298N — Pin IN1 (Arah / Rem)', dir: 'Digital Output · 3.3V TTL', note: 'IN1=HIGH, IN2=LOW untuk maju; IN1=HIGH, IN2=HIGH untuk rem dinamis aktif 180 ms.' },
    { id: 'D27', gpio: 'GPIO 27', ds: 'ADC2_CH7 · PWM',              cat: 'aktuator', used: true,  badge: 'L298N IN2', use: 'Driver Motor L298N — Pin IN2 (Arah / Rem)', dir: 'Digital Output · 3.3V TTL', note: 'Pasangan IN1 untuk kontrol arah sabuk dan pengereman singkat sebelum scan QR.' },
    { id: 'D14', gpio: 'GPIO 14', ds: 'HSPI_CLK · PWM',              cat: 'display',  used: true,  badge: 'LED Merah', use: 'Indikator LED Merah — Status INVALID / Karantina', dir: 'Digital Output Active-HIGH · R 220–330 Ω', note: 'Menyala terus saat QR tidak valid/kosong dan conveyor berhenti hingga barang diangkat.' },
    { id: 'D12', gpio: 'GPIO 12', ds: 'HSPI_MISO (Strap)',           cat: 'unused',   used: false, use: 'Tidak dipakai (Strapping Pin)', dir: 'Strapping Flash Voltage', note: 'Sengaja tidak dipakai karena pin strapping menentukan tegangan flash saat boot.' },
    { id: 'D13', gpio: 'GPIO 13', ds: 'HSPI_MOSI · PWM',             cat: 'display',  used: true,  badge: 'LED Hijau', use: 'Indikator LED Hijau — Status QR VALID', dir: 'Digital Output Active-HIGH · R 220–330 Ω', note: 'Menyala selama 2 detik ketika QR valid diterima dari Raspi sebelum barang masuk silo.' },
    { id: 'GND', gpio: 'GND',     ds: 'GROUND (0 V)',                cat: 'power',    used: true,  badge: 'Common GND', use: 'Common Ground (ESP32 ↔ Raspi Pin 6 ↔ LM2596 ↔ L298N)', dir: 'Referensi 0 V', note: 'Wajib disatukan antar seluruh modul agar sinyal UART2, PWM, dan sensor terbaca valid.' },
    { id: 'VIN', gpio: 'VIN 5V',  ds: '5V Power Input',              cat: 'power',    used: true,  badge: '5V LM2596 #2', use: 'Suplai 5 V dari Step-down LM2596 #2', dir: 'Power Input 5,0–5,2 V DC', note: 'Dipisahkan dari rel 12 V beban motor/kipas untuk mencegah brownout reset.' },
  ];

  const RIGHT_PINS = [
    { id: 'D23', gpio: 'GPIO 23', ds: 'VSPI_MOSI · PWM',             cat: 'aktuator', used: true,  badge: 'Servo Rejector', use: 'Servo SG90 Rejector — Pendorong Barang INVALID', dir: 'PWM 50 Hz (500–2400 µs) · 0° ↔ 90°', note: 'Standby di 0°. Saat barang INVALID terdeteksi (atau tombol Dorong di /kendali), hentak penuh 0° → 90° (tahan 450 ms) lalu balik ke 0°.' },
    { id: 'D22', gpio: 'GPIO 22', ds: 'I²C SCL (Default) · PWM',     cat: 'display',  used: true,  badge: 'LCD I²C SCL', use: 'LCD 16×2 I²C (PCF8574) — Jalur Clock (SCL)', dir: 'I²C Clock · 3.3V Open-Drain', note: 'Pasangan GPIO 21 (SDA). Menampilkan 4 layar status sensor & prioritas status scan QR.' },
    { id: 'TX0', gpio: 'GPIO 1',  ds: 'UART0 TX · USB Serial',       cat: 'unused',   used: false, use: 'Serial Monitor USB (Debug)', dir: 'USB-UART Bridge 115200 bps', note: 'Dipakai Serial Monitor USB (status, pidlog, tuning) — jangan disambung beban luar.' },
    { id: 'RX0', gpio: 'GPIO 3',  ds: 'UART0 RX · USB Serial',       cat: 'unused',   used: false, use: 'Serial Monitor USB (Debug)', dir: 'USB-UART Bridge 115200 bps', note: 'Menerima perintah debug/tuning live dari Serial Monitor laptop.' },
    { id: 'D21', gpio: 'GPIO 21', ds: 'I²C SDA (Default) · PWM',     cat: 'display',  used: true,  badge: 'LCD I²C SDA', use: 'LCD 16×2 I²C (PCF8574) — Jalur Data (SDA)', dir: 'I²C Data · Alamat 0x27 / 0x3F', note: 'Alamat I²C dipindai otomatis oleh lcdInit() saat ESP32 menyala.' },
    { id: 'D19', gpio: 'GPIO 19', ds: 'VSPI_MISO · PWM',             cat: 'aktuator', used: true,  badge: 'Relay Kipas (NC)', use: 'Modul Relay 1-Ch 12 V — Kontrol 2 Kipas Exhaust', dir: 'Digital Output Active-LOW (Kontak NC)', note: 'Pengkabelan kontak NC: relay OFF = kipas NYALA, relay ON = kipas MATI (logic terbalik di firmware).' },
    { id: 'D18', gpio: 'GPIO 18', ds: 'VSPI_CLK · PWM',              cat: 'aktuator', used: true,  badge: 'Servo SG90 Vent', use: 'Servo SG90 — Penggerak Katup Ventilasi Atap Silo', dir: 'PWM 50 Hz (1–2 ms) · 0° / 90°', note: 'Sudut 0° (tutup) & 90° (buka) via library ESP32Servo berdasarkan histeresis RH & gas.' },
    { id: 'D5',  gpio: 'GPIO 5',  ds: 'VSPI_CS0 · PWM (Strap)',      cat: 'unused',   used: false, use: 'Tidak dipakai (Cadangan)', dir: 'GPIO / SPI CS', note: 'Tersedia bila dibutuhkan.' },
    { id: 'TX2', gpio: 'GPIO 17', ds: 'U2TXD (Default) · PWM',       cat: 'sensor',   used: true,  badge: 'HC-SR04 ECHO', use: 'Sensor Ultrasonik HC-SR04 — Pin ECHO (via Divider)', dir: 'Digital Input 3.3V (WAJIB pembagi 5V→3.3V)', note: 'UART2 bawaan dipindah via GPIO Matrix ke D32/D33 agar wiring HC-SR04 tetap di 16/17.' },
    { id: 'RX2', gpio: 'GPIO 16', ds: 'U2RXD (Default) · PWM',       cat: 'sensor',   used: true,  badge: 'HC-SR04 TRIG', use: 'Sensor Ultrasonik HC-SR04 — Pin TRIG', dir: 'Digital Output Pulsa 10 µs · 3.3V', note: 'Memicu median-of-5 ping tiap 60 ms untuk umpan balik PID conveyor (SP 20,5 cm).' },
    { id: 'D4',  gpio: 'GPIO 4',  ds: 'ADC2_CH0 · TOUCH0 · PWM',     cat: 'sensor',   used: true,  badge: 'DHT22 Data', use: 'Sensor Suhu & Kelembapan DHT22 (AM2302)', dir: 'Digital 1-Wire · Sampling 2 dtk', note: 'Validasi anti-NaN; memicu histeresis kipas (>28°C/<27°C) dan servo (<50%/≥70%/>80% RH).' },
    { id: 'D2',  gpio: 'GPIO 2',  ds: 'ADC2_CH2 · LED_BUILTIN',      cat: 'unused',   used: false, use: 'Tidak dipakai (LED Onboard)', dir: 'Strapping / LED Biru', note: 'Dibiarkan bebas agar proses flashing ESP32 selalu lancar.' },
    { id: 'D15', gpio: 'GPIO 15', ds: 'HSPI_CS0 · ADC2_CH3 (Strap)', cat: 'unused',   used: false, use: 'Tidak dipakai (Cadangan)', dir: 'GPIO / PWM', note: 'Pin strapping log boot; tidak digunakan.' },
    { id: 'GND2',gpio: 'GND',     ds: 'GROUND (0 V)',                cat: 'power',    used: true,  badge: 'Common GND', use: 'Common Ground Sistem', dir: 'Referensi 0 V', note: 'Terhubung paralel dengan seluruh pin GND sistem.' },
    { id: '3V3', gpio: '3V3',     ds: '3.3V Regulated Output',       cat: 'power',    used: false, use: 'Output 3.3V Internal Regulator', dir: 'Power Out 3.3V (maks ~300 mA)', note: 'Hanya untuk referensi logika ringan; jangan menyuplai motor/servo dari pin 3V3.' },
  ];

  const CAT_LABEL = {
    sensor: ['Sensor', 'cat-sensor'],
    aktuator: ['Aktuator', 'cat-aktuator'],
    display: ['LCD & LED', 'cat-display'],
    uart: ['UART2 Raspi', 'cat-uart'],
    power: ['Power / GND', 'cat-power'],
    unused: ['Cadangan', 'cat-gnd'],
  };

  const leftEl = document.getElementById('esp-left');
  const rightEl = document.getElementById('esp-right');
  const tbody = document.getElementById('wiring-tbody');

  function makePinBtn(pin, side) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pin-row ' + (pin.used ? 'is-used' : 'is-unused') +
      (pin.id === 'VIN' || pin.id === '3V3' ? ' is-pwr' : '') +
      (pin.id.startsWith('GND') ? ' is-gnd' : '');
    btn.dataset.pinId = pin.id;
    btn.dataset.cat = pin.cat;
    btn.dataset.used = pin.used ? '1' : '0';

    const cls = (CAT_LABEL[pin.cat] || CAT_LABEL.unused)[1];
    const badgeHtml = pin.badge ? `<span class="pin-use ${cls}">${pin.badge}</span>` : '';
    const dsHtml = `<span class="pin-ds">${pin.ds}</span>`;
    const padHtml = `<span class="pin-pad">${pin.id === 'GND2' ? 'GND' : pin.id}</span>`;

    btn.innerHTML = side === 'left'
      ? `${badgeHtml}${dsHtml}${padHtml}`
      : `${padHtml}${dsHtml}${badgeHtml}`;

    btn.addEventListener('click', () => selectPin(pin, btn));
    return btn;
  }

  function selectPin(pin, btn) {
    document.querySelectorAll('.pin-row.is-selected').forEach(el => el.classList.remove('is-selected'));
    if (btn) btn.classList.add('is-selected');
    const [lbl, cls] = CAT_LABEL[pin.cat] || CAT_LABEL.unused;
    document.getElementById('ins-title').textContent = `${pin.id === 'GND2' ? 'GND' : pin.id} · ${pin.gpio}`;
    const b = document.getElementById('ins-badge');
    b.textContent = lbl;
    b.className = 'pin-use ' + cls;
    document.getElementById('ins-ds').textContent = pin.ds;
    document.getElementById('ins-use').textContent = pin.use;
    document.getElementById('ins-dir').textContent = pin.dir;
    document.getElementById('ins-note').textContent = pin.note;
  }

  LEFT_PINS.forEach(p => leftEl.appendChild(makePinBtn(p, 'left')));
  RIGHT_PINS.forEach(p => rightEl.appendChild(makePinBtn(p, 'right')));

  // Default pilih D21 (SDA) saat halaman dibuka
  const defaultBtn = rightEl.querySelector('[data-pin-id="D21"]');
  selectPin(RIGHT_PINS.find(p => p.id === 'D21'), defaultBtn);

  // Isi tabel ringkas wiring hanya untuk pin terpakai
  const allUsed = [...LEFT_PINS, ...RIGHT_PINS].filter(p => p.used && p.id !== 'GND2');
  allUsed.forEach(p => {
    const [lbl, cls] = CAT_LABEL[p.cat] || CAT_LABEL.unused;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="col-pin"><strong class="mono" style="color:var(--ink);">${p.id} (${p.gpio})</strong></td>
      <td class="mono">${p.ds}</td>
      <td><strong>${p.use}</strong></td>
      <td class="col-cat"><span class="pin-use ${cls}">${lbl}</span></td>
      <td style="font-size:12.5px;color:#4a386d;">${p.note}</td>
    `;
    tbody.appendChild(tr);
  });

  // Filter chips
  document.querySelectorAll('#pin-filters .chip').forEach(ch => {
    ch.addEventListener('click', () => {
      document.querySelectorAll('#pin-filters .chip').forEach(c => c.classList.remove('is-active'));
      ch.classList.add('is-active');
      const f = ch.dataset.filter;
      document.querySelectorAll('.pin-row').forEach(row => {
        let match = true;
        if (f === 'used') match = row.dataset.used === '1';
        else if (f !== 'all') match = row.dataset.cat === f;
        row.classList.toggle('is-dim', !match);
      });
    });
  });

  // =========================================================================
  // 2. CODE LOGIC TABS (SCOPED PER SECTION) + COPY BUTTON
  // =========================================================================
  document.querySelectorAll('[data-tab-group]').forEach(group => {
    const btns = group.querySelectorAll('.code-tabs .chip');
    const panes = group.querySelectorAll('.code-pane');
    btns.forEach(btn => {
      btn.addEventListener('click', () => {
        btns.forEach(b => b.classList.remove('is-active'));
        panes.forEach(p => p.classList.remove('is-active'));
        btn.classList.add('is-active');
        const pane = group.querySelector('#' + btn.dataset.tab);
        if (pane) pane.classList.add('is-active');
      });
    });
  });

  document.querySelectorAll('.btn-copy').forEach(btn => {
    btn.addEventListener('click', () => {
      const pre = document.getElementById(btn.dataset.copy);
      if (!pre) return;
      navigator.clipboard?.writeText(pre.innerText).then(() => {
        const old = btn.textContent;
        btn.textContent = 'Tersalin ✓';
        setTimeout(() => { btn.textContent = old; }, 1400);
      });
    });
  });

  // =========================================================================
  // 3. SERIAL PLOTTER PID VS PWM (SIMULASI AKURAT + LIVE ESP32)
  // =========================================================================
  const canvas = document.getElementById('pid-canvas');
  const ctx = canvas.getContext('2d');
  const MAX_PTS = 110;
  let mode = 'sim'; // 'sim' | 'live'
  let simPaused = false;
  let history = [];

  // Parameter simulasi (default persis esp32_silo_raspi.ino)
  const sim = {
    kp: 6.5, ki: 0.45, kd: 4.0, sp: 20.5, startDist: 5.0,
    pwmMin: 62, pwmMax: 125, leadCm: 0.35, tolCm: 0.4, dt: 0.06,
    meas: 5.0, prevMeas: 5.0, integ: 0, first: true,
    stallRef: 5.0, stallMs: 0, boost: 0, elapsedMs: 0,
    state: 'APPROACH', holdMs: 0, simulateStall: false,
  };

  function resetSim() {
    sim.meas = sim.startDist;
    sim.prevMeas = sim.startDist;
    sim.integ = 0;
    sim.first = true;
    sim.stallRef = sim.startDist;
    sim.stallMs = 0;
    sim.boost = 0;
    sim.elapsedMs = 0;
    sim.state = 'APPROACH';
    sim.holdMs = 0;
    history = [];
    for (let i = 0; i < 12; i++) {
      history.push({ dist: sim.startDist, sp: sim.sp, pwm: 0, err: Math.max(0, sim.sp - sim.startDist), p: 0, i: 0, d: 0, boost: 0, state: 'IDLE' });
    }
    drawPlotter();
  }

  function stepSim() {
    if (simPaused) return;
    sim.elapsedMs += sim.dt * 1000;
    let pwm = 0, pTerm = 0, iTerm = 0, dTerm = 0;
    let err = Math.max(0, sim.sp - sim.meas);

    if (sim.state === 'APPROACH') {
      const dMeas = sim.first ? 0 : (sim.meas - sim.prevMeas) / sim.dt;
      sim.prevMeas = sim.meas;
      sim.first = false;

      if (Math.abs(sim.meas - sim.stallRef) >= 0.35) {
        sim.stallRef = sim.meas;
        sim.stallMs = sim.elapsedMs;
        sim.boost = (sim.boost * 0.65 < 1.0) ? 0 : sim.boost * 0.65;
      } else if (err > sim.tolCm && (sim.elapsedMs - sim.stallMs >= 400)) {
        sim.boost = Math.min(sim.boost + 12.0, 45.0);
        sim.stallMs = sim.elapsedMs;
      }

      sim.integ += err * sim.dt;
      if (sim.ki > 0.0001) {
        const maxI = 35.0 / sim.ki;
        sim.integ = Math.max(0, Math.min(sim.integ, maxI));
      } else {
        sim.integ = 0;
      }

      pTerm = sim.kp * err;
      iTerm = sim.ki * sim.integ;
      dTerm = sim.kd * dMeas;
      const u = sim.pwmMin + pTerm + iTerm - dTerm + sim.boost;
      pwm = Math.max(sim.pwmMin, Math.min(sim.pwmMax, Math.round(u)));

      // Model gerak belt fisik (dengan opsi simulasi belt seret di 11-14 cm)
      const inStallZone = sim.simulateStall && sim.meas >= 11.0 && sim.meas <= 14.0;
      const friction = inStallZone ? 96 : 52;
      const speedCmPerSec = pwm > friction ? (pwm - friction) * 0.145 : 0.08;
      const noise = (Math.random() - 0.5) * 0.08;
      sim.meas = Math.min(24.0, sim.meas + speedCmPerSec * sim.dt + noise);
      err = Math.max(0, sim.sp - sim.meas);

      if (sim.meas >= sim.sp - sim.leadCm) {
        sim.state = 'BRAKE_180ms';
        sim.holdMs = 0;
      }
    } else if (sim.state === 'BRAKE_180ms') {
      pwm = 0;
      sim.holdMs += sim.dt * 1000;
      sim.meas = Math.min(24.0, sim.meas + 0.05);
      err = Math.max(0, sim.sp - sim.meas);
      if (sim.holdMs >= 180) {
        sim.state = 'WAIT_SCAN';
        sim.holdMs = 0;
      }
    } else if (sim.state === 'WAIT_SCAN') {
      pwm = 0;
      sim.holdMs += sim.dt * 1000;
      if (sim.holdMs >= 1400) {
        sim.state = 'VALID_HOLD';
        sim.holdMs = 0;
      }
    } else if (sim.state === 'VALID_HOLD') {
      pwm = 0;
      sim.holdMs += sim.dt * 1000;
      if (sim.holdMs >= 1200) {
        resetSim();
        return;
      }
    }

    pushSample({
      dist: sim.meas, sp: sim.sp, pwm: pwm, err: err,
      p: pTerm, i: iTerm, d: dTerm, boost: sim.boost, state: sim.state,
    });
  }

  function pushSample(s) {
    history.push(s);
    if (history.length > MAX_PTS) history.shift();
    document.getElementById('ps-dist').textContent = (s.dist >= 0 ? s.dist.toFixed(1) + ' cm' : '--');
    document.getElementById('ps-err').textContent = s.err.toFixed(2) + ' cm';
    document.getElementById('ps-pwm').textContent = String(Math.round(s.pwm));
    document.getElementById('ps-pid').textContent = `${s.p.toFixed(1)} / ${s.i.toFixed(1)} / ${s.d.toFixed(1)}`;
    document.getElementById('ps-boost').textContent = '+' + Math.round(s.boost);
    document.getElementById('ps-state').textContent = s.state;
    drawPlotter();
  }

  function drawPlotter() {
    const rect = canvas.parentElement.getBoundingClientRect();
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const W = Math.max(300, Math.floor(rect.width));
    const H = Math.max(220, Math.floor(rect.height));
    if (canvas.width !== W * dpr || canvas.height !== H * dpr) {
      canvas.width = W * dpr;
      canvas.height = H * dpr;
    }
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const padL = 52, padR = 50, padT = 20, padB = 30;
    const pw = W - padL - padR;
    const ph = H - padT - padB;
    const maxDist = 25;
    const maxPwm = 140;

    // Background
    ctx.fillStyle = '#120d1f';
    ctx.fillRect(0, 0, W, H);

    // Grid horizontal + axis labels
    ctx.font = '10.5px "IBM Plex Mono", monospace';
    ctx.lineWidth = 1;
    for (let i = 0; i <= 5; i++) {
      const y = padT + (ph * i / 5);
      ctx.strokeStyle = 'rgba(167,139,250,0.14)';
      ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(W - padR, y); ctx.stroke();

      const dVal = (maxDist * (5 - i) / 5).toFixed(0);
      ctx.fillStyle = '#7dd3fc';
      ctx.textAlign = 'right';
      ctx.fillText(dVal + 'cm', padL - 6, y + 3.5);

      const pVal = Math.round(maxPwm * (5 - i) / 5);
      ctx.fillStyle = '#f9a8d4';
      ctx.textAlign = 'left';
      ctx.fillText(pVal, W - padR + 6, y + 3.5);
    }

    // Vertical grid lines
    for (let i = 0; i <= 10; i++) {
      const x = padL + (pw * i / 10);
      ctx.strokeStyle = 'rgba(167,139,250,0.08)';
      ctx.beginPath(); ctx.moveTo(x, padT); ctx.lineTo(x, H - padB); ctx.stroke();
    }

    const yDist = v => padT + ph - (Math.max(0, Math.min(maxDist, v)) / maxDist) * ph;
    const yPwm  = v => padT + ph - (Math.max(0, Math.min(maxPwm, v)) / maxPwm) * ph;
    const spCur = (mode === 'sim') ? sim.sp : 20.5;

    // Tolerance band (SP ± 0.4 cm)
    ctx.fillStyle = 'rgba(251,191,36,0.12)';
    const yTop = yDist(spCur + 0.4), yBot = yDist(spCur - 0.4);
    ctx.fillRect(padL, yTop, pw, Math.max(2, yBot - yTop));

    // Setpoint dashed line
    ctx.save();
    ctx.setLineDash([6, 4]);
    ctx.strokeStyle = '#fbbf24';
    ctx.lineWidth = 1.6;
    ctx.beginPath();
    ctx.moveTo(padL, yDist(spCur));
    ctx.lineTo(W - padR, yDist(spCur));
    ctx.stroke();
    ctx.restore();

    if (history.length > 1) {
      const xAt = idx => padL + (idx / (MAX_PTS - 1)) * pw;
      const offset = MAX_PTS - history.length;

      function trace(getter, mapper, color, width) {
        ctx.strokeStyle = color;
        ctx.lineWidth = width;
        ctx.beginPath();
        let started = false;
        for (let i = 0; i < history.length; i++) {
          const val = getter(history[i]);
          if (val < 0) { started = false; continue; }
          const x = xAt(offset + i);
          const y = mapper(val);
          if (!started) { ctx.moveTo(x, y); started = true; }
          else ctx.lineTo(x, y);
        }
        ctx.stroke();
      }

      trace(s => s.err,  yDist, '#34d399', 1.8);
      trace(s => s.pwm,  yPwm,  '#f472b6', 2.4);
      trace(s => s.dist, yDist, '#38bdf8', 2.6);
    }

    // Footer axis captions
    ctx.fillStyle = '#9f8ec4';
    ctx.textAlign = 'left';
    ctx.fillText('← Jarak / Error (cm)', padL, H - 8);
    ctx.textAlign = 'right';
    ctx.fillText('PWM Output (0–125) →', W - padR, H - 8);
  }

  // Bind sliders
  function bindSlider(id, valId, key) {
    const el = document.getElementById(id);
    const out = document.getElementById(valId);
    el.addEventListener('input', () => {
      sim[key] = parseFloat(el.value);
      out.textContent = el.value;
    });
  }
  bindSlider('sl-kp', 'val-kp', 'kp');
  bindSlider('sl-ki', 'val-ki', 'ki');
  bindSlider('sl-kd', 'val-kd', 'kd');
  bindSlider('sl-sp', 'val-sp', 'sp');
  bindSlider('sl-start', 'val-start', 'startDist');

  document.getElementById('chk-stall').addEventListener('change', e => {
    sim.simulateStall = e.target.checked;
    resetSim();
  });
  document.getElementById('btn-sim-restart').addEventListener('click', () => {
    simPaused = false;
    document.getElementById('btn-sim-pause').textContent = 'Jeda';
    resetSim();
  });
  document.getElementById('btn-sim-pause').addEventListener('click', e => {
    simPaused = !simPaused;
    e.target.textContent = simPaused ? 'Lanjutkan' : 'Jeda';
  });
  document.getElementById('btn-sim-reset').addEventListener('click', () => {
    const defs = [['sl-kp','val-kp','kp',6.5],['sl-ki','val-ki','ki',0.45],['sl-kd','val-kd','kd',4.0],['sl-sp','val-sp','sp',20.5],['sl-start','val-start','startDist',5.0]];
    defs.forEach(([i, v, k, d]) => {
      document.getElementById(i).value = d;
      document.getElementById(v).textContent = d;
      sim[k] = d;
    });
    document.getElementById('chk-stall').checked = false;
    sim.simulateStall = false;
    resetSim();
  });

  // Switch Simulasi vs Live ESP32
  const btnSim = document.getElementById('mode-sim');
  const btnLive = document.getElementById('mode-live');
  const simPanel = document.getElementById('sim-panel');
  const liveHint = document.getElementById('live-hint');
  const statusEl = document.getElementById('plotter-status');

  btnSim.addEventListener('click', () => {
    mode = 'sim';
    btnSim.classList.add('is-active');
    btnLive.classList.remove('is-active');
    simPanel.hidden = false;
    liveHint.hidden = true;
    statusEl.textContent = 'SIMULASI · pidStep() ESP32 (dt = 60 ms)';
    resetSim();
  });

  btnLive.addEventListener('click', () => {
    mode = 'live';
    btnLive.classList.add('is-active');
    btnSim.classList.remove('is-active');
    simPanel.hidden = true;
    liveHint.hidden = false;
    history = [];
    statusEl.textContent = 'LIVE ESP32 · Polling /cam/api/status (250 ms)';
    drawPlotter();
  });

  // =========================================================================
  // 4. POLLING LIVE STATUS ESP32 (TOPBAR PILL + LIVE PLOTTER)
  // =========================================================================
  const camApiUrl = (window.location.port === '8000')
    ? (window.location.protocol + '//' + window.location.hostname + ':5000/api/status')
    : '/cam/api/status';

  const liveDot = document.getElementById('info-live-dot');
  const liveText = document.getElementById('info-live-text');

  async function pollLive() {
    try {
      const r = await fetch(camApiUrl, { cache: 'no-store' });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      const t = d.telemetry || {};
      const ok = !!d.uart_connected;
      liveDot.className = 'dot ' + (ok ? 'on' : 'off');
      liveText.textContent = ok
        ? `ESP32 Online · ${t.state || 'IDLE'} · ${d.fps ? d.fps.toFixed(0) : '--'} FPS`
        : 'Bridge aktif · ESP32 Offline';

      if (mode === 'live') {
        const dist = typeof t.dist === 'number' ? t.dist : -1;
        const pwm = typeof t.pwm === 'number' ? t.pwm : 0;
        const err = dist >= 0 ? Math.max(0, 20.5 - dist) : 0;
        pushSample({
          dist, sp: 20.5, pwm, err,
          p: 6.5 * err, i: 0, d: 0, boost: 0,
          state: t.state || 'IDLE',
        });
      }
    } catch (_) {
      liveDot.className = 'dot off';
      liveText.textContent = 'Mode Offline (Simulasi Siap)';
    }
  }

  resetSim();
  setInterval(() => { if (mode === 'sim') stepSim(); }, 75);
  pollLive();
  setInterval(pollLive, 250);
  window.addEventListener('resize', drawPlotter);
})();
