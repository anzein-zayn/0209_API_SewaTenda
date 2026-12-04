<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);

$PEL = 'SELECT id_pelanggan AS id, nama, no_telepon, alamat, catatan FROM pelanggan';
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        $row = db_row($conn, "$PEL WHERE id_pelanggan = ?", 'i', [$id]);
        if (!$row) json_error('Data tidak ditemukan', 404);
        json_ok($row);
    }
    list($page, $limit, $offset) = halaman();
    $s = cari();
    $where = $s ? 'WHERE (nama LIKE ? OR no_telepon LIKE ? OR alamat LIKE ?)' : '';
    $types = $s ? 'sss' : '';
    $params = $s ? [$s, $s, $s] : [];
    $items = db_all($conn, "$PEL $where ORDER BY id_pelanggan ASC LIMIT $limit OFFSET $offset", $types, $params);
    $total = db_row($conn, "SELECT COUNT(*) AS n FROM pelanggan $where", $types, $params)['n'];
    json_ok(['items' => $items, 'meta' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total]]);
}

if ($method === 'POST') {
    $d = input_json();
    required_fields($d, ['nama', 'no_telepon']);
    db_exec($conn, 'INSERT INTO pelanggan (nama, no_telepon, alamat, catatan) VALUES (?, ?, ?, ?)',
            'ssss', [$d['nama'], $d['no_telepon'], $d['alamat'] ?? null, $d['catatan'] ?? null]);
    json_ok(db_row($conn, "$PEL WHERE id_pelanggan = ?", 'i', [(int)mysqli_insert_id($conn)]),
            'Data berhasil ditambahkan', 201);
}

if ($method === 'PUT') {
    if (!$id) json_error('ID wajib diisi', 400);
    if (!db_row($conn, 'SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?', 'i', [$id])) {
        json_error('Data tidak ditemukan', 404);
    }
    db_dynamic($conn, 'pelanggan', 'id_pelanggan', $id, input_json(),
               ['nama', 'no_telepon', 'alamat', 'catatan']);
    json_ok(db_row($conn, "$PEL WHERE id_pelanggan = ?", 'i', [$id]), 'Data berhasil diperbarui');
}

if ($method === 'DELETE') {
    if (!$id) json_error('ID wajib diisi', 400);
    if (!db_row($conn, 'SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?', 'i', [$id])) {
        json_error('Data tidak ditemukan', 404);
    }
    if (db_row($conn, 'SELECT COUNT(*) AS n FROM transaksi WHERE id_pelanggan = ?', 'i', [$id])['n'] > 0) {
        json_error('Pelanggan masih punya transaksi, tidak dapat dihapus', 409);
    }
    db_exec($conn, 'DELETE FROM pelanggan WHERE id_pelanggan = ?', 'i', [$id]);
    json_no_content();
}
json_error('Method tidak diizinkan', 405);
