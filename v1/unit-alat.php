<?php
include_once __DIR__ . '/../koneks.php';
include_once __DIR__ . '/../helpers.php';
auth_user($conn);

$UNIT = 'SELECT u.id_unit AS id, u.id_kategori AS kategori_id, u.nama_unit AS nama,
         u.stok, u.kondisi, u.harga_per_hari AS harga_sewa,
         k.id_kategori AS kat_id, k.nama AS kat_nama
         FROM unit_alat u LEFT JOIN kategori k ON k.id_kategori = u.id_kategori';
function map_unit($row) {
    if (!$row) return null;
    $out = [
        'id' => (int)$row['id'], 'kategori_id' => (int)$row['kategori_id'],
        'nama' => $row['nama'], 'stok' => (int)$row['stok'],
        'kondisi' => $row['kondisi'], 'harga_sewa' => (float)$row['harga_sewa'],
        'kategori' => ['id' => (int)$row['kat_id'], 'nama' => $row['kat_nama']]
    ];
    return $out;
}
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        json_ok(map_unit(db_row($conn, "$UNIT WHERE u.id_unit = ?", 'i', [$id])) ?: json_error('Data tidak ditemukan', 404));
    }
    list($page, $limit, $offset) = halaman();
    $where = []; $types = ''; $params = [];
    $s = cari();
    if ($s) { $where[] = '(u.nama_unit LIKE ? OR u.kondisi LIKE ?)'; $types .= 'ss'; $params[] = $s; $params[] = $s; }
    $kid = param('kategori_id', 'kategori');
    if ($kid !== null) { $where[] = 'u.id_kategori = ?'; $types .= 'i'; $params[] = (int)$kid; }
    $kondisi = param('kondisi');
    if ($kondisi !== null) { $where[] = 'u.kondisi = ?'; $types .= 's'; $params[] = $kondisi; }
    $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $rows = db_all($conn, "$UNIT $clause ORDER BY u.id_unit ASC LIMIT $limit OFFSET $offset", $types, $params);
    $total = db_row($conn, "SELECT COUNT(*) AS n FROM unit_alat u $clause", $types, $params)['n'];
    json_ok(['items' => array_map('map_unit', $rows),
             'meta' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total]]);
}

if ($method === 'POST') {
    $d = input_json();
    $idKat = (int)($d['kategori_id'] ?? $d['id_kategori'] ?? 0);
    $nama = $d['nama'] ?? $d['nama_unit'] ?? null;
    $harga = $d['harga_sewa'] ?? $d['harga_per_hari'] ?? null;
    if (!$idKat || !$nama || !isset($d['stok']) || !isset($d['kondisi']) || $harga === null) {
        json_error('Validasi gagal', 422, ['field' => 'kategori_id, nama, stok, kondisi, harga_sewa wajib diisi']);
    }
    if (!db_row($conn, 'SELECT id_kategori FROM kategori WHERE id_kategori = ?', 'i', [$idKat])) {
        json_error('Kategori tidak ditemukan', 404);
    }
    db_exec($conn,
        'INSERT INTO unit_alat (id_kategori, nama_unit, stok, kondisi, harga_per_hari) VALUES (?, ?, ?, ?, ?)',
        'isisd', [$idKat, $nama, (int)$d['stok'], $d['kondisi'], (float)$harga]);
    json_ok(map_unit(db_row($conn, "$UNIT WHERE u.id_unit = ?", 'i', [(int)mysqli_insert_id($conn)])),
            'Data berhasil ditambahkan', 201);
}

if ($method === 'PUT') {
    if (!$id) json_error('ID wajib diisi', 400);
    if (!db_row($conn, 'SELECT id_unit FROM unit_alat WHERE id_unit = ?', 'i', [$id])) {
        json_error('Data tidak ditemukan', 404);
    }
    $d = input_json();
    $alias = [];
    foreach (['kategori_id' => 'id_kategori', 'nama' => 'nama_unit', 'harga_sewa' => 'harga_per_hari'] as $from => $to) {
        if (array_key_exists($from, $d)) $alias[$to] = $d[$from];
    }
    db_dynamic($conn, 'unit_alat', 'id_unit', $id, array_merge($d, $alias),
               ['id_kategori', 'nama_unit', 'stok', 'kondisi', 'harga_per_hari']);
    json_ok(map_unit(db_row($conn, "$UNIT WHERE u.id_unit = ?", 'i', [$id])), 'Data berhasil diperbarui');
}

if ($method === 'DELETE') {
    if (!$id) json_error('ID wajib diisi', 400);
    if (!db_row($conn, 'SELECT id_unit FROM unit_alat WHERE id_unit = ?', 'i', [$id])) {
        json_error('Data tidak ditemukan', 404);
    }
    if (db_row($conn, 'SELECT COUNT(*) AS n FROM transaksi WHERE id_unit = ?', 'i', [$id])['n'] > 0) {
        json_error('Unit masih terikat transaksi, tidak dapat dihapus', 409);
    }
    db_exec($conn, 'DELETE FROM unit_alat WHERE id_unit = ?', 'i', [$id]);
    json_no_content();
}
json_error('Method tidak diizinkan', 405);
