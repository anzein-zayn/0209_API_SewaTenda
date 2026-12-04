<?php
include_once __DIR__ . '/../../koneks.php';
include_once __DIR__ . '/../../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method tidak diizinkan', 405);

$d = input_json();
required_fields($d, ['email', 'password']);
$user = db_row($conn, 'SELECT * FROM users WHERE email = ?', 's', [$d['email']]);
if (!$user || !password_verify($d['password'], $user['password'])) {
    json_error('Email atau password salah', 401);
}

// Login mengaktifkan sesi; access token unlimited sampai logout.
db_exec($conn, 'UPDATE users SET aktif = 1 WHERE id = ?', 'i', [(int)$user['id']]);

$access = jwt_sign([
    'id' => (int)$user['id'], 'nama' => $user['nama'],
    'email' => $user['email'], 'role' => $user['role']
], JWT_SECRET);

$refresh = jwt_sign([
    'id' => (int)$user['id'], 'jti' => $user['id'] . '-' . microtime(true)
], JWT_REFRESH_SECRET);

db_exec($conn, 'INSERT INTO refresh_tokens (id_user, token) VALUES (?, ?)',
        'is', [(int)$user['id'], $refresh]);

json_ok([
    'access_token'   => $access,
    'refresh_token'  => $refresh,
    'token_type'     => 'Bearer',
    'berlaku_hingga' => 'logout',
    'user' => [
        'id'    => (int)$user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'role'  => $user['role']
    ]
], 'Login berhasil');
