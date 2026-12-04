<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') json_error('Method tidak diizinkan', 405);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!db_row($conn, 'SELECT id_pengembalian FROM pengembalian WHERE id_pengembalian = ?', 'i', [$id])) {
    json_error('Pengembalian tidak ditemukan', 404);
}
$d = input_json();
$status = $d['status_denda'] ?? null;
if (!in_array($status, ['belum_bayar', 'lunas'], true)) json_error('status_denda tidak valid', 422);
db_exec($conn, 'UPDATE pengembalian SET status_denda = ? WHERE id_pengembalian = ?', 'si', [$status, $id]);
json_ok(['id' => $id, 'status_denda' => $status], 'Status denda diperbarui');
