(function () {
  const S = window.Silo;
  const $ = (id) => document.getElementById(id);

  const camBase = S.camUrl;
  const streamImg = $('cam-stream');
  const fallback = $('cam-fallback');
  const fullLink = $('cam-full-link');

  if (fullLink) fullLink.href = camBase + '/';

  function setStatus(online, text) {
    $('cam-dot').className = 'dot ' + (online ? 'on' : 'off');
    $('cam-status-text').textContent = text;
  }

  function muatStream() {
    fallback.classList.remove('is-visible');
    streamImg.src = camBase + '/video_feed?t=' + Date.now();
  }

  streamImg.addEventListener('error', () => {
    fallback.classList.add('is-visible');
    setStatus(false, 'Stream offline');
  });

  streamImg.addEventListener('load', () => {
    fallback.classList.remove('is-visible');
    setStatus(true, 'Kamera aktif');
  });

  $('cam-retry-btn').addEventListener('click', muatStream);

  async function muatStatusKamera() {
    try {
      const r = await fetch(camBase + '/api/status', { cache: 'no-store' });
      if (!r.ok) throw new Error('status');
      const d = await r.json();
      const esp = d.telemetry || d.esp32 || d;
      const dist = esp.dist ?? esp.jarak_cm;
      const pwm  = esp.pwm;
      const st   = esp.state || d.belt_status || 'ONLINE';
      const last = d.last_result || {};
      const qr   = last.status || d.scan_phase || 'Siaga';
      const bat  = last.batch_id || last.id || d.active_scan_id || '-';

      $('cam-state-pill').textContent = 'STATE: ' + String(st).toUpperCase();
      $('cam-dist').textContent = dist !== undefined ? S.fmt(dist, 1) + ' cm' : '-- cm';
      $('cam-pwm').textContent  = pwm !== undefined ? String(pwm) : '--';
      $('cam-qr').textContent   = String(qr);
      $('cam-batch').textContent = String(bat);
      setStatus(true, 'Kamera & ESP32 aktif');
    } catch (e) {
      $('cam-state-pill').textContent = 'STATE: OFFLINE';
    }
  }

  async function muatGaleri() {
    const grid = $('snap-grid');
    try {
      const list = (await S.api.get('/kamera/snapshots', { params: { limit: 12 } })).data.data || [];
      $('snap-count').textContent = list.length;
      grid.replaceChildren();
      if (list.length === 0) {
        grid.append(S.el('div', 'Belum ada snapshot barang VALID tersimpan.', 'empty'));
        return;
      }
      list.forEach((item) => {
        const a = document.createElement('a');
        a.className = 'snap-item';
        a.href = '/riwayat/' + encodeURIComponent(item.batch_id);

        const img = document.createElement('img');
        img.src = item.snapshot.startsWith('http') ? item.snapshot : (S.apiOrigin + item.snapshot);
        img.alt = item.batch_id;
        img.loading = 'lazy';

        const meta = S.el('div', null, 'snap-meta');
        meta.append(
          S.el('strong', item.batch_id, 'mono'),
          S.el('small', (item.material || 'Material') + ' · ' + S.tanggalJam(item.ts))
        );
        a.append(img, meta);
        grid.append(a);
      });
    } catch (e) {
      grid.replaceChildren(S.el('div', S.pesanGalat(e), 'empty'));
    }
  }

  muatStream();
  muatStatusKamera();
  muatGaleri();
  setInterval(muatStatusKamera, 2000);
  setInterval(muatGaleri, 8000);
})();
