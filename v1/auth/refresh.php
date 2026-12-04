<?php
include_once __DIR__ . '/../../koneks.php';
include_once __DIR__ . '/../../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method tidak diizinkan', 405);

$d = input_json();
if (empty($d['refresh_token'])) json_error('Refresh token wajib diisi', 400);
$p = jwt_verify($d['refresh_token'], JWT_REFRESH_SECRET);
if (!$p || !isset($p['id'])) json_error('Refresh token tidak valid', 401);

$simpan = db_row($conn,
    'SELECT id FROM refresh_tokens WHERE token = ? AND revoked = 0',
    's', [$d['refresh_token']]);
if (!$simpan) json_error('Refresh token telah dicabut (logout)', 401);

$user = db_row($conn, 'SELECT * FROM users WHERE id = ?', 'i', [(int)$p['id']]);
if (!$user || !$user['aktif']) json_error('Sesi tidak aktif', 401);

json_ok([
    'access_token'   => jwt_sign([
        'id' => (int)$user['id'], 'nama' => $user['nama'],
        'email' => $user['email'], 'role' => $user['role']
    ], JWT_SECRET),
    'token_type'     => 'Bearer',
    'berlaku_hingga' => 'logout'
], 'Access token diperbarui');
