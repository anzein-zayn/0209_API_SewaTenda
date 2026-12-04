<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_error('Method tidak diizinkan', 405);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$t = db_row($conn,
    'SELECT t.*, p.nama AS pelanggan_nama, u.nama_unit FROM transaksi t
     LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
     LEFT JOIN unit_alat u ON u.id_unit = t.id_unit WHERE t.id_transaksi = ?', 'i', [$id]);
if (!$t) json_error('Transaksi tidak ditemukan', 404);
pdf_sederhana('Struk Penyewaan SewaTenda', [
    'Kode' => kode_trx($id),
    'Pelanggan' => $t['pelanggan_nama'],
    'Unit' => $t['nama_unit'],
    'Jumlah' => $t['jumlah'],
    'Tanggal sewa' => $t['tanggal_sewa'],
    'Rencana kembali' => $t['tanggal_kembali_rencana'],
    'Total biaya' => 'Rp ' . number_format((float)$t['total_biaya'], 0, ',', '.'),
    'Status' => status_efektif($t['status'], $t['tanggal_kembali_rencana'], $conn, $id)
]);
