# Product Requirements Document (PRD) — Versi Hybrid Enterprise
## Sistem Informasi HRIS: Absensi Shift, Cuti & Penggajian (Manufaktur)

**Versi Dokumen:** 2.0 (Hybrid Architecture: 15 Tabel 3NF + Data-Driven Tax + 7 Triggers + Concurrency Demo)  
**Target Stack:** MariaDB 10.6+/11.x (Database-First Logic) + Laravel 12 (Blade + Tailwind CSS + Alpine.js)  
**Lingkup:** Tahap 1 (RDBMS & Sidang Desain 15 Menit) & Tahap 2 (Aplikasi Web Laravel 12)

---

### 1. Ringkasan Arsitektur Hybrid
Arsitektur ini menggabungkan kekuatan skema **15 tabel 3NF murni** dengan tabel referensi pajak **data-driven** (`master_ptkp` & `tarif_pph21`), **7 Database Trigger** untuk penguncian aturan bisnis di level tabel, serta prosedur simulasi jeda transaksi (`sp_proses_penggajian_core` dengan parameter `p_jeda_detik`) untuk membuktikan mekanisme *row-level locking* (`FOR UPDATE`) secara visual saat sidang desain maupun demonstrasi aplikasi.

### 2. Peran Pengguna & Pemisahan Hak Akses Database (AB-8)

| Peran Aplikasi | Koneksi DB Laravel | Hak Akses & Batasan Keamanan |
| :--- | :--- | :--- |
| **HR Admin (`HR_ADMIN`)** | `mysql` (`hris_aplikasi`) | Akses penuh CRUD master data, persetujuan cuti (`sp_persetujuan_cuti`), eksekusi penggajian (`sp_proses_penggajian_periode`), dan akses penuh rincian slip gaji & audit log. |
| **Karyawan (`KARYAWAN`)** | `mysql` (`hris_aplikasi`) | Melakukan scan absensi masuk/pulang (`sp_catat_absensi_masuk`, `sp_catat_absensi_pulang`), mengajukan cuti (`pengajuan_cuti`), serta melihat jadwal, sisa saldo cuti, dan slip gaji miliknya sendiri. |
| **Manajer Unit / Auditor (`MANAJER_UNIT`)** | `mysql_laporan` (`hris_laporan`) | Hanya memiliki hak `SELECT` ke 4 `VIEW` laporan. Data KTP, rekening, dan nomor HP disamarkan (*masked*), serta data gaji hanya terlihat dalam bentuk agregasi unit (`vw_rekap_gaji_unit`). |
| **DBA (`DBA`)** | `hris_admin` | Pengelolaan skema, partisi `log_aktivitas_hris`, indeks, replikasi master-replica, dan backup/restore. |

### 3. Spesifikasi Aturan Bisnis & Penegakan di RDBMS

1. **Hierarki Struktur Organisasi 4 Tingkat (AB-1):**
   - `DIREKTORAT` $\rightarrow$ `DIVISI` $\rightarrow$ `DEPARTEMEN` $\rightarrow$ `SEKSI` pada tabel `unit_organisasi`.
   - Dijaga oleh trigger `trg_unit_organisasi_hierarki` (`BEFORE INSERT`).
2. **Jadwal Tunggal & Shift Lintas Hari (AB-2):**
   - Constraint `UNIQUE(karyawan_id, tanggal_kerja)` pada `jadwal_shift` mencegah jadwal ganda.
   - Shift Malam (`22:00`–`06:00`, `lintas_hari = 1`) mencatat `waktu_selesai_rencana` pada `H+1`.
3. **Kalkulasi Keterlambatan & Jendela Toleransi Scan (AB-3):**
   - Stored Procedure `sp_catat_absensi_masuk` menghitung `fn_hitung_menit_terlambat(waktu_mulai_rencana, waktu_scan_masuk)` dan menolak scan di luar jendela toleransi sebelum/sesudah shift dengan `SIGNAL SQLSTATE '45000'`.
4. **Kontrol Saldo & Anti-Bentrok Cuti (AB-4):**
   - Trigger `trg_pengajuan_cuti_validasi` menolak pengajuan jika `jumlah_hari > sisa_kuota` atau terdapat irisan tanggal dengan cuti lain yang berstatus `MENUNGGU`/`DISETUJUI`.
   - Stored Procedure `sp_persetujuan_cuti` memotong `sisa_kuota` dan mengubah status `jadwal_shift` menjadi `'CUTI'` secara atomik.
5. **Validasi Rentang Gaji Jabatan (AB-5):**
   - Trigger `trg_karyawan_validasi_gaji_ins` dan `trg_karyawan_validasi_gaji_upd` menolak gaji pokok di luar `[gaji_min, gaji_max]` milik `jabatan_id`.
6. **Penggajian All-or-Nothing, Anti-Race Condition & Immutability (AB-6):**
   - `sp_proses_penggajian_periode` (dan `sp_proses_penggajian_core`) mengunci baris `periode_gaji` dengan `SELECT ... FOR UPDATE`, menghitung gaji pokok, tunjangan jabatan & shift, lembur, potongan alpha/keterlambatan, BPJS 2%, dan **PPh 21 progresif data-driven** (`fn_hitung_pph21_bulanan` membaca `master_ptkp` dan `tarif_pph21`), lalu mengisi `slip_gaji` dan `slip_gaji_detail` dalam satu transaksi atomik.
   - Trigger `trg_slip_gaji_proteksi_final_upd` & `trg_slip_gaji_proteksi_final_del` mengunci permanen slip gaji yang periodenya sudah `FINAL`.
7. **Otomatisasi Alpha (AB-7):**
   - Event `evt_tandai_alpha_harian` berjalan setiap 1 jam untuk mengubah `jadwal_shift` yang telah melewati `waktu_selesai_rencana` tanpa absensi menjadi `'ALPHA'` dan mencatat log ke `log_aktivitas_hris`.
8. **Keamanan & Masking Data Sensitif (AB-8):**
   - User `hris_laporan` hanya diberi hak `SELECT` pada 4 `VIEW` laporan yang menyamarkan identitas sensitif dan membatasi eksposur gaji individu.

### 4. Daftar Laporan Wajib & Query Analitik
1. **Jumlah Karyawan & Total Gaji per Unit Beserta Sub-Unitnya:** Menggunakan `WITH RECURSIVE` menelusuri `unit_organisasi` dari induk hingga seksi.
2. **Rekap Keterlambatan & Peringkat Departemen:** Menggunakan `RANK() OVER (ORDER BY SUM(menit_terlambat) ASC)`.
3. **Persentase Kehadiran Bulanan per Karyawan:** Menggunakan CTE agregasi jadwal hadir/terlambat terhadap total jadwal kerja.
4. **Tren Gaji Bersih per Karyawan:** Menggunakan `LAG(gaji_bersih) OVER (PARTITION BY karyawan_id ORDER BY kode_periode)` untuk menghitung selisih kenaikan/penurunan gaji bersih antar bulan.

### 5. Skenario Uji Wajib Sidang (2 Terminal)
1. **Demo Konkurensi 2 Sesi Penggajian:**
   - Terminal 1 menjalankan `CALL sp_proses_penggajian_core('2026-11', 1, 10);` (mengunci baris `2026-11` selama 10 detik).
   - Terminal 2 segera menjalankan `CALL sp_proses_penggajian_periode('2026-11', 1);`. Terminal 2 otomatis tertahan (*waiting for row lock*) hingga Terminal 1 selesai `COMMIT`, lalu Terminal 2 langsung ditolak dengan pesan `DITOLAK: Periode penggajian sudah berstatus FINAL dan tidak dapat diproses ulang atau diubah`.
2. **Demo Absensi Shift Malam Terlambat 15 Menit:**
   - Memanggil `CALL sp_catat_absensi_masuk(2, '2026-11-26 22:15:00', 'MESIN_FINGERPRINT');` pada karyawan dengan jadwal `SHIFT-MALAM` (`22:00`–`06:00` H+1) dan memverifikasi `menit_terlambat = 15` serta status `'TERLAMBAT'`.
3. **Demo Penolakan Cuti Melebihi Saldo:**
   - Melakukan `INSERT INTO pengajuan_cuti` dengan `jumlah_hari = 15` (melebihi `sisa_kuota = 12`) dan memverifikasi penolakan langsung dari trigger `trg_pengajuan_cuti_validasi`.