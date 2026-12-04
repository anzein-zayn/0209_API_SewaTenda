<?php
include_once __DIR__ . '/../../koneks.php';
include_once __DIR__ . '/../../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method tidak diizinkan', 405);

$user = auth_user($conn);
$d = input_json();
if (!empty($d['refresh_token'])) {
    db_exec($conn,
        'UPDATE refresh_tokens SET revoked = 1 WHERE token = ? AND id_user = ?',
        'si', [$d['refresh_token'], (int)$user['id']]);
} else {
    db_exec($conn, 'UPDATE refresh_tokens SET revoked = 1 WHERE id_user = ?',
            'i', [(int)$user['id']]);
}
db_exec($conn, 'UPDATE users SET aktif = 0 WHERE id = ?', 'i', [(int)$user['id']]);
json_ok(null, 'Logout berhasil, token telah dicabut');
