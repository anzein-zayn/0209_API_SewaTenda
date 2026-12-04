# 0209_API_SewaTenda

**REST API Backend Aplikasi Penyewaan Perlengkapan Pendakian SewaTenda**

[![Platform](https://img.shields.io/badge/Platform-PHP%208.2-777BB4?logo=php&logoColor=white)](#)
[![Database](https://img.shields.io/badge/Basis%20Data-MySQL-4479A1?logo=mysql&logoColor=white)](#)
[![Server](https://img.shields.io/badge/Server-XAMPP-3B7C57)](#)
[![Autentikasi](https://img.shields.io/badge/Autentikasi-JWT-2F6B4F)](#)
[![Mobile](https://img.shields.io/badge/Mobile-0209__SewaTenda-3DDC84?logo=android&logoColor=white)](https://github.com/anzein-zayn/0209_SewaTenda)
[![Status](https://img.shields.io/badge/Status-Dalam%20Pengembangan-B26B00)](#-pengujian)

---

## 📖 Tentang Repositori

Repositori ini berisi **REST API backend** untuk **SewaTenda** — aplikasi penyewaan
perlengkapan pendakian (tenda, carrier, sleeping bag, matras, headlamp). API melayani
seluruh operasi **CRUDS** (Create, Read, Update, Delete, Search) atas lima entitas,
menghitung denda keterlambatan otomatis, serta menyediakan autentikasi JWT.

Dibangun dengan **PHP native + MySQL (mysqli)** dan disimpan di folder
`D:\xampp\htdocs\0209_API_SewaTenda`, mengikuti pola yang diajarkan di kelas
(`htdocs/umyTI`: `koneks.php`, `php://input`, `json_encode`).

Proyek ini merupakan bagian dari **Project Akhir PAM 2026** dan terdiri atas dua repositori:

| Repositori | Isi | Alamat |
|---|---|---|
| 📱 **Mobile** | Aplikasi Android (Jetpack Compose), SRS, mockup | [`0209_SewaTenda`](https://github.com/anzein-zayn/0209_SewaTenda) |
| 🖥️ **API** | REST API PHP + MySQL — **repositori ini** | [`0209_API_SewaTenda`](https://github.com/anzein-zayn/0209_API_SewaTenda) |

| Keterangan | Isi |
|---|---|
| **Bahasa** | PHP 8.2 (native, tanpa framework) |
| **Basis data** | MySQL / MariaDB 10.x |
| **Web server** | Apache (XAMPP) |
| **Autentikasi** | JWT HMAC-SHA256: access unlimited hingga logout, refresh dicabut saat logout |
| **Dokumen SRS** | [`docs/SRS_SewaTenda_20240140209.pdf`](https://github.com/anzein-zayn/0209_SewaTenda/blob/main/docs/SRS_SewaTenda_20240140209.pdf) — v1.7, 29 halaman |

---

## 🧰 Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Bahasa | PHP 8.2 |
| Koneksi DB | `mysqli` dengan **prepared statement** (anti SQL injection) |
| Format data | JSON via `file_get_contents('php://input')` + `json_encode` |
| CORS | `Access-Control-Allow-Origin: *` |
| Autentikasi | JWT `HS256` dibuat manual dengan `hash_hmac` (tanpa Composer) |
| Basis data | MySQL / MariaDB |
| URL | REST-style `/v1/...` via `mod_rewrite` (`.htaccess`) |

---

## 📁 Struktur Repositori

Struktur ini **identik dengan isi `D:\xampp\htdocs\0209_API_SewaTenda`** — tinggal copy folder.

```
0209_API_SewaTenda/
├── koneks.php              # koneksi mysqli + kunci JWT (pola umyTI/koneks.php)
├── helpers.php             # CORS, json response, validasi, JWT, prepared statement
├── README.md
├── .gitignore
├── sql/
│   └── schema.sql          # 7 tabel + relasi + data awal
└── v1/
    ├── .htaccess           # rewrite /v1/kategori/1 -> kategori.php?id=1
    ├── health.php
    ├── kategori.php
    ├── unit-alat.php
    ├── pelanggan.php
    ├── transaksi.php
    ├── pengembalian.php
    ├── dashboard.php
    ├── laporan.php
    └── auth/
        ├── register.php
        ├── login.php
        ├── refresh.php
        ├── logout.php
        └── me.php
```

---

## 🗃️ Model Data

Lima entitas utama + `users` + `refresh_tokens` (rincian pada **SRS Appendix B**, ERD B.2,
activity diagram CRUDS B.5–B.9):

| Tabel | Kunci | Relasi |
|---|---|---|
| `kategori` | `id_kategori` | memiliki banyak `unit_alat` |
| `unit_alat` | `id_unit` | milik satu kategori, disewa dalam banyak transaksi |
| `pelanggan` | `id_pelanggan` | melakukan banyak transaksi |
| `transaksi` | `id_transaksi` | mereferensikan pelanggan + unit, menghasilkan satu pengembalian |
| `pengembalian` | `id_pengembalian` | mereferensikan satu transaksi |
| `users` | `id` | akun admin, `aktif` menandakan sesi login |
| `refresh_tokens` | `id` | menyimpan refresh token + status `revoked` |

**Aturan bisnis:**

- Stok berkurang saat transaksi dibuat, bertambah saat pengembalian dicatat.
- Denda = `hari_terlambat × harga_per_hari × jumlah × 20%`.
- Kategori/unit/pelanggan yang masih terhubung data aktif **tidak dapat dihapus (409)**.
- Transaksi yang sudah dikembalikan tidak dapat dihapus; pengembalian hanya dapat dihapus
  jika denda sudah lunas.

---

## 🔌 Daftar Endpoint

Base URL: `http://localhost/0209_API_SewaTenda/v1`
*(di komputer ini Apache berjalan di port `1913`, jadi `http://localhost:1913/0209_API_SewaTenda/v1`)*

| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/health` | Pemeriksaan server (tanpa token) |
| `POST` | `/auth/register` | Registrasi akun |
| `POST` | `/auth/login` | Login → access + refresh token |
| `POST` | `/auth/refresh` | Perbarui access token |
| `POST` | `/auth/logout` | Cabut token (butuh token) |
| `GET` | `/auth/me` | Data pengguna aktif |
| `GET/POST` | `/kategori` | List (`?q=`) / tambah |
| `GET/PUT/DELETE` | `/kategori/{id}` | Detail / ubah / hapus |
| `GET/POST` | `/unit-alat` | List (`?q=`, `?kategori_id=`, `?kondisi=`) / tambah |
| `GET/PUT/DELETE` | `/unit-alat/{id}` | Detail / ubah / hapus |
| `GET/POST` | `/pelanggan` | List (`?q=`) / tambah |
| `GET/PUT/DELETE` | `/pelanggan/{id}` | Detail / ubah / hapus |
| `GET/POST` | `/transaksi` | List (`?q=`, `?status=`, `?from=&to=`) / tambah |
| `GET/PUT/DELETE` | `/transaksi/{id}` | Detail / ubah / hapus |
| `PATCH` | `/unit-alat/{id}/stok` | Sesuaikan stok (`delta` +/- atau `stok`) |
| `GET` | `/pelanggan/{id}/transaksi` | Riwayat transaksi pelanggan |
| `PATCH` | `/transaksi/{id}/status` | Ubah status (`disewa`/`dikembalikan`/`terlambat`) |
| `GET` | `/transaksi/{id}/struk` | Struk PDF (`application/pdf`) |
| `GET/POST` | `/pengembalian` | List (`?q=`, `?status_denda=`, `?from=&to=`) / tambah |
| `GET/PUT/DELETE` | `/pengembalian/{id}` | Detail / ubah / hapus |
| `PATCH` | `/pengembalian/{id}/denda` | Tandai denda lunas / belum dibayar |
| `GET` | `/dashboard/summary` | Ringkasan: `total_unit`, `transaksi_aktif`, `terlambat`, `total_denda_bulan_ini` |
| `GET` | `/laporan/transaksi?from=&to=` | Rekap transaksi (`format=json\|pdf\|xlsx`) |
| `GET` | `/laporan/pengembalian?from=&to=` | Rekap pengembalian & denda |

**Konvensi:** seluruh endpoint kecuali `health`, `register`, `login`, dan `refresh`
membutuhkan header `Authorization: Bearer <access_token>`.

- Berhasil → `2xx`, `{ "success": true, "data": ... }`
- Gagal → `4xx`/`5xx`, `{ "success": false, "message": "..." }`

---

## 🚀 Cara Menjalankan

### 1. Pasang ke XAMPP

```powershell
copy-item -Recurse -Force "D:\Semester5\PAM\FINAL PROJECT\0209_API_SewaTenda" `
                          "D:\xampp\htdocs\0209_API_SewaTenda"
```

### 2. Impor basis data

```powershell
& 'D:\xampp\mysql\bin\mysql.exe' -u root -e "CREATE DATABASE IF NOT EXISTS sewatenda;"
Get-Content 'D:\xampp\htdocs\0209_API_SewaTenda\sql\schema.sql' -Raw |
  & 'D:\xampp\mysql\bin\mysql.exe' -u root
```

### 3. Nyalakan Apache & MySQL lewat XAMPP Control Panel, lalu uji

```
GET http://localhost/0209_API_SewaTenda/v1/health
→ { "success": true, "data": { "status": "ok" } }
```

Akun awal: **`admin@sewatenda.id` / `admin123`**

### Contoh login

```powershell
$body = @{ email='admin@sewatenda.id'; password='admin123' } | ConvertTo-Json
Invoke-RestMethod 'http://localhost/0209_API_SewaTenda/v1/auth/login' `
  -Method Post -Body $body -ContentType 'application/json'
```

---

## ✅ Pengujian

Integrasi diuji langsung terhadap Apache + MySQL: **60 skenario lulus**, mencakup login,
CRUDS + search, stok, perhitungan denda 20%, guard hapus referensial, dashboard, laporan,
serta pencabutan token saat logout.

> **Catatan:** laporan progres mingguan (pertemuan 9–16) dikelola **hanya di repositori
> Mobile** [`0209_SewaTenda`](https://github.com/anzein-zayn/0209_SewaTenda), sesuai
> ketentuan pedoman.

---

## 👤 Penulis

| Keterangan | Isi |
|---|---|
| **Nama** | Andy Zaky Zein |
| **NIM** | 20240140209 |
| **Kelas** | C |
| **Program Studi** | Teknologi Informasi |
| **Mata Kuliah** | Pengembangan Aplikasi Mobile (PAM) 2026 |
| **Dosen Pengampu** | _\<diisi\>_ |
| **NIDN** | _\<diisi\>_ |

---

<p align="center">
  <sub>© 2026 — SewaTenda API · Project Akhir Pengembangan Aplikasi Mobile</sub>
</p>
