<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

silo_session_start();

$galat = $GLOBALS['login_galat'] ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    if ($nama !== '' && $pass !== '' && silo_login($nama, $pass)) {
        header('Location: /');
        exit;
    }
    $galat = 'Nama atau password salah.';
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#a78bfa">
<title>Masuk · Silo SCM Monitor</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root {
    --ink:#3b2a5c; --muted:#8c7aa8; --line:#f0e7fb;
    --purple:#a78bfa; --purple-d:#7c3aed; --pink:#f9a8d4;
    color-scheme:light;
  }
  * { box-sizing:border-box; margin:0; padding:0; }
  body {
    font-family:"Plus Jakarta Sans",system-ui,sans-serif; color:var(--ink); font-size:14px; min-height:100vh;
    display:grid; place-items:center; padding:24px;
    background:
      radial-gradient(900px 600px at 0% 0%,#ede4ff 0,transparent 60%),
      radial-gradient(700px 520px at 100% 35%,#fde2f0 0,transparent 60%),
      #fbf7ff;
  }
  .card {
    width:100%; max-width:380px; background:rgba(255,255,255,.8);
    border:1.5px solid #e2d4fb; border-radius:24px; padding:32px 28px;
    box-shadow:0 14px 34px rgba(124,58,237,.12); backdrop-filter:blur(14px);
  }
  .brand { display:flex; align-items:center; gap:12px; margin-bottom:22px; }
  .logo {
    width:46px; height:46px; border-radius:15px; display:grid; place-items:center; flex:none;
    background:linear-gradient(135deg,#a78bfa,#f9a8d4 60%,#fde68a); color:#fff; font-weight:800; font-size:19px;
    box-shadow:0 8px 18px rgba(167,139,250,.38);
  }
  h1 { font-family:"Bricolage Grotesque",sans-serif; font-size:22px; letter-spacing:-.02em; }
  p.sub { font-size:12.5px; color:var(--muted); margin-top:3px; }
  label { display:block; font-size:12px; font-weight:700; margin:16px 0 6px; }
  input {
    width:100%; padding:11px 14px; border-radius:14px; border:1.5px solid #ddd0f5;
    font:inherit; color:var(--ink); background:#fff; outline:none; transition:border-color .15s, box-shadow .15s;
  }
  input:focus { border-color:var(--purple); box-shadow:0 0 0 4px rgba(167,139,250,.16); }
  button {
    width:100%; margin-top:22px; padding:12px; border:0; border-radius:999px; cursor:pointer;
    background:linear-gradient(135deg,#c4b5fd,#f9a8d4 60%,#fde68a);
    color:#4c1d95; font:inherit; font-weight:800; font-size:14px;
    box-shadow:0 8px 18px rgba(124,58,237,.22); transition:transform .15s;
  }
  button:hover { transform:translateY(-1px); }
  .galat {
    margin-top:16px; padding:10px 14px; border-radius:12px; font-size:12.5px; font-weight:600;
    background:#fef2f2; color:#b91c1c; border:1.5px solid #fecaca;
  }
  .foot { margin-top:18px; text-align:center; font-size:11.5px; color:var(--muted); }
</style>
</head>
<body>
  <form class="card" method="post" action="/login" autocomplete="off">
    <div class="brand">
      <span class="logo">S</span>
      <div>
        <h1>Silo SCM Monitor</h1>
        <p class="sub">Masuk dengan akun operator kelompok</p>
      </div>
    </div>

    <label for="nama">Nama operator</label>
    <input id="nama" name="nama" type="text" required placeholder="mis. Afif" autofocus>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" required placeholder="••••••••">

    <?php if ($galat !== ''): ?><div class="galat"><?= htmlspecialchars($galat, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <button type="submit">Masuk</button>
    <div class="foot">Akses kendali perangkat fisik — khusus operator terdaftar.</div>
  </form>
</body>
</html>
