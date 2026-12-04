<?php
// CORS seperti pola dosen, ditambah header JSON dan penanganan preflight.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function json_ok($data = null, $message = null, $status = 200) {
    http_response_code($status);
    $body = ['success' => true, 'data' => $data];
    if ($message !== null) $body['message'] = $message;
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error($message, $status = 400, $errors = null) {
    http_response_code($status);
    $body = ['success' => false, 'message' => $message];
    if ($errors !== null) $body['errors'] = $errors;
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

// Membaca body JSON — persis pola umyTI (php://input + json_decode asli array).
function input_json() {
    $raw = file_get_contents('php://input');
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

function required_fields($data, $fields) {
    $errors = [];
    foreach ($fields as $f) {
        if (!isset($data[$f]) || $data[$f] === '') {
            $errors[$f] = $f . ' wajib diisi';
        }
    }
    if ($errors) json_error('Validasi gagal', 422, $errors);
}

function is_date($s) {
    return is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && strtotime($s) !== false;
}

/* ---------- JWT HMAC SHA256 (tanpa composer) ---------- */
function b64u($s) {
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}
function b64ud($s) {
    return base64_decode(str_pad(strtr($s, '-_', '+/'), strlen($s) % 4, '=', STR_PAD_RIGHT));
}
function jwt_sign($payload, $secret) {
    $h = b64u(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $p = b64u(json_encode($payload));
    $s = b64u(hash_hmac('sha256', $h . '.' . $p, $secret, true));
    return $h . '.' . $p . '.' . $s;
}
function jwt_verify($token, $secret) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    list($h, $p, $s) = $parts;
    $expected = b64u(hash_hmac('sha256', $h . '.' . $p, $secret, true));
    if (!hash_equals($expected, $s)) return null;
    $payload = json_decode(b64ud($p), true);
    return is_array($payload) ? $payload : null;
}

function bearer_token() {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('getallheaders')) {
        $headers = getallheaders();
        $h = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    if (!preg_match('/Bearer\s+(\S+)/i', $h, $m)) return null;
    return $m[1];
}

function auth_user($conn) {
    $token = bearer_token();
    if (!$token) json_error('Token tidak ada', 401);
    $payload = jwt_verify($token, JWT_SECRET);
    if (!$payload || !isset($payload['id'])) json_error('Token tidak valid', 401);
    $user = db_row($conn, 'SELECT id, nama, email, role, aktif FROM users WHERE id = ?',
                   'i', [(int)$payload['id']]);
    if (!$user) json_error('Pengguna tidak ditemukan', 401);
    if (!$user['aktif']) json_error('Token telah dicabut (logout)', 401);
    return $user;
}

/* ---------- Prepared statement (anti SQL injection) ---------- */
function db_query($conn, $sql, $types = '', $params = []) {
    try {
        if ($types === '') {
            $r = mysqli_query($conn, $sql);
            if (!$r) db_fail($conn);
            return $r;
        }
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) db_fail($conn);
        $bind = [$stmt, $types];
        foreach ($params as &$v) $bind[] = &$v;
        unset($v);
        call_user_func_array('mysqli_stmt_bind_param', $bind);
        if (!mysqli_stmt_execute($stmt)) db_fail($conn);
        return mysqli_stmt_get_result($stmt);
    } catch (Throwable $e) {
        db_fail($conn, $e->getCode(), $e->getMessage());
    }
}

function db_fail($conn, $code = null, $message = null) {
    $errno = $code !== null ? (int)$code : mysqli_errno($conn);
    if ($errno == 1062) json_error('Data sudah ada (duplikat)', 409);
    if ($errno == 1451 || $errno == 1452) {
        json_error('Data masih terhubung dengan data lain', 409);
    }
    json_error($message ?: mysqli_error($conn), 500);
}

function db_all($conn, $sql, $types = '', $params = []) {
    $r = db_query($conn, $sql, $types, $params);
    $out = [];
    while ($row = mysqli_fetch_assoc($r)) $out[] = $row;
    return $out;
}
function db_row($conn, $sql, $types = '', $params = []) {
    $r = db_query($conn, $sql, $types, $params);
    $row = mysqli_fetch_assoc($r);
    return $row ?: null;
}
function db_exec($conn, $sql, $types = '', $params = []) {
    db_query($conn, $sql, $types, $params);
    return mysqli_affected_rows($conn);
}

// Query UPDATE/INSERT dengan field dinamis dari payload.
function db_dynamic($conn, $table, $idcol, $id, $data, $allowed) {
    $sets = []; $vals = []; $types = '';
    foreach ($allowed as $f) {
        if (array_key_exists($f, $data)) {
            $sets[] = $f . ' = ?';
            $vals[] = $data[$f];
            $types .= 's';
        }
    }
    if (!$sets) json_error('Tidak ada data yang diubah', 400);
    $vals[] = $id;
    $types .= 'i';
    db_exec($conn, "UPDATE $table SET " . implode(', ', $sets) . " WHERE $idcol = ?",
            $types, $vals);
}

function halaman() {
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    return [$page, $limit, ($page - 1) * $limit];
}
function json_no_content() {
    http_response_code(204);
    exit;
}

// SRS T10: parameter utama ?q=; alias lama ?search= tetap diterima.
function cari() {
    $s = trim((string)($_GET['q'] ?? $_GET['search'] ?? ''));
    return $s === '' ? null : '%' . $s . '%';
}

// Ambil parameter dengan alias (SRS vs nama lama).
function param($nama, $alias = null) {
    if (isset($_GET[$nama]) && $_GET[$nama] !== '') return $_GET[$nama];
    if ($alias !== null && isset($_GET[$alias]) && $_GET[$alias] !== '') return $_GET[$alias];
    return null;
}

function kode_trx($id) {
    return 'TRX-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

// Status efektif sesuai D.7: otomatis "terlambat" bila lewat jatuh tempo.
function status_efektif($status, $tanggalRencana, $conn, $idTransaksi) {
    if ($status !== 'disewa') return $status;
    if (strtotime($tanggalRencana) >= strtotime(date('Y-m-d'))) return $status;
    $sudah = db_row($conn, 'SELECT id_pengembalian FROM pengembalian WHERE id_transaksi = ?',
                    'i', [$idTransaksi]);
    if ($sudah) return $status;
    // D.7: perubahan status ke "terlambat" dilakukan otomatis oleh server.
    db_exec($conn, "UPDATE transaksi SET status = 'terlambat'
                    WHERE id_transaksi = ? AND status = 'disewa'", 'i', [$idTransaksi]);
    return 'terlambat';
}

// PDF minimal (tanpa library) untuk endpoint struk & laporan.
function pdf_sederhana($judul, $baris) {
    $teks = [$judul, ''];
    foreach ($baris as $k => $v) $teks[] = $k . ': ' . $v;
    $ops = "BT /F1 12 Tf 50 780 Td 16 TL\n";
    foreach ($teks as $t) {
        $t = iconv('UTF-8', 'Windows-1252//TRANSLIT', (string)$t) ?: '';
        $t = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $t);
        $ops .= "($t) Tj T*\n";
    }
    $ops .= "ET";
    $pdf = "%PDF-1.4\n";
    $obj = [];
    $obj[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $obj[2] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $obj[3] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] "
            . "/Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
    $obj[4] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
    $obj[5] = "5 0 obj\n<< /Length " . strlen($ops) . " >>\nstream\n" . $ops . "\nendstream\nendobj\n";
    $pdf .= $obj[1] . $obj[2] . $obj[3] . $obj[4] . $obj[5];
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) $pdf .= sprintf("%010d 00000 n \n", strpos($pdf, $obj[$i]));
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="document.pdf"');
    echo $pdf;
    exit;
}
?>

