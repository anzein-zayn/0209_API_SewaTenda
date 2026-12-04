<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);

function hitung_denda($aktual, $rencana, $harga) {
    $selisih = max(0, (int)round((strtotime($aktual) - strtotime($rencana)) / 86400));
    return [$selisih, $selisih * (float)$harga * TARIF_DENDA];
}
$KMB = 'SELECT k.id_pengembalian AS id, k.id_transaksi AS transaksi_id, k.tanggal_aktual,
        k.terlambat_hari, k.denda, k.status_denda, k.catatan,
        t.tanggal_kembali_rencana, t.jumlah, u.harga_per_hari,
        p.nama AS pelanggan_nama, u.nama_unit
        FROM pengembalian k
        LEFT JOIN transaksi t ON t.id_transaksi = k.id_transaksi
        LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
        LEFT JOIN unit_alat u ON u.id_unit = t.id_unit';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        $row = db_row($conn, "$KMB WHERE k.id_pengembalian = ?", 'i', [$id]);
        if (!$row) json_error('Pengembalian tidak ditemukan', 404);
        json_ok($row);
    }
    list($page, $limit, $offset) = halaman();
    $where = []; $types = ''; $params = [];
    $s = cari();
    if ($s) { $where[] = '(k.status_denda LIKE ? OR p.nama LIKE ?)'; $types .= 'ss'; $params[] = $s; $params[] = $s; }
    $sd = param('status_denda');
    if ($sd !== null) { $where[] = 'k.status_denda = ?'; $types .= 's'; $params[] = $sd; }
    $from = param('from', 'dari');
    if ($from !== null) { $where[] = 'k.tanggal_aktual >= ?'; $types .= 's'; $params[] = $from; }
    $to = param('to', 'sampai');
    if ($to !== null) { $where[] = 'k.tanggal_aktual <= ?'; $types .= 's'; $params[] = $to; }
    $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $rows = db_all($conn, "$KMB $clause ORDER BY k.id_pengembalian DESC LIMIT $limit OFFSET $offset", $types, $params);
    $total = db_row($conn, "SELECT COUNT(*) AS n FROM pengembalian k
        LEFT JOIN transaksi t ON t.id_transaksi = k.id_transaksi
        LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan $clause", $types, $params)['n'];
    json_ok(['items' => $rows, 'meta' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total]]);
}

if ($method === 'POST') {
    $d = input_json();
    $idTrx = (int)($d['transaksi_id'] ?? $d['id_transaksi'] ?? 0);
    $tanggal = $d['tanggal_aktual'] ?? null;
    if (!$idTrx || !$tanggal) json_error('Validasi gagal', 422, ['field' => 'transaksi_id, tanggal_aktual wajib diisi']);
    if (!is_date($tanggal)) json_error('Format tanggal harus YYYY-MM-DD', 422);
    $trx = db_row($conn,
        'SELECT t.*, u.harga_per_hari FROM transaksi t
         LEFT JOIN unit_alat u ON u.id_unit = t.id_unit WHERE t.id_transaksi = ?', 'i', [$idTrx]);
    if (!$trx) json_error('Transaksi tidak ditemukan', 404);
    if ($trx['status'] === 'dikembalikan') json_error('Transaksi ini sudah dikembalikan', 409);
    list($telat, $denda) = hitung_denda($tanggal, $trx['tanggal_kembali_rencana'], $trx['harga_per_hari']);
    db_exec($conn,
        'INSERT INTO pengembalian (id_transaksi, tanggal_aktual, terlambat_hari, denda, status_denda, catatan)
         VALUES (?, ?, ?, ?, ?, ?)',
        'isidss', [$idTrx, $tanggal, $telat, $denda, $d['status_denda'] ?? 'belum_bayar', $d['catatan'] ?? null]);
    $newId = (int)mysqli_insert_id($conn);
    db_exec($conn, "UPDATE transaksi SET status = 'dikembalikan' WHERE id_transaksi = ?", 'i', [$idTrx]);
    db_exec($conn, 'UPDATE unit_alat SET stok = stok + ? WHERE id_unit = ?', 'ii', [(int)$trx['jumlah'], (int)$trx['id_unit']]);
    json_ok(db_row($conn, "$KMB WHERE k.id_pengembalian = ?", 'i', [$newId]), 'Data berhasil ditambahkan', 201);
}

if ($method === 'PUT') {
    if (!$id) json_error('ID wajib diisi', 400);
    $lama = db_row($conn, "$KMB WHERE k.id_pengembalian = ?", 'i', [$id]);
    if (!$lama) json_error('Pengembalian tidak ditemukan', 404);
    $d = input_json();
    $tanggal = $d['tanggal_aktual'] ?? $lama['tanggal_aktual'];
    list($telat, $denda) = hitung_denda($tanggal, $lama['tanggal_kembali_rencana'], $lama['harga_per_hari']);
    db_exec($conn,
        'UPDATE pengembalian SET tanggal_aktual=?, terlambat_hari=?, denda=?, status_denda=?, catatan=?
         WHERE id_pengembalian=?',
        'sidssi', [$tanggal, $telat, $denda, $d['status_denda'] ?? $lama['status_denda'],
                   $d['catatan'] ?? $lama['catatan'], $id]);
    json_ok(db_row($conn, "$KMB WHERE k.id_pengembalian = ?", 'i', [$id]), 'Data berhasil diperbarui');
}

if ($method === 'DELETE') {
    if (!$id) json_error('ID wajib diisi', 400);
    $lama = db_row($conn,
        'SELECT k.*, t.id_unit, t.jumlah FROM pengembalian k
         LEFT JOIN transaksi t ON t.id_transaksi = k.id_transaksi WHERE k.id_pengembalian = ?', 'i', [$id]);
    if (!$lama) json_error('Pengembalian tidak ditemukan', 404);
    if ($lama['status_denda'] !== 'lunas') json_error('Denda belum lunas, pengembalian tidak dapat dihapus', 409);
    db_exec($conn, "UPDATE transaksi SET status = 'disewa' WHERE id_transaksi = ?", 'i', [(int)$lama['id_transaksi']]);
    db_exec($conn, 'UPDATE unit_alat SET stok = stok - ? WHERE id_unit = ?', 'ii', [(int)$lama['jumlah'], (int)$lama['id_unit']]);
    db_exec($conn, 'DELETE FROM pengembalian WHERE id_pengembalian = ?', 'i', [$id]);
    json_no_content();
}
json_error('Method tidak diizinkan', 405);
