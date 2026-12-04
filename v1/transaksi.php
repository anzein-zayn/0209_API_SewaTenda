<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);

function hari_sewa($a, $b) {
    return max(1, (int)round((strtotime($b) - strtotime($a)) / 86400) + 1);
}
$TRX = 'SELECT t.id_transaksi AS id, t.id_pelanggan AS pelanggan_id, t.id_unit AS unit_id,
        t.jumlah, t.tanggal_sewa, t.tanggal_kembali_rencana AS tanggal_rencana_kembali,
        t.total_biaya, t.status, p.nama AS pelanggan_nama, u.nama_unit AS unit_nama
        FROM transaksi t
        LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
        LEFT JOIN unit_alat u ON u.id_unit = t.id_unit';
function map_trx($conn, $r) {
    if (!$r) return null;
    return [
        'id' => (int)$r['id'],
        'kode' => kode_trx($r['id']),
        'pelanggan_id' => (int)$r['pelanggan_id'],
        'unit_id' => (int)$r['unit_id'],
        'jumlah' => (int)$r['jumlah'],
        'tanggal_sewa' => $r['tanggal_sewa'],
        'tanggal_rencana_kembali' => $r['tanggal_rencana_kembali'],
        'total_biaya' => (float)$r['total_biaya'],
        'status' => status_efektif($r['status'], $r['tanggal_rencana_kembali'], $conn, (int)$r['id']),
        'pelanggan' => ['nama' => $r['pelanggan_nama']],
        'unit' => ['nama' => $r['unit_nama']]
    ];
}

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        $r = db_row($conn, "$TRX WHERE t.id_transaksi = ?", 'i', [$id]);
        if (!$r) json_error('Transaksi tidak ditemukan', 404);
        json_ok(map_trx($conn, $r));
    }
    list($page, $limit, $offset) = halaman();
    $where = []; $types = ''; $params = [];
    $s = cari();
    if ($s) { $where[] = '(p.nama LIKE ? OR t.status LIKE ?)'; $types .= 'ss'; $params[] = $s; $params[] = $s; }
    $status = param('status');
    if ($status !== null) { $where[] = 't.status = ?'; $types .= 's'; $params[] = $status; }
    $from = param('from', 'dari');
    if ($from !== null) { $where[] = 't.tanggal_sewa >= ?'; $types .= 's'; $params[] = $from; }
    $to = param('to', 'sampai');
    if ($to !== null) { $where[] = 't.tanggal_sewa <= ?'; $types .= 's'; $params[] = $to; }
    $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $rows = db_all($conn, "$TRX $clause ORDER BY t.id_transaksi DESC LIMIT $limit OFFSET $offset", $types, $params);
    $total = db_row($conn, "SELECT COUNT(*) AS n FROM transaksi t LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan $clause", $types, $params)['n'];
    json_ok(['items' => array_map(function ($r) use ($conn) { return map_trx($conn, $r); }, $rows),
             'meta' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total]]);
}

if ($method === 'POST') {
    $d = input_json();
    $idPel = (int)($d['pelanggan_id'] ?? $d['id_pelanggan'] ?? 0);
    $idUnit = (int)($d['unit_id'] ?? $d['id_unit'] ?? 0);
    $tglKembali = $d['tanggal_rencana_kembali'] ?? $d['tanggal_kembali_rencana'] ?? null;
    if (!$idPel || !$idUnit || !isset($d['jumlah']) || empty($d['tanggal_sewa']) || !$tglKembali) {
        json_error('Validasi gagal', 422, ['field' => 'pelanggan_id, unit_id, jumlah, tanggal_sewa, tanggal_rencana_kembali wajib diisi']);
    }
    if (!is_date($d['tanggal_sewa']) || !is_date($tglKembali)) json_error('Format tanggal harus YYYY-MM-DD', 422);
    if (strtotime($tglKembali) < strtotime($d['tanggal_sewa'])) {
        json_error('Tanggal rencana kembali tidak boleh sebelum tanggal sewa', 422);
    }
    $unit = db_row($conn, 'SELECT * FROM unit_alat WHERE id_unit = ?', 'i', [$idUnit]);
    if (!$unit) json_error('Unit alat tidak ditemukan', 404);
    $jumlah = (int)$d['jumlah'];
    if ($unit['stok'] < $jumlah) json_error('Stok tidak mencukupi', 409);
    if (!db_row($conn, 'SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?', 'i', [$idPel])) {
        json_error('Pelanggan tidak ditemukan', 404);
    }
    $total = (float)$unit['harga_per_hari'] * $jumlah * hari_sewa($d['tanggal_sewa'], $tglKembali);
    db_exec($conn,
        'INSERT INTO transaksi (id_pelanggan, id_unit, jumlah, tanggal_sewa,
          tanggal_kembali_rencana, total_biaya, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        'iiissds', [$idPel, $idUnit, $jumlah, $d['tanggal_sewa'], $tglKembali, $total, 'disewa']);
    $newId = (int)mysqli_insert_id($conn);
    db_exec($conn, 'UPDATE unit_alat SET stok = stok - ? WHERE id_unit = ?', 'ii', [$jumlah, $idUnit]);
    json_ok(map_trx($conn, db_row($conn, "$TRX WHERE t.id_transaksi = ?", 'i', [$newId])),
            'Data berhasil ditambahkan', 201);
}

if ($method === 'PUT') {
    if (!$id) json_error('ID wajib diisi', 400);
    $trx = db_row($conn, 'SELECT * FROM transaksi WHERE id_transaksi = ?', 'i', [$id]);
    if (!$trx) json_error('Transaksi tidak ditemukan', 404);
    $d = input_json();
    $jumlah = isset($d['jumlah']) ? (int)$d['jumlah'] : (int)$trx['jumlah'];
    $idUnit = (int)($d['unit_id'] ?? $d['id_unit'] ?? $trx['id_unit']);
    $tglSewa = $d['tanggal_sewa'] ?? $trx['tanggal_sewa'];
    $tglKembali = $d['tanggal_rencana_kembali'] ?? $d['tanggal_kembali_rencana'] ?? $trx['tanggal_kembali_rencana'];
    $unit = db_row($conn, 'SELECT * FROM unit_alat WHERE id_unit = ?', 'i', [$idUnit]);
    if (!$unit) json_error('Unit alat tidak ditemukan', 404);
    $selisih = $jumlah - (int)$trx['jumlah'];
    $ganti = $idUnit !== (int)$trx['id_unit'];
    if (!$ganti && $selisih > 0 && $unit['stok'] < $selisih) json_error('Stok tidak mencukupi', 409);
    $total = (float)$unit['harga_per_hari'] * $jumlah * hari_sewa($tglSewa, $tglKembali);
    db_exec($conn,
        'UPDATE transaksi SET id_pelanggan=?, id_unit=?, jumlah=?, tanggal_sewa=?,
         tanggal_kembali_rencana=?, total_biaya=?, status=? WHERE id_transaksi=?',
        'iiissdsi', [(int)($d['pelanggan_id'] ?? $d['id_pelanggan'] ?? $trx['id_pelanggan']),
                     $idUnit, $jumlah, $tglSewa, $tglKembali, $total,
                     $d['status'] ?? $trx['status'], $id]);
    if ($ganti) {
        db_exec($conn, 'UPDATE unit_alat SET stok = stok + ? WHERE id_unit = ?', 'ii', [(int)$trx['jumlah'], (int)$trx['id_unit']]);
        db_exec($conn, 'UPDATE unit_alat SET stok = stok - ? WHERE id_unit = ?', 'ii', [$jumlah, $idUnit]);
    } elseif ($selisih !== 0) {
        db_exec($conn, 'UPDATE unit_alat SET stok = stok - ? WHERE id_unit = ?', 'ii', [$selisih, $idUnit]);
    }
    json_ok(map_trx($conn, db_row($conn, "$TRX WHERE t.id_transaksi = ?", 'i', [$id])), 'Data berhasil diperbarui');
}

if ($method === 'DELETE') {
    if (!$id) json_error('ID wajib diisi', 400);
    $trx = db_row($conn, 'SELECT * FROM transaksi WHERE id_transaksi = ?', 'i', [$id]);
    if (!$trx) json_error('Transaksi tidak ditemukan', 404);
    if (db_row($conn, 'SELECT id_pengembalian FROM pengembalian WHERE id_transaksi = ?', 'i', [$id])) {
        json_error('Transaksi sudah dikembalikan, tidak dapat dihapus', 409);
    }
    db_exec($conn, 'UPDATE unit_alat SET stok = stok + ? WHERE id_unit = ?', 'ii', [(int)$trx['jumlah'], (int)$trx['id_unit']]);
    db_exec($conn, 'DELETE FROM transaksi WHERE id_transaksi = ?', 'i', [$id]);
    json_no_content();
}
json_error('Method tidak diizinkan', 405);
