<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') json_error('Method tidak diizinkan', 405);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$row = db_row($conn, 'SELECT id_unit, stok FROM unit_alat WHERE id_unit = ?', 'i', [$id]);
if (!$row) json_error('Data tidak ditemukan', 404);
$d = input_json();
if (isset($d['delta'])) {
    $baru = (int)$row['stok'] + (int)$d['delta'];
    if ($baru < 0) json_error('Stok tidak boleh negatif', 409);
    db_exec($conn, 'UPDATE unit_alat SET stok = ? WHERE id_unit = ?', 'ii', [$baru, $id]);
} elseif (isset($d['stok'])) {
    db_exec($conn, 'UPDATE unit_alat SET stok = ? WHERE id_unit = ?', 'ii', [(int)$d['stok'], $id]);
} else {
    json_error('delta atau stok wajib diisi', 422);
}
json_ok(['id' => $id, 'stok' => (int)db_row($conn, 'SELECT stok FROM unit_alat WHERE id_unit = ?', 'i', [$id])['stok']],
        'Stok diperbarui');
