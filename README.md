# SoilLab — Aplikasi Laboratorium Ilmu Tanah

**SoilLab** adalah sistem manajemen layanan & operasional Laboratorium Ilmu Tanah berbasis **Laravel 12 (PHP 8.3+)**, **Livewire 3**, **Bootstrap 5**, **DomPDF**, dan **Laravel Excel**, dengan dukungan database **TiDB Cloud (MySQL-compatible)** dan siap deploy ke **Vercel**.

---

## Fitur Utama

1. **Alur Layanan Laboratorium Ilmu Tanah (End-to-End)**:
   - **Pendaftaran Mahasiswa** (daftar masuk lab, judul penelitian, jenis & jumlah sampel, jadwal).
   - **Persetujuan Berjenjang**:
     - Tahap 1: Approve **PLP / Kepala Laboratorium**
     - Tahap 2: Approve **Ketua Program Studi (KPS)**
   - **FORM Analisis Dinamis (Livewire)**: Pemilihan multi-parameter uji tanah (*pH, N-Total Kjeldahl, P-Tersedia Bray I, K-dd, C-Organik, Tekstur, KTK, Bulk Density*), kalkulasi biaya otomatis tanpa refresh, dan cetak **Hasil Uji / Sertifikat PDF (DomPDF)**.
   - **Logbook Lab Wajib**: Pencatatan aktivitas harian di dalam lab, jam masuk/keluar, alat, kondisi lab, dan pemakaian bahan kimia yang otomatis memotong stok.
   - **Invoice Prodi untuk Mahasiswa**: Tagihan otomatis dari FORM Analisis, verifikasi pelunasan oleh Bendahara, cetak **Invoice PDF (DomPDF)** & ekspor **Excel**.
   - **Laporan Pengembalian Alat & Kondisinya**: Pelaporan kondisi awal/akhir alat serta verifikasi PLP.
   - **Form Bebas Tanggungan (3 Paraf Resmi)**: Membutuhkan **Paraf PLP**, **Paraf Bendahara**, dan **Paraf KPS** beserta kode verifikasi unik dan cetak **PDF Bebas Tanggungan**.
2. **Stok Bahan Kimia, Satuan & Harga**:
   - Manajemen inventaris bahan kimia dengan pencarian real-time, filter stok menipis, nilai aset, mutasi stok masuk/keluar, dan ekspor Excel.
3. **Catatan Pengguna**:
   - Pengumuman lab, peringatan stok menipis, catatan pribadi, serta log aktivitas otomatis.
4. **Dashboard & Header Telemetry Live**:
   - Grafik distribusi permohonan (Chart.js), KPI laboratorium, serta widget **CPU Usage (%)**, **Storage Usage (%)**, dan **Tanggal & Jam Update (WIB)** real-time di header setiap halaman.

---

## Akun Login Default

Semua akun demo menggunakan password: **`qwerty`**

| Role | Username | Email | Password |
|---|---|---|---|
| **Administrator** | `admin` | `admin@soillab.id` | `qwerty` |
| **PLP Lab Tanah** | `plp` | `plp@soillab.id` | `qwerty` |
| **Kepala Laboratorium** | `kalab` | `kalab@soillab.id` | `qwerty` |
| **Ketua Program Studi (KPS)** | `kps` | `kps@soillab.id` | `qwerty` |
| **Bendahara Prodi** | `bendahara` | `bendahara@soillab.id` | `qwerty` |
| **Mahasiswa** | `mahasiswa1` | `mhs1@soillab.id` | `qwerty` |

---

## 1. Setup Database di TiDB Cloud (Menggunakan File SQL)

File SQL siap pakai tersedia di: **`database/sql/soillab_tidb.sql`**

### Langkah Import ke TiDB Cloud:
1. Login ke [TiDB Cloud Console](https://tidbcloud.com/) dan buat cluster **Serverless** (gratis).
2. Buka tab **SQL Editor** (atau hubungkan via MySQL CLI menggunakan host, port `4000`, username, dan password dari tombol **Connect**).
3. Salin seluruh isi file `database/sql/soillab_tidb.sql` lalu jalankan di SQL Editor, **atau** import via MySQL CLI:
   ```bash
   mysql --comments -h <TIDB_HOST> -P 4000 -u <TIDB_USER> -p --ssl-mode=VERIFY_IDENTITY < database/sql/soillab_tidb.sql
   ```
4. Pastikan database `soillab` beserta seluruh tabel dan data awal (`admin` / `qwerty`) sudah masuk.

---

## 2. Deploy ke Vercel dari GitHub

1. Pastikan repository GitHub Anda (`https://github.com/rezkybangga/soillab.git`) sudah berisi kode terbaru.
2. Buka [Vercel Dashboard](https://vercel.com/new) &rarr; **Import Git Repository** &rarr; pilih `rezkybangga/soillab`.
3. Biarkan **Framework Preset** = `Other` (konfigurasi sudah diatur otomatis oleh `vercel.json` dan `api/index.php`).
4. Tambahkan **Environment Variables** berikut di Vercel Project Settings:

| Variable | Nilai |
|---|---|
| `APP_KEY` | Generate dengan `php artisan key:generate --show` (contoh: `base64:...`) |
| `APP_URL` | `https://nama-project-anda.vercel.app` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | Host cluster TiDB Cloud Anda (misal `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`) |
| `DB_PORT` | `4000` |
| `DB_DATABASE` | `soillab` |
| `DB_USERNAME` | Username TiDB Cloud Anda |
| `DB_PASSWORD` | Password TiDB Cloud Anda |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` |
| `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT` | `true` |

5. Klik **Deploy**. Setelah selesai, buka URL Vercel Anda dan login dengan **`admin`** / **`qwerty`**.

---

## 3. Menjalankan di Lokal (Laragon / Windows)

```powershell
# Masuk ke folder project
cd c:\Users\Toms\.gemini\antigravity\scratch\soillab

# Migrasi & seed database lokal (SQLite / MySQL)
php -d extension=zip artisan migrate:fresh --seed

# Jalankan server lokal
php -d extension=zip artisan serve
```

Buka `http://127.0.0.1:8000` di browser.
