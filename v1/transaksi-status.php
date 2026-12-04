<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') json_error('Method tidak diizinkan', 405);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!db_row($conn, 'SELECT id_transaksi FROM transaksi WHERE id_transaksi = ?', 'i', [$id])) {
    json_error('Transaksi tidak ditemukan', 404);
}
$d = input_json();
$status = $d['status'] ?? null;
if (!in_array($status, ['disewa', 'dikembalikan', 'terlambat'], true)) {
    json_error('Status tidak valid', 422);
}
db_exec($conn, 'UPDATE transaksi SET status = ? WHERE id_transaksi = ?', 'si', [$status, $id]);
json_ok(['id' => $id, 'status' => $status], 'Status diperbarui');
