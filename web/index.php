<?php
declare(strict_types=1);

/**
 * Front-controller PHP polos (tanpa Laravel).
 * Jalankan lokal: php -S 0.0.0.0:8000 web/index.php
 */

$root = dirname(__DIR__);
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($uri, '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// 1) Layani aset statis per modul job: /assets/{modul}/{file}
if (preg_match('#^/assets/(shared|ringkasan|riwayat|kendali|kamera|informasi)/([a-zA-Z0-9._-]+)$#', $path, $m)) {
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

// 2) Endpoint segarkan JWT token (POST /silo/token)
if ($path === '/silo/token' && $method === 'POST') {
    require_once $root . '/shared/php/token.php';
    header('Content-Type: application/json; charset=utf-8');
    $tok = silo_token(true);
    if ($tok === null) {
        http_response_code(503);
        echo json_encode(['pesan' => 'Gagal login ke API Go. Cek SILO_OPERATOR_* / ADMIN_* di .env.']);
        exit;
    }
    echo json_encode(['token' => $tok]);
    exit;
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

if ($path === '/informasi') {
    require $root . '/informasi/php/index.php';
    exit;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "404 - Halaman tidak ditemukan: {$path}";
