# Hadirin HRIS — Sistem Informasi Absensi Shift, Cuti & Penggajian Manufaktur

Aplikasi web enterprise HRIS berbasis **Laravel 13 (Blade + Tailwind CSS v4 + Alpine.js)** yang dibangun di atas arsitektur **Database-First (`db_hris_manufaktur`)**. Seluruh aturan bisnis inti, validasi integritas, perhitungan keterlambatan, pemotongan kuota cuti, kalkulasi PPh 21 progresif, dan penguncian transaksi penggajian dieksekusi langsung oleh **MySQL/MariaDB** melalui **Trigger, Function, Stored Procedure, View, dan Event**.

---

## 1. Prinsip Arsitektur (Database-First)

1. **Skema Terkunci di Database (`database/sql/`)**
   - [skema_ddl_hybrid_3nf_ddl_hybrid_sql.sql](database/sql/skema_ddl_hybrid_3nf_ddl_hybrid_sql.sql): 15 tabel inti 3NF + 1 tabel log audit berpartisi (`log_aktivitas_hris`).
   - [objek_database_mariadb_object_hybrid_sql.sql](database/sql/objek_database_mariadb_object_hybrid_sql.sql): 4 View, 2 Function, 5 Stored Procedure, 7 Trigger, 1 Event Scheduler, dan 3 Database User.
   - [seeder_1_000_data_uji_idempotent_seed_hybrid_sql.sql](database/sql/seeder_1_000_data_uji_idempotent_seed_hybrid_sql.sql): Master data, 40 karyawan, 1.000 jadwal/absensi (25 hari), periode `2026-10` (FINAL), dan periode `2026-11` (DRAFT).
   - Laravel tidak menggunakan migrasi pengubah skema. Session dan cache menggunakan driver `file` (`SESSION_DRIVER=file`, `CACHE_STORE=file`) agar `db_hris_manufaktur` tetap bersih tanpa tabel tambahan.

2. **Zero Controller Calculation**
   - Kode PHP/Controller tidak menghitung menit terlambat, lembur, saldo cuti, maupun PPh 21.
   - Seluruh proses bisnis memanggil Stored Procedure melalui `DB::statement('CALL ...')` atau melakukan `INSERT`/`UPDATE` Eloquent yang dijaga langsung oleh `BEFORE/AFTER` Trigger.
   - Setiap penolakan dari database (`SQLSTATE '45000'` atau constraint unik/FK `23000`) ditangkap oleh `App\Support\DatabaseErrorParser` dan ditampilkan sebagai pesan alert di UI.

3. **Pemisahan Koneksi Database (AB-8)**
   - **`mysql` (`hris_aplikasi`)**: Memiliki hak `SELECT, INSERT, UPDATE, DELETE, EXECUTE` untuk operasional aplikasi (`HR_ADMIN` & `KARYAWAN`).
   - **`mysql_laporan` (`hris_laporan`)**: Hanya memiliki hak `SELECT` ke 4 `VIEW` laporan (`vw_karyawan_publik`, `vw_rekap_absensi_harian`, `vw_status_cuti_karyawan`, `vw_rekap_gaji_unit`). Digunakan pada seluruh halaman laporan untuk mencegah eksposur data sensitif (KTP, rekening, HP, dan gaji individu).

---

## 2. Penegakan 8 Aturan Bisnis (AB-1 s.d. AB-8)

| Kode | Aturan Bisnis | Penegakan di Database | Implementasi di Laravel |
| :--- | :--- | :--- | :--- |
| **AB-1** | Hierarki organisasi 4 tingkat (`DIREKTORAT` -> `DIVISI` -> `DEPARTEMEN` -> `SEKSI`) | Trigger `trg_unit_organisasi_hierarki` (`BEFORE INSERT`) | `UnitOrganisasiController` + pohon hierarki di `master/unit` |
| **AB-2** | Jadwal tunggal per hari & shift malam lintas hari (`22:00`–`06:00` H+1) | Constraint `UNIQUE(karyawan_id, tanggal_kerja)` & `lintas_hari = 1` pada `master_shift` | `ShiftJadwalController::storeJadwal` menambah 1 hari pada `waktu_selesai_rencana` jika `lintas_hari = 1` |
| **AB-3** | Kalkulasi keterlambatan & jendela toleransi scan | `sp_catat_absensi_masuk`, `sp_catat_absensi_pulang`, `fn_hitung_menit_terlambat` | `AbsensiController` memanggil SP dan menampilkan error `SQLSTATE '45000'` bila di luar jendela |
| **AB-4** | Kontrol saldo & anti-bentrok cuti | Trigger `trg_pengajuan_cuti_validasi` + SP `sp_persetujuan_cuti` (atomik) | `CutiController::store` & `CutiController::approve` |
| **AB-5** | Validasi rentang gaji pokok terhadap jabatan | Trigger `trg_karyawan_validasi_gaji_ins` & `trg_karyawan_validasi_gaji_upd` + audit `trg_audit_perubahan_gaji_karyawan` | `KaryawanController::store` & `KaryawanController::update` |
| **AB-6** | Penggajian all-or-nothing, row-level locking, PPh 21 data-driven, & immutability | `sp_proses_penggajian_periode`, `sp_proses_penggajian_core` (`FOR UPDATE` + `DO SLEEP`), `fn_hitung_pph21_bulanan`, trigger `trg_slip_gaji_proteksi_final_upd/del` | `PayrollController::proses` & penguncian tombol saat status `FINAL` |
| **AB-7** | Otomatisasi status `ALPHA` untuk jadwal tanpa absensi | Event `evt_tandai_alpha_harian` (tiap 1 jam) mencatat ke `log_aktivitas_hris` | Ditampilkan di riwayat jadwal & halaman `AuditLogController` |
| **AB-8** | Masking data sensitif & isolasi slip gaji | User `hris_laporan` hanya bisa `SELECT` 4 `VIEW`; `vw_karyawan_publik` menyamarkan KTP, rekening, dan HP | `RoleMiddleware`, `SlipGajiPolicy` (hanya `HR_ADMIN` atau pemilik slip), dan koneksi `mysql_laporan` pada `LaporanController` |

---

## 3. Struktur Objek Database

### 16 Tabel 3NF + Partisi
- **Master**: `unit_organisasi`, `jabatan`, `master_ptkp`, `tarif_pph21`, `karyawan`, `pengguna_sistem`, `master_shift`, `jenis_cuti`, `komponen_gaji`
- **Operasional**: `jadwal_shift`, `absensi`, `saldo_cuti`, `pengajuan_cuti`, `periode_gaji`, `slip_gaji`, `slip_gaji_detail`
- **Audit (Partition by Range `tahun_log`)**: `log_aktivitas_hris`

### 4 View Laporan (`mysql_laporan`)
- `vw_karyawan_publik` (masking `no_ktp_masked`, `no_rekening_masked`, `no_hp_masked`)
- `vw_rekap_absensi_harian`
- `vw_status_cuti_karyawan`
- `vw_rekap_gaji_unit`

---

## 4. Peran Pengguna & Akun Uji

Semua akun uji pada tabel `pengguna_sistem` menggunakan kata sandi `password` (Bcrypt):

| Username | Peran | Koneksi DB Utama | Akses Modul |
| :--- | :--- | :--- | :--- |
| `hr_admin` | `HR_ADMIN` | `mysql` (`hris_aplikasi`) | Dashboard, seluruh Master Data, Terminal Absensi & Cuti (termasuk persetujuan), Payroll & Finalisasi, 4 Laporan, Audit Log |
| `manajer_prod` | `MANAJER_UNIT` | `mysql_laporan` (`hris_laporan`) | Dashboard ringkasan unit & 4 Halaman Laporan (data tersamarkan/agregasi unit) |
| `operator_11` | `KARYAWAN` | `mysql` (`hris_aplikasi`) | Dashboard pribadi, Terminal Absensi pribadi, Pengajuan Cuti & saldo pribadi, Slip Gaji pribadi |

---

## 5. Daftar Rute & Modul Aplikasi

- **Autentikasi**: `GET /login`, `POST /login`, `POST /logout`
- **Dashboard**: `GET /dashboard`
- **Master Data (`HR_ADMIN`)**:
  - `GET|POST /master/unit`, `PUT|DELETE /master/unit/{unit}`
  - `GET|POST /master/jabatan`, `PUT|DELETE /master/jabatan/{jabatan}` (termasuk referensi `master_ptkp` & `tarif_pph21`)
  - `GET|POST /master/karyawan`, `PUT /master/karyawan/{karyawan}`
  - `GET|POST /master/shift`, `POST /master/jadwal`, `DELETE /master/jadwal/{jadwal}`
- **Operasional (`HR_ADMIN`, `KARYAWAN`)**:
  - `GET /absensi`, `POST /absensi/masuk`, `POST /absensi/pulang`
  - `GET|POST /cuti`, `POST /cuti/{cuti}/keputusan` (`HR_ADMIN`)
  - `GET /payroll`, `POST /payroll/periode` (`HR_ADMIN`), `POST /payroll/proses` (`HR_ADMIN`), `GET /payroll/slip/{slipGaji}` (dijaga `SlipGajiPolicy`)
- **Laporan (`HR_ADMIN`, `MANAJER_UNIT` via `mysql_laporan`)**:
  - `GET /laporan/rekap-unit` — Recursive CTE (`WITH RECURSIVE`) pada `vw_rekap_gaji_unit`
  - `GET /laporan/peringkat-disiplin` — Window Function `RANK() OVER` pada `vw_rekap_absensi_harian`
  - `GET /laporan/persentase-kehadiran` — CTE agregasi kehadiran bulanan per karyawan
  - `GET /laporan/tren-gaji` — Window Function `LAG() OVER` antar periode (agregasi unit via `mysql_laporan`; opsi per-karyawan khusus `HR_ADMIN`)
- **Audit Log (`HR_ADMIN`)**:
  - `GET /audit-log` — Filter `tahun_log`, `nama_tabel`, dan `aksi`

---

## 6. Cara Menjalankan & Menguji

### Prasyarat
- PHP 8.3+ (teruji pada PHP 8.4.26)
- Composer 2.x
- MySQL 8.0+ / MariaDB 10.6+ dengan database `db_hris_manufaktur` yang sudah diimpor dari folder `database/sql/`
- Node.js & npm (untuk build aset Tailwind CSS v4)

### Menjalankan Secara Lokal
```powershell
composer install
npm.cmd install
npm.cmd run build
php artisan serve
```
Buka `http://127.0.0.1:8000` di browser.

### Menjalankan Pengujian Otomatis
```powershell
php artisan test tests/Feature/AuthAndRoleTest.php tests/Feature/DatabaseFirstBusinessRulesTest.php
```
Pengujian ini memverifikasi langsung ke database `db_hris_manufaktur`:
- Login 3 peran dan pembatasan akses middleware `role`.
- Kebijakan AB-8 pada `SlipGajiPolicy`.
- Penolakan trigger `trg_unit_organisasi_hierarki`, `trg_karyawan_validasi_gaji_ins`, dan `trg_pengajuan_cuti_validasi`.
- Pembatasan hak akses koneksi `mysql_laporan` agar hanya dapat membaca 4 `VIEW`.

---

## 7. Skenario Uji Wajib Sidang

1. **Konkurensi 2 Sesi Penggajian (Periode `2026-11`)**
   - Jalankan `CALL sp_proses_penggajian_core('2026-11', 1, 10);` di sesi 1 (atau isi jeda `10` detik pada form Payroll).
   - Segera jalankan `CALL sp_proses_penggajian_periode('2026-11', 1);` di sesi 2. Sesi 2 akan tertahan oleh row-level lock (`FOR UPDATE`) lalu ditolak dengan pesan `DITOLAK: Periode penggajian sudah berstatus FINAL dan tidak dapat diproses ulang atau diubah.`
2. **Absensi Shift Malam Terlambat 15 Menit**
   - Pada Terminal Absensi, pilih karyawan yang memiliki jadwal `SHIFT-MALAM` (`22:00`–`06:00` H+1) dan kirim scan masuk pada pukul `22:15:00`. Database otomatis menghitung `menit_terlambat = 15` dan mengubah status menjadi `TERLAMBAT`.
3. **Penolakan Cuti Melebihi Saldo**
   - Pada halaman Pengajuan Cuti, kirim pengajuan dengan `jumlah_hari = 15` (melebihi `sisa_kuota = 12`). Trigger `trg_pengajuan_cuti_validasi` menolak transaksi dan UI menampilkan pesan error asli dari database.
