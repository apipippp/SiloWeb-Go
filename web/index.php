<?php
declare(strict_types=1);

/**
 * Front-controller PHP polos (tanpa Laravel).
 * Jalankan lokal: php -S 0.0.0.0:8000 web/index.php
 */

$root = dirname(__DIR__);
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($uri, '/');

// 1) Layani aset statis per modul job: /assets/{modul}/{file}
$assetModules = ['shared', 'ringkasan', 'riwayat', 'kendali', 'kamera'];
if (preg_match('#^/assets/([a-z]+)/([a-zA-Z0-9._-]+)$#', $path, $m) && in_array($m[1], $assetModules, true)) {
    $file = $root . DIRECTORY_SEPARATOR . $m[1] . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . $m[2];
    if (is_file($file)) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'json' => 'application/json; charset=utf-8',
            default => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=300');
        readfile($file);
        exit;
    }
    http_response_code(404);
    echo 'Asset tidak ditemukan';
    exit;
}

// 2) Sesi login operator (proteksi seluruh halaman dashboard)
require_once $root . '/shared/php/session.php';

if ($path === '/login') {
    $method_login = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    silo_session_start();
    if ($method_login === 'POST') {
        $nama = trim($_POST['nama'] ?? '');
        $pass = (string)($_POST['password'] ?? '');
        if (silo_login($nama, $pass)) {
            header('Location: /');
            exit;
        }
        $GLOBALS['login_galat'] = 'Nama atau password salah.';
        require $root . '/shared/php/login.php';
        exit;
    }
    if (silo_current_operator() !== null) {
        header('Location: /');
        exit;
    }
    require $root . '/shared/php/login.php';
    exit;
}

if ($path === '/logout' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    silo_logout();
    header('Location: /login');
    exit;
}

// Semua halaman selain /login wajib sudah masuk sesi
if ($path !== '/login') {
    silo_require_login();
}

// 3) Routing halaman per folder job
if ($path === '/' || $path === '/dashboard' || $path === '/ringkasan') {
    require $root . '/ringkasan/php/index.php';
    exit;
}

if ($path === '/riwayat' || $path === '/tracking') {
    require $root . '/riwayat/php/index.php';
    exit;
}

if (preg_match('#^/(?:riwayat|tracking)/([^/]+)$#', $path, $m)) {
    $kode = urldecode($m[1]);
    require $root . '/riwayat/php/detail.php';
    exit;
}

if ($path === '/kendali') {
    require $root . '/kendali/php/index.php';
    exit;
}

if ($path === '/kamera') {
    require $root . '/kamera/php/index.php';
    exit;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "404 - Halaman tidak ditemukan: {$path}";
