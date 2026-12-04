<?php
include_once __DIR__ . '/../../koneks.php';
include_once __DIR__ . '/../../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method tidak diizinkan', 405);

$d = input_json();
required_fields($d, ['nama', 'email', 'password']);
// ISS-04: batas minimal password (rekomendasi 8 karakter).
if (strlen((string)$d['password']) < 8) {
    json_error('Validasi gagal', 422, ['password' => 'Minimal 8 karakter']);
}
// ISS-03: saat ini hanya satu peran Admin; role dari body sengaja diabaikan
// agar endpoint public tidak bisa membuat akun istimewa.
$hash = password_hash($d['password'], PASSWORD_BCRYPT);

db_exec($conn, 'INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)',
        'ssss', [$d['nama'], $d['email'], $hash, 'admin']);

json_ok([
    'id'    => (int)mysqli_insert_id($conn),
    'nama'  => $d['nama'],
    'email' => $d['email']
], 'Registrasi berhasil', 201);
