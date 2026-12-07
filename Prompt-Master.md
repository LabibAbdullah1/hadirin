# MASTER PROMPT — PENGEMBANGAN APLIKASI LARAVEL 12 (VERSI HYBRID)
## Proyek 7: HRIS Absensi Shift, Cuti & Penggajian (Database-First Architecture)

Gunakan prompt ini pada AI Coding Agent (Google Antigravity IDE / Cursor) untuk membangun aplikasi web **Laravel 12** di atas skema **Hybrid** (`ddl_hybrid.sql`, `object_hybrid.sql`, `seed_hybrid.sql`) yang telah lulus sidang Tahap 1:

```text
Bertindaklah sebagai Principal Full-Stack Software Engineer (Laravel 12 & MariaDB Specialist).
Bangun aplikasi web enterprise **HRIS: Absensi Shift, Cuti & Penggajian** menggunakan **Laravel 12 (Blade + Tailwind CSS + Alpine.js)** yang terhubung ke database MariaDB `db_hris_manufaktur` (versi Hybrid 16 tabel 3NF).

### PRINSIP ARSITEKTUR WAJIB (DATABASE-FIRST):
1. **JANGAN UBAH SKEMA DATABASE:**
   - Skema tabel, constraint, trigger, view, function, dan stored procedure sudah dikunci di MariaDB (`ddl_hybrid.sql` & `object_hybrid.sql`). Jangan membuat migration yang mengubah struktur tabel.
2. **LOGIKA BISNIS DIEKSEKUSI DI DATABASE (ZERO CONTROLLER CALCULATION):**
   - Dilarang menghitung keterlambatan, memotong saldo cuti, mengubah status alpha, atau menghitung PPh 21 & gaji bersih di dalam kode PHP/Controller.
   - Wajib memanggil Stored Procedure MariaDB:
     * Absensi Masuk: `DB::statement('CALL sp_catat_absensi_masuk(?, ?, ?)', [...])`
     * Absensi Pulang: `DB::statement('CALL sp_catat_absensi_pulang(?, ?)', [...])`
     * Persetujuan Cuti: `DB::statement('CALL sp_persetujuan_cuti(?, ?, ?)', [...])`
     * Proses Penggajian: `DB::statement('CALL sp_proses_penggajian_periode(?, ?)', [...])`
     * Demo Konkurensi Penggajian (opsional mode simulasi): `DB::statement('CALL sp_proses_penggajian_core(?, ?, ?)', [...])`
   - Tangkap `Illuminate\Database\QueryException` pada setiap pemanggilan SP dan operasi Eloquent yang dijaga Trigger, ambil pesan asli dari `$e->errorInfo[2]` (`SQLSTATE '45000'`), dan tampilkan sebagai toast/alert error yang ramah pengguna.
3. **PEMISAHAN KONEKSI DATABASE (READ/WRITE & REPORTING):**
   - Konfigurasikan `config/database.php`:
     * `mysql`: menggunakan user `hris_aplikasi` (mendukung pemisahan `read` replica dan `write` master).
     * `mysql_laporan`: menggunakan user `hris_laporan` yang hanya memiliki hak `SELECT` ke 4 `VIEW` (`vw_karyawan_publik`, `vw_rekap_absensi_harian`, `vw_status_cuti_karyawan`, `vw_rekap_gaji_unit`).
   - Seluruh halaman laporan wajib menggunakan `DB::connection('mysql_laporan')`.
4. **DESAIN UI/UX:**
   - Desain minimalis bersih bergaya Linear & Stripe (hairline borders, tipografi jelas, tabel responsif dengan pagination & filter, badge status semantik, serta dark/light mode).

### MODUL & FITUR LENGKAP YANG HARUS DIBANGUN:
1. **Autentikasi & Otorisasi 3 Peran (`pengguna_sistem`):**
   - Login custom menggunakan `username` & `password_hash` dengan middleware role: `HR_ADMIN`, `MANAJER_UNIT`, dan `KARYAWAN`.
   - Aturan Bisnis 8: Hanya `HR_ADMIN` dan pemilik slip gaji terkait yang dapat melihat rincian nominal gaji individu.
2. **CRUD 4 Data Master (Eloquent + Relasi FK):**
   - `UnitOrganisasi`: Tampilan pohon hierarki 4 level (`DIREKTORAT` -> `DIVISI` -> `DEPARTEMEN` -> `SEKSI`) + form tambah unit dengan penanganan error trigger hierarki.
   - `Jabatan` & `MasterPtkp` / `TarifPph21`: Kelola jabatan beserta rentang `gaji_min` - `gaji_max` dan tampilan referensi PTKP/Tarif PPh 21.
   - `Karyawan`: Kelola data karyawan dengan penanganan error trigger jika `gaji_pokok` di luar rentang jabatan.
   - `MasterShift` & `JadwalShift`: Penjadwalan shift pagi, sore, dan malam lintas hari (`lintas_hari = 1`).
3. **2 Modul Proses Bisnis Inti (Memanggil Stored Procedure):**
   - **Terminal Absensi & Cuti:** Form simulasi scan masuk/pulang (menguji shift malam & jendela toleransi scan), form pengajuan cuti karyawan (menampilkan pesan error trigger jika saldo tidak cukup atau tanggal tumpang tindih), serta panel persetujuan cuti HR.
   - **Payroll & Slip Gaji Bulanan:** Halaman proses penggajian per periode (`YYYY-MM`) yang memanggil `sp_proses_penggajian_periode`, menampilkan rincian 3NF dari `slip_gaji` dan `slip_gaji_detail` (Gaji Pokok, Tunjangan Jabatan & Shift, Lembur, Potongan Absensi, BPJS 2%, PPh 21 Progresif, Gaji Bersih), serta mengunci aksi jika periode sudah `FINAL`.
4. **4 Halaman Laporan Wajib (Query Builder ke `mysql_laporan` + Filter & Pagination):**
   - Laporan 1: Rekap Jumlah Karyawan & Total Gaji Hierarkis (Recursive CTE).
   - Laporan 2: Rekap Keterlambatan & Peringkat Kedisiplinan Departemen (`RANK()`).
   - Laporan 3: Persentase Kehadiran Bulanan per Karyawan.
   - Laporan 4: Tren Gaji Bersih per Karyawan antar Periode (`LAG()`).
5. **1 Halaman Riwayat & Audit Log:**
   - Menampilkan catatan dari tabel berpartisi `log_aktivitas_hris` dengan filter berdasarkan `tahun_log`, `nama_tabel`, dan `aksi` (`INSERT`, `UPDATE`, `PROSES_GAJI`, `EVENT_ALPHA`, `REJECT`).

Hasilkan seluruh struktur kode Laravel 12 (`config/database.php`, Models, Controllers, Middleware, Policies, Routes, dan Blade Views) secara lengkap dan siap dijalankan.
```