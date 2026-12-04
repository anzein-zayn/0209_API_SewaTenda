<?php
// Koneksi mysqli — mengikuti pola yang diajarkan (umyTI/koneks.php).
$server   = "localhost";
$user     = "root";
$password = "";
$namadb   = "sewatenda";

// PHP 8.1+ melempar mysqli_sql_exception secara default. Matikan agar
// db_fail() bisa menerjemahkan error MySQL menjadi status HTTP yang benar.
mysqli_report(MYSQLI_REPORT_OFF);

$conn = mysqli_connect($server, $user, $password, $namadb);
if (!$conn) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Koneksi gagal!']);
    exit;
}
mysqli_set_charset($conn, 'utf8mb4');

// Kunci JWT. Access Token sengaja tanpa exp (unlimited) hingga logout.
define('JWT_SECRET', 'sewatenda-access-secret-2026-ganti-di-produksi');
define('JWT_REFRESH_SECRET', 'sewatenda-refresh-secret-2026-ganti-di-produksi');

// ISS-02: tarif denda 20% per hari dari harga sewa (konfigurasi server).
define('TARIF_DENDA', 0.20);
?>

