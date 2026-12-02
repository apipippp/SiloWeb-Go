<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Mengambil token JWT dari backend Go menggunakan akun operator pada .env.
 * Token di-cache sementara di berkas temp lokal selama 6 jam.
 */
function silo_token(bool $refresh = false): ?string
{
    $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'silo_web_go_jwt.json';

    if (!$refresh && is_file($cacheFile)) {
        $raw = @file_get_contents($cacheFile);
        if (is_string($raw)) {
            $data = json_decode($raw, true);
            if (is_array($data) && !empty($data['token']) && ($data['expires_at'] ?? 0) > time()) {
                return (string)$data['token'];
            }
        }
    }

    $cfg = silo_config();
    $payload = json_encode([
        'email'    => $cfg['operator_email'],
        'password' => $cfg['operator_password'],
    ]);

    $ctx = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content'       => $payload,
            'timeout'       => 5,
            'ignore_errors' => true,
        ],
    ]);

    $res = @file_get_contents($cfg['api_internal_url'] . '/auth/login', false, $ctx);
    if (!is_string($res)) {
        return null;
    }
    $json = json_decode($res, true);
    $token = $json['data']['token'] ?? null;
    if (!is_string($token) || $token === '') {
        return null;
    }

    @file_put_contents($cacheFile, json_encode([
        'token'      => $token,
        'expires_at' => time() + (6 * 3600),
    ]));

    return $token;
}
