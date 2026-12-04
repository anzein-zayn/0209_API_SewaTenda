<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_error('Method tidak diizinkan', 405);

$row = db_row($conn, '
  SELECT
    (SELECT COUNT(*) FROM unit_alat) AS total_unit,
    (SELECT COUNT(*) FROM transaksi WHERE status = "disewa") AS transaksi_aktif,
    (SELECT COUNT(*) FROM transaksi t
      WHERE t.status = "disewa" AND t.tanggal_kembali_rencana < CURDATE()
        AND NOT EXISTS (SELECT 1 FROM pengembalian k WHERE k.id_transaksi = t.id_transaksi)
    ) AS terlambat,
    (SELECT COALESCE(SUM(denda), 0) FROM pengembalian
      WHERE MONTH(tanggal_aktual) = MONTH(CURDATE()) AND YEAR(tanggal_aktual) = YEAR(CURDATE())
    ) AS total_denda_bulan_ini
');
json_ok($row);
