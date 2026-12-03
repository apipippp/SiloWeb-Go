<?php
declare(strict_types=1);

/**
 * Konfigurasi ringan untuk frontend PHP polos.
 * Membaca berkas .env di root proyek agar sinkron otomatis dengan backend Go.
 */
function silo_load_env(string $path): void
{
    static $loaded = false;
    if ($loaded || !is_file($path)) {
        $loaded = true;
        return;
    }
    $loaded = true;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        $val = trim($val, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

function silo_env(string $key, string $default = ''): string
{
    $v = getenv($key);
    if ($v === false || trim($v) === '') {
        return $default;
    }
    return trim($v);
}

function silo_config(): array
{
    silo_load_env(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
    $port = silo_env('PORT', '3000');

    return [
        'api_internal_url'  => rtrim(silo_env('SILO_API_URL', "http://127.0.0.1:{$port}/api"), '/'),
        'api_public_url'    => silo_env('SILO_PUBLIC_API_URL', 'auto'),
        'cam_public_url'    => silo_env('SILO_CAM_URL', 'auto'),
        'operator_email'    => silo_env('SILO_OPERATOR_EMAIL', silo_env('ADMIN_EMAIL', 'admin@silo.local')),
        'operator_password' => silo_env('SILO_OPERATOR_PASSWORD', silo_env('ADMIN_PASSWORD', 'admin123')),
    ];
}
