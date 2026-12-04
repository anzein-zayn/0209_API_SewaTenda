<?php
include_once __DIR__ . '/../../koneks.php';
include_once __DIR__ . '/../../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method tidak diizinkan', 405);

$d = input_json();
required_fields($d, ['nama', 'email', 'password']);
$role = $d['role'] ?? 'admin';
$hash = password_hash($d['password'], PASSWORD_BCRYPT);

db_exec($conn, 'INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)',
        'ssss', [$d['nama'], $d['email'], $hash, $role]);

json_ok([
    'id'    => (int)mysqli_insert_id($conn),
    'nama'  => $d['nama'],
    'email' => $d['email']
], 'Registrasi berhasil', 201);
