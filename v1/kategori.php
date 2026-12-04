<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);

$KAT = 'SELECT k.id_kategori AS id, k.nama, k.deskripsi, k.ikon, k.aktif,
        (SELECT COUNT(*) FROM unit_alat u WHERE u.id_kategori = k.id_kategori) AS jumlah_unit
        FROM kategori k';
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        $row = db_row($conn, "$KAT WHERE k.id_kategori = ?", 'i', [$id]);
        if (!$row) json_error('Data tidak ditemukan', 404);
        json_ok($row);
    }
    list($page, $limit, $offset) = halaman();
    $s = cari();
    $where = $s ? 'WHERE (k.nama LIKE ? OR k.deskripsi LIKE ?)' : '';
    $types = $s ? 'ss' : '';
    $params = $s ? [$s, $s] : [];
    $items = db_all($conn, "$KAT $where ORDER BY k.id_kategori ASC LIMIT $limit OFFSET $offset",
                    $types, $params);
    $total = db_row($conn, "SELECT COUNT(*) AS n FROM kategori k $where", $types, $params)['n'];
    json_ok(['items' => $items, 'meta' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total]]);
}

if ($method === 'POST') {
    $d = input_json();
    required_fields($d, ['nama']);
    db_exec($conn, 'INSERT INTO kategori (nama, deskripsi, ikon, aktif) VALUES (?, ?, ?, ?)',
            'sssi', [$d['nama'], $d['deskripsi'] ?? null, $d['ikon'] ?? null,
                     (int)($d['aktif'] ?? 1)]);
    json_ok(db_row($conn, "$KAT WHERE k.id_kategori = ?", 'i', [(int)mysqli_insert_id($conn)]),
            'Data berhasil ditambahkan', 201);
}

if ($method === 'PUT') {
    if (!$id) json_error('ID wajib diisi', 400);
    if (!db_row($conn, 'SELECT id_kategori FROM kategori WHERE id_kategori = ?', 'i', [$id])) {
        json_error('Data tidak ditemukan', 404);
    }
    db_dynamic($conn, 'kategori', 'id_kategori', $id, input_json(),
               ['nama', 'deskripsi', 'ikon', 'aktif']);
    json_ok(db_row($conn, "$KAT WHERE k.id_kategori = ?", 'i', [$id]), 'Data berhasil diperbarui');
}

if ($method === 'DELETE') {
    if (!$id) json_error('ID wajib diisi', 400);
    if (!db_row($conn, 'SELECT id_kategori FROM kategori WHERE id_kategori = ?', 'i', [$id])) {
        json_error('Data tidak ditemukan', 404);
    }
    if (db_row($conn, 'SELECT COUNT(*) AS n FROM unit_alat WHERE id_kategori = ?', 'i', [$id])['n'] > 0) {
        json_error('Kategori masih punya unit alat, tidak dapat dihapus', 409);
    }
    db_exec($conn, 'DELETE FROM kategori WHERE id_kategori = ?', 'i', [$id]);
    json_no_content();
}
json_error('Method tidak diizinkan', 405);
