<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
silo_config(); // muat .env lebih awal (sebelum header terkirim)

/**
 * Sesi login operator sederhana (PHP native, tanpa database).
 *
 * Kredensial operator disimpan di .env sebagai daftar:
 *   SILO_OPERATORS="nama:password;nama:password;..."
 * Contoh:
 *   SILO_OPERATORS="Afif:afif123;Ardina:ardina456;Ardhis:ardhis789"
 *
 * Login benar  -> $_SESSION['operator'] = nama, dan $_SESSION['fingerprint']
 *                 (hash agen-browser + potongan kredensial, agar cookie tidak
 *                  bisa dipindahkan ke browser lain).
 * Logout       -> session dihancurkan total.
 */
function silo_session_start(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            // 'secure' => true, // aktifkan jika sudah dijalankan di belakang HTTPS
        ]);
        session_start();
    }
}

function silo_operators(): array
{
    $raw = silo_env('SILO_OPERATORS', '');
    $out = [];
    foreach (explode(';', $raw) as $pair) {
        $pair = trim($pair);
        if ($pair === '' || !str_contains($pair, ':')) {
            continue;
        }
        [$nama, $pass] = explode(':', $pair, 2);
        $nama = trim($nama);
        if ($nama !== '' && trim($pass) !== '') {
            $out[strtolower($nama)] = trim($pass);
        }
    }
    return $out;
}

function silo_fingerprint(string $nama, string $pass): string
{
    return hash('sha256', $nama . '|' . $pass . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

function silo_current_operator(): ?string
{
    silo_session_start();
    if (empty($_SESSION['operator']) || empty($_SESSION['fingerprint'])) {
        return null;
    }
    return $_SESSION['operator'];
}

function silo_login(string $nama, string $pass): bool
{
    $ops = silo_operators();
    $key = strtolower(trim($nama));
    if (!isset($ops[$key]) || !hash_equals($ops[$key], $pass)) {
        usleep(400_000); // perlambat percobaan menebak
        return false;
    }
    silo_session_start();
    session_regenerate_id(true);
    $_SESSION['operator']    = $nama;
    $_SESSION['fingerprint'] = silo_fingerprint($key, $pass);
    return true;
}

function silo_logout(): void
{
    silo_session_start();
    $_SESSION = [];
    session_destroy();
}

function silo_require_login(): void
{
    if (silo_current_operator() === null) {
        header('Location: /login');
        exit;
    }
}

