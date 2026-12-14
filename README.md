# Hadirin HRIS — Sistem Informasi Absensi Shift, Cuti & Penggajian Manufaktur

> **Pengembang:** Leni Wahyuni · NIM `2455201035` · Fakultas Ilmu Komputer (Fasilkom), Universitas Lancang Kuning (Unilak)

**Hadirin HRIS** adalah aplikasi manajemen SDM pabrik/manufaktur berbasis **Laravel 13 (Blade + Tailwind CSS v4 + Alpine.js)** dengan arsitektur **Database-First (`db_hris_manufaktur`)**. Artinya, seluruh aturan penting perusahaan—seperti validasi struktur organisasi, perhitungan keterlambatan & lembur, pemotongan kuota cuti, pajak PPh 21 (TER PP 58/2023 & progresif), penguncian slip gaji, dan penandaan alpha otomatis—dijalankan langsung dan dijaga ketat oleh **MySQL/MariaDB** melalui **Tabel, View, Function, Stored Procedure, Trigger, dan Event**.

---

## 1. Struktur File Database (`database/sql/`)

Untuk memudahkan proses deployment, seluruh database dikemas menjadi **3 file utama**:
1. **[skema_ddl_hybrid_3nf_ddl_hybrid_sql.sql](database/sql/skema_ddl_hybrid_3nf_ddl_hybrid_sql.sql)** *(DDL)* — Berisi pembuatan **22 tabel** (struktur 3NF, relasi foreign key, indeks, dan partisi log audit).
2. **[objek_database_mariadb_object_hybrid_sql.sql](database/sql/objek_database_mariadb_object_hybrid_sql.sql)** *(Object)* — Berisi **4 View, 3 Function, 5 Stored Procedure, 7 Trigger, 1 Event Scheduler**, serta pengaturan hak akses 3 user database.
3. **[seeder_1_000_data_uji_idempotent_seed_hybrid_sql.sql](database/sql/seeder_1_000_data_uji_idempotent_seed_hybrid_sql.sql)** *(Seed)* — Berisi data awal perusahaan (master unit, jabatan, PTKP, tarif PPh 21 & TER, shift, hari libur, 40 karyawan, akun uji, 1.000 data jadwal/absensi, serta periode gaji contoh).

> Laravel tidak memakai file migrasi pengubah skema database. Session dan cache aplikasi menggunakan file (`SESSION_DRIVER=file`, `CACHE_STORE=file`) agar isi database tetap bersih.

---

## 2. Penjelasan Lengkap Setiap Tabel (22 Tabel)

Agar mudah dipahami, ke-22 tabel dibagi menjadi 4 kelompok besar sesuai fungsinya di perusahaan:

### A. Kelompok Data Master Perusahaan & Pengaturan
| No | Nama Tabel | Fungsi & Penjelasan Mudah |
| :--- | :--- | :--- |
| 1 | `unit_organisasi` | Menyimpan struktur bagian perusahaan dalam 4 tingkat berurutan: **Direktorat → Divisi → Departemen → Seksi**. Setiap unit di bawah Direktorat terhubung ke induknya (`parent_id`). |
| 2 | `jabatan` | Menyimpan daftar jabatan (mis. Operator Produksi, Supervisor, Manajer), level jabatan, tunjangan jabatan tetap per bulan, serta batas gaji minimal (`gaji_min`) dan maksimal (`gaji_max`) untuk mencegah kesalahan input gaji. |
| 3 | `master_ptkp` | Menyimpan kode status pajak karyawan (seperti `TK/0`, `K/0`, `K/1`, `K/2`, `K/3`), nilai PTKP tahunan, dan **kategori TER (`A`, `B`, `C`)** sesuai aturan pajak PP 58/2023. |
| 4 | `tarif_pph21` | Menyimpan tabel lapisan tarif pajak PPh 21 progresif tahunan (5%, 15%, 25%, 30%, dan 35%) yang dipakai saat perhitungan pajak bulan Desember atau metode tahunan. |
| 5 | `master_ter_pph21` | Menyimpan tabel Tarif Efektif Rata-Rata (TER) bulanan berdasarkan kategori (`A`, `B`, `C`) dan rentang penghasilan bruto untuk menghitung potongan PPh 21 otomatis pada bulan Januari–November. |
| 6 | `karyawan` | Menyimpan profil lengkap karyawan: NIK Karyawan, Nomor KTP (`no_ktp`), nama, kontak, email, nomor rekening bank, unit kerja, jabatan, status PTKP, gaji pokok, tanggal masuk/keluar, dan status kerja (`AKTIF`, `CUTI_PANJANG`, `NONAKTIF`). |
| 7 | `pengguna_sistem` | Menyimpan akun login aplikasi (`username`, `password_hash`, `peran`: `HR_ADMIN`, `MANAJER_UNIT`, atau `KARYAWAN`, serta status aktif). Tidak semua operator wajib punya akun login karena absensi di pabrik bisa memakai Kartu ID QR di Kiosk. |
| 8 | `master_shift` | Menyimpan pola jam kerja pabrik (mis. Shift Pagi, Siang, Malam), jam masuk & pulang, penanda shift lintas hari (`lintas_hari`, mis. `22:00`–`06:00`), tunjangan shift harian, serta batas toleransi waktu scan masuk dan pulang. |
| 9 | `master_hari_libur` | Menyimpan daftar tanggal merah / hari libur nasional atau libur pabrik agar generator jadwal mingguan otomatis melewati hari libur tersebut. |
| 10 | `pola_jadwal_karyawan` | Menyimpan template pola shift mingguan per karyawan (hari kerja Senin–Minggu dan shift yang dipilih) untuk memudahkan HR membuat jadwal kerja massal secara otomatis. |

### B. Kelompok Operasional Harian (Absensi & Cuti)
| No | Nama Tabel | Fungsi & Penjelasan Mudah |
| :--- | :--- | :--- |
| 11 | `jadwal_shift` | Menyimpan jadwal kerja harian setiap karyawan (1 karyawan hanya boleh punya 1 jadwal per tanggal), waktu mulai & selesai rencana, serta status kehadirannya (`TERJADWAL`, `HADIR`, `TERLAMBAT`, `CUTI`, `LIBUR`, `ALPHA`). |
| 12 | `absensi` | Menyimpan catatan riil saat karyawan melakukan scan masuk dan scan pulang, lengkap dengan metode scan (`QR_CODE`, `MESIN_FINGERPRINT`, `FACE_RECOGNITION`, `KOREKSI_HR`), jumlah menit terlambat, menit pulang cepat, dan menit lembur. |
| 13 | `jenis_cuti` | Menyimpan jenis izin/cuti (mis. Cuti Tahunan, Cuti Sakit, Cuti Melahirkan) beserta aturan apakah jenis cuti tersebut memotong kuota cuti tahunan atau tidak. |
| 14 | `saldo_cuti` | Menyimpan jatah cuti tahunan setiap karyawan per tahun: kuota awal (mis. 12 hari), kuota yang sudah terpakai, dan sisa kuota yang masih tersedia. |
| 15 | `pengajuan_cuti` | Menyimpan formulir permohonan cuti karyawan (tanggal mulai, selesai, jumlah hari, alasan), statusnya (`MENUNGGU`, `DISETUJUI`, `DITOLAK`, `DIBATALKAN`), siapa yang menyetujui, dan waktu persetujuannya. |

### C. Kelompok Penggajian (Payroll)
| No | Nama Tabel | Fungsi & Penjelasan Mudah |
| :--- | :--- | :--- |
| 16 | `periode_gaji` | Menyimpan daftar periode penggajian bulanan (mis. `2026-10`, `2026-11`), rentang tanggal kerja yang dihitung, total karyawan digaji, total gaji bersih, dan status penguncian periode (`DRAFT` atau `FINAL`). |
| 17 | `komponen_gaji` | Menyimpan daftar nama komponen penambah/pengurang gaji (seperti `GAPOK`, `TUNJ_JAB`, `LEMBUR`, `POT_ABSEN`, `POT_JHT`, `POT_JP`, `POT_BPJS_KES`, `PPH21`). |
| 18 | `slip_gaji` | Menyimpan ringkasan gaji bulanan per karyawan dalam suatu periode: gaji pokok, total tunjangan, total upah lembur, penghasilan bruto, potongan absensi, potongan iuran BPJS/jaminan sosial, PPh 21, gaji bersih, serta rekap jumlah hari hadir/terlambat/cuti/alpha. |
| 19 | `slip_gaji_detail` | Menyimpan rincian baris demi baris komponen yang menyusun sebuah slip gaji (berpasangan dengan `komponen_gaji`) agar mudah ditampilkan pada Slip PDF dan rincian slip di aplikasi. |

### D. Kelompok Audit & Antrean Sistem
| No | Nama Tabel | Fungsi & Penjelasan Mudah |
| :--- | :--- | :--- |
| 20 | `log_aktivitas_hris` | Menyimpan catatan jejak aktivitas penting (seperti perubahan gaji karyawan, buka/kunci akses Kiosk, dan penandaan `ALPHA` otomatis). Tabel ini dipartisi per tahun (`tahun_log`) agar tetap cepat meski datanya sangat besar. |
| 21 | `jobs` | Menyimpan daftar antrean pengiriman email slip gaji secara latar belakang agar proses kirim email massal tidak membuat halaman aplikasi lambat/macet. |
| 22 | `failed_jobs` | Menyimpan catatan jika ada pengiriman email slip gaji yang gagal diproses sehingga bisa ditinjau ulang. |

---

## 3. Penjelasan Lengkap Setiap View (4 View Laporan)

**View** adalah "jendela baca" khusus laporan yang hanya menampilkan data ringkas dan menyamarkan data pribadi sensitif (digunakan oleh koneksi `mysql_laporan` / user `hris_laporan`):

| No | Nama View | Fungsi & Data yang Ditampilkan |
| :--- | :--- | :--- |
| 1 | `vw_karyawan_publik` | Menampilkan daftar karyawan beserta unit dan jabatannya dengan **menyamarkan data rahasia**: Nomor KTP (`no_ktp_masked`), Nomor Rekening (`no_rekening_masked`), dan Nomor HP (`no_hp_masked`), serta **tidak menampilkan gaji pokok**. |
| 2 | `vw_rekap_absensi_harian` | Menggabungkan data jadwal shift, karyawan, unit, dan hasil scan absensi harian (jam masuk, jam pulang, menit terlambat, menit lembur, dan status kehadiran). Dipakai untuk laporan **Peringkat Disiplin** dan **Persentase Kehadiran**. |
| 3 | `vw_status_cuti_karyawan` | Menampilkan rekap jatah cuti tahunan seluruh karyawan (kuota awal, terpakai, dan sisa kuota) lengkap dengan nama unit dan jabatannya. |
| 4 | `vw_rekap_gaji_unit` | Menampilkan **total gabungan (agregasi)** gaji bruto, PPh 21, dan gaji bersih per unit kerja per periode tanpa pernah menampilkan gaji per individu karyawan. Dipakai untuk laporan **Rekap Gaji Unit** dan **Tren Gaji**. |

---

## 4. Penjelasan Lengkap Setiap Function (3 Function)

**Function** adalah rumus siap pakai di dalam database yang menghitung angka dan langsung mengembalikan hasilnya:

| No | Nama Function | Fungsi & Cara Kerjanya |
| :--- | :--- | :--- |
| 1 | `fn_hitung_pph21_bulanan` | Menghitung pajak PPh 21 bulanan metode progresif tahunan: penghasilan bruto disetahunkan, dikurangi biaya jabatan (5%, maksimal Rp6 juta/tahun) dan nilai PTKP dari `master_ptkp`, lalu dikalikan lapisan tarif di `tarif_pph21` dan dibagi 12. |
| 2 | `fn_hitung_pph21_ter_bulanan` | Menghitung pajak PPh 21 bulanan sesuai **PP 58/2023**: untuk bulan **Januari–November** otomatis mencari kategori TER (`A`/`B`/`C`) dari `master_ptkp` dan mengalikan bruto dengan persentase di `master_ter_pph21`; khusus bulan **Desember** memanggil `fn_hitung_pph21_bulanan`. |
| 3 | `fn_hitung_menit_terlambat` | Membandingkan jam scan masuk dengan jam mulai shift rencana (termasuk shift malam lintas hari). Jika scan lebih awal atau tepat waktu, hasilnya `0`; jika lewat, mengembalikan selisih menit keterlambatan. |

---

## 5. Penjelasan Lengkap Setiap Stored Procedure (5 Stored Procedure)

**Stored Procedure** adalah rangkaian langkah proses bisnis yang dieksekusi sekaligus secara aman (atomik) oleh database:

| No | Nama Stored Procedure | Fungsi & Alur Prosesnya |
| :--- | :--- | :--- |
| 1 | `sp_catat_absensi_masuk` | Mencari jadwal shift aktif karyawan yang sesuai jendela waktu, menolak jika karyawan sedang `CUTI`/`LIBUR`, menolak jika scan terlalu awal, lewat batas maksimal terlambat, atau sudah pernah scan masuk. Jika valid, menghitung `menit_terlambat`, mencatat ke tabel `absensi`, dan mengubah status `jadwal_shift` menjadi `HADIR` atau `TERLAMBAT`. |
| 2 | `sp_catat_absensi_pulang` | Mencari data absensi karyawan yang sudah scan masuk tetapi belum scan pulang, memastikan waktu pulang valid (tidak lebih kecil dari jam masuk dan tidak melewati batas maksimal shift). Jika pulang sebelum waktunya, mencatat `menit_pulang_cepat`; jika pulang **lebih dari 30 menit** setelah jam selesai shift, selisihnya otomatis dicatat sebagai **`menit_lembur`**. |
| 3 | `sp_persetujuan_cuti` | Mengunci baris pengajuan cuti (`FOR UPDATE`) agar tidak diproses ganda. Jika `DISETUJUI` dan jenis cutinya memotong kuota, sistem memotong `sisa_kuota` di `saldo_cuti` dan otomatis mengubah `jadwal_shift` pada rentang tanggal cuti menjadi status `CUTI` agar tidak terhitung alpha. Terakhir memperbarui status pengajuan dan pencatat keputusan. |
| 4 | `sp_proses_penggajian_periode` | Pintu masuk standar untuk memproses penggajian bulanan satu periode penuh (memanggil `sp_proses_penggajian_core` tanpa jeda simulasi). |
| 5 | `sp_proses_penggajian_core` | Prosedur inti finalisasi gaji bulanan: mengunci baris `periode_gaji` (`FOR UPDATE`), menolak jika periode sudah `FINAL`, menghitung ulang seluruh slip gaji karyawan aktif (gaji pokok, tunjangan jabatan + tunjangan shift, **upah lembur `1,5×` jam pertama & `2×` jam berikutnya** dari `gaji_pokok / 173`, potongan alpha & telat, potongan JHT 2%, JP 1%, BPJS Kesehatan 1%, serta PPh 21 TER), mengisi `slip_gaji_detail`, lalu mengunci status periode menjadi **`FINAL`**. *(Mendukung parameter jeda detik untuk simulasi uji konkurensi).* |

---

## 6. Penjelasan Lengkap Setiap Trigger (7 Trigger)

**Trigger** adalah penjaga otomatis yang langsung aktif sebelum atau sesudah data ditambah/diubah/dihapus, sehingga aturan tidak bisa dilanggar dari mana pun:

| No | Nama Trigger | Waktu Jalan | Fungsi Penjagaannya |
| :--- | :--- | :--- | :--- |
| 1 | `trg_unit_organisasi_hierarki` | Sebelum `INSERT` pada `unit_organisasi` | Memastikan `DIREKTORAT` tidak punya induk, unit di bawahnya wajib punya induk, dan urutan hierarki harus persis **Direktorat → Divisi → Departemen → Seksi**. |
| 2 | `trg_karyawan_validasi_gaji_ins` | Sebelum `INSERT` pada `karyawan` | Menolak penambahan karyawan baru jika `gaji_pokok` berada di bawah `gaji_min` atau di atas `gaji_max` jabatannya. |
| 3 | `trg_karyawan_validasi_gaji_upd` | Sebelum `UPDATE` pada `karyawan` | Menolak perubahan data karyawan jika `gaji_pokok` barunya keluar dari rentang `gaji_min`–`gaji_max` jabatannya. |
| 4 | `trg_pengajuan_cuti_validasi` | Sebelum `INSERT` pada `pengajuan_cuti` | Menolak pengajuan cuti jika jumlah hari melebihi `sisa_kuota` cuti tahunan, atau jika rentang tanggalnya bentrok/tumpang tindih dengan pengajuan cuti lain yang masih `MENUNGGU` atau `DISETUJUI`. |
| 5 | `trg_slip_gaji_proteksi_final_upd` | Sebelum `UPDATE` pada `slip_gaji` | Mengunci data gaji yang sudah final: menolak perubahan isi `slip_gaji` jika periode gajinya sudah berstatus `FINAL`. |
| 6 | `trg_slip_gaji_proteksi_final_del` | Sebelum `DELETE` pada `slip_gaji` | Mengunci data gaji yang sudah final: menolak penghapusan `slip_gaji` jika periode gajinya sudah berstatus `FINAL`. |
| 7 | `trg_audit_perubahan_gaji_karyawan` | Sesudah `UPDATE` pada `karyawan` | Otomatis menulis riwayat ke `log_aktivitas_hris` setiap kali ada perubahan `gaji_pokok` atau `jabatan_id` karyawan (lengkap dengan nominal lama, nominal baru, dan pelaku). |

---

## 7. Penjelasan Event Terjadwal (1 Event)

| Nama Event | Jadwal Jalan | Fungsi Otomatisnya |
| :--- | :--- | :--- |
| `evt_tandai_alpha_harian` | Setiap **1 jam** sekali | Memeriksa seluruh `jadwal_shift` yang jam selesainya sudah lewat namun statusnya masih `TERJADWAL` dan belum memiliki catatan di `absensi`. Statusnya otomatis diubah menjadi **`ALPHA`**, lalu jumlah data yang terdampak dicatat ke `log_aktivitas_hris` (aksi `EVENT_ALPHA`). |

---

## 8. Peran Pengguna & Hak Akses

Semua akun uji bawaan pada tabel `pengguna_sistem` menggunakan kata sandi `password`:

| Username | Peran | Hak Akses di Aplikasi |
| :--- | :--- | :--- |
| `hr_admin` | `HR_ADMIN` | Akses penuh: Dashboard HR, Panduan Sistem HR, seluruh Master Data (Unit, Jabatan, Karyawan + Kartu ID QR, Shift & Jadwal Mingguan, Hari Libur), Kiosk QR Pos Pabrik, Terminal Absensi, Pengajuan & Persetujuan Cuti, Payroll (Finalisasi, Slip PDF, Kirim Email, Ekspor CSV Bank), 4 Laporan + Ekspor Excel, serta Audit Log. |
| `manajer_prod` | `MANAJER_UNIT` | Pemantauan & hak pribadi: Dashboard ringkasan unit, 4 Halaman Laporan + Ekspor Excel, Panduan Sistem HR, serta fitur pribadi karyawan (Terminal Absensi & Kartu QR pribadi, Pengajuan Cuti pribadi, dan Slip Gaji pribadi). Tetap diblokir dari slip gaji karyawan lain, proses payroll, Kiosk, dan Master Data. |
| `operator_11` | `KARYAWAN` | Self-service pribadi: Dashboard pekan pribadi, Terminal Absensi & Kartu ID QR pribadi, Pengajuan Cuti & saldo pribadi, serta melihat/mengunduh Slip Gaji pribadinya sendiri. |

*(Catatan rencana pengembangan lanjutan untuk `MANAJER_UNIT`—seperti pembatasan laporan per unit dan persetujuan cuti anggota unit—tersedia di [docs/rencana-fungsi-manajer-unit-lanjutan.txt](docs/rencana-fungsi-manajer-unit-lanjutan.txt).)*

---

## 9. Fitur Utama Aplikasi

- **Kiosk QR Pos Pabrik Terisolasi (`/kiosk`)**: Terkunci PIN (`KIOSK_PIN`), mencatat jam masuk/pulang langsung dari waktu server (WIB), mendukung pemindai kamera (`html5-qrcode` lokal tanpa ketergantungan CDN), scanner USB, dan input cepat NIK/ID karyawan.
- **Kartu ID QR Karyawan (Cetak Portrait CR80 `54mm × 85.6mm`)**: QR bertanda tangan digital (`HMAC-SHA256`) berformat PNG solid white yang siap dicetak maupun diunduh.
- **Panduan Sistem HR (`/panduan-hr`)**: Halaman penjelasan alur sistem khusus tim HR dengan bahasa non-teknis.
- **Payroll Lengkap**: Perhitungan lembur otomatis (`1,5×` / `2×`), PPh 21 TER PP 58/2023, BPJS terpisah, cetak Slip PDF, antrean kirim email slip gaji, dan ekspor CSV transfer bank.
- **4 Laporan Pimpinan + Ekspor Excel (`.xlsx`)**: Rekap Gaji Unit, Peringkat Disiplin, Persentase Kehadiran, dan Tren Gaji Bersih.

---

## 10. Cara Menjalankan & Menguji

### Prasyarat
- PHP 8.3+ (ekstensi `gd` aktif untuk generasi QR PNG)
- Composer 2.x & Node.js / npm
- MySQL 8.0+ / MariaDB 10.6+ dengan database `db_hris_manufaktur` yang sudah diimpor dari 3 file SQL di `database/sql/`

### Menjalankan Secara Lokal
```powershell
composer install
npm.cmd install
npm.cmd run build
php artisan serve
```
Buka `http://127.0.0.1:8000` di browser. *(Untuk pemakaian kamera Kiosk di production, pastikan aplikasi diakses melalui **HTTPS**).*

### Menjalankan Pengujian Otomatis
```powershell
php artisan test tests/Feature/AuthAndRoleTest.php tests/Feature/DatabaseFirstBusinessRulesTest.php tests/Feature/KoreksiTambahanTest.php tests/Feature/CommercialStageTest.php
```
