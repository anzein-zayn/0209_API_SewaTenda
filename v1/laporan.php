<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_error('Method tidak diizinkan', 405);

$jenis = $_GET['jenis'] ?? 'transaksi';
if (!in_array($jenis, ['transaksi', 'pengembalian'], true)) json_error('Jenis laporan tidak valid', 422);
$format = strtolower($_GET['format'] ?? 'json');
if (!in_array($format, ['json', 'pdf', 'xlsx'], true)) json_error('Format tidak didukung', 422);

$from = param('from', 'dari');
$to = param('to', 'sampai');
$where = []; $types = ''; $params = [];
if ($from !== null) { $where[] = 'tanggal_sewa >= ?'; $types .= 's'; $params[] = $from; }
if ($to !== null) { $where[] = 'tanggal_sewa <= ?'; $types .= 's'; $params[] = $to; }
$clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

if ($jenis === 'transaksi') {
    $rows = db_all($conn,
        "SELECT id_transaksi AS id, tanggal_sewa, total_biaya, status
         FROM transaksi $clause ORDER BY tanggal_sewa DESC", $types, $params);
    foreach ($rows as &$r) {
        $r['kode'] = kode_trx($r['id']);
        $r['id'] = (int)$r['id'];
        $r['total_biaya'] = (float)$r['total_biaya'];
    }
    unset($r);
    $judul = 'Laporan Transaksi SewaTenda';
} else {
    $rows = db_all($conn,
        "SELECT id_pengembalian AS id, id_transaksi AS transaksi_id, tanggal_aktual,
                terlambat_hari, denda, status_denda FROM pengembalian $clause
         ORDER BY tanggal_aktual DESC", $types, $params);
    $judul = 'Laporan Pengembalian & Denda SewaTenda';
}

if ($format === 'pdf') {
    $baris = [];
    foreach ($rows as $r) {
        $label = [];
        foreach ($r as $k => $v) $label[$k] = $v;
        $baris[] = implode(' | ', $label);
    }
    pdf_sederhana($judul, $baris);
}
if ($format === 'xlsx') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-' . $jenis . '.csv"');
    echo implode(',', array_keys($rows[0] ?? ['id'])) . "\n";
    foreach ($rows as $r) echo implode(',', array_map(function ($v) {
        return '"' . str_replace('"', '""', (string)$v) . '"';
    }, $r)) . "\n";
    exit;
}
json_ok(['items' => $rows, 'meta' => ['jenis' => $jenis, 'total' => count($rows)]]);
