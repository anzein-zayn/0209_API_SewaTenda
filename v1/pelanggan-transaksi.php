<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_error('Method tidak diizinkan', 405);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!db_row($conn, 'SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?', 'i', [$id])) {
    json_error('Pelanggan tidak ditemukan', 404);
}
list($page, $limit, $offset) = halaman();
$rows = db_all($conn,
    'SELECT id_transaksi, id_pelanggan, id_unit, jumlah, tanggal_sewa,
            tanggal_kembali_rencana, total_biaya, status
     FROM transaksi WHERE id_pelanggan = ? ORDER BY id_transaksi DESC
     LIMIT ' . $limit . ' OFFSET ' . $offset, 'i', [$id]);
foreach ($rows as &$r) {
    $r['id'] = (int)$r['id_transaksi']; unset($r['id_transaksi']);
    $r['pelanggan_id'] = (int)$r['id_pelanggan']; unset($r['id_pelanggan']);
    $r['unit_id'] = (int)$r['id_unit']; unset($r['id_unit']);
    $r['kode'] = kode_trx($r['id']);
    $r['tanggal_rencana_kembali'] = $r['tanggal_kembali_rencana']; unset($r['tanggal_kembali_rencana']);
    $r['status'] = status_efektif($r['status'], $r['tanggal_rencana_kembali'], $conn, $r['id']);
    $r['total_biaya'] = (float)$r['total_biaya'];
}
unset($r);
$total = db_row($conn, 'SELECT COUNT(*) AS n FROM transaksi WHERE id_pelanggan = ?', 'i', [$id])['n'];
json_ok(['items' => $rows, 'meta' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total]]);
