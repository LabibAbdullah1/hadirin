# Roadmap Pengembangan & Peningkatan Standar Produksi — Hadirin HRIS

Dokumen ini merupakan catatan teknis komprehensif untuk memandu pengembangan lanjutan **Hadirin HRIS** (`db_hris_manufaktur`) dari kondisi saat ini (Skor Kesiapan Produksi: **76/100**) menuju sistem terapan perusahaan yang siap rilis (*production-ready*, skor **92+/100**), serta ekspansi bertahap ke skala operasional pabrik menengah dan tata kelola persetujuan berjenjang (**Manajer Unit $\rightarrow$ HR $\rightarrow$ Keuangan $\rightarrow$ Direktur**).

---

## Ringkasan Peta Jalan (3 Fase Pengembangan)

| Fase | Fokus Utama | Target Pencapaian | Estimasi Dampak |
| :--- | :--- | :--- | :--- |
| **Fase 1: Production Hardening & UX Lapangan** | Menutup celah keamanan rilis, menstabilkan konfigurasi server, serta menyempurnakan UX Kiosk & kelengkapan operasional HR harian. | Aplikasi aman dijalankan di jaringan intranet/cloud perusahaan tanpa kebocoran akun demo atau *bug* tampilan lapangan. | Skor Produksi naik dari **76 $\rightarrow$ 90+** |
| **Fase 2: Skala Pabrik Menengah & Otonomi Unit** | Pendelegasian wewenang ke Manajer Unit, koreksi absensi/rapel gaji lintas periode, serta ketahanan transaksi untuk ratusan–ribuan karyawan. | Beban administratif HR pusat berkurang drastis; kepala departemen dapat memantau dan menyetujui cuti timnya sendiri secara aman. | Siap untuk operasional **250–1.000+ karyawan** |
| **Fase 3: Enterprise Governance (Keuangan & Direktur)** | Pemisahan wewenang (*Maker–Checker–Approver*) pada penggajian, otorisasi pencairan dana oleh Keuangan, dan persetujuan akhir oleh Direktur. | Kepatuhan audit korporasi penuh; tidak ada dana gaji yang dapat difinalisasi atau dicairkan oleh satu pihak tunggal. | Standar **Enterprise / Multi-Divisi** |

---

## FASE 1: Production Hardening & Penyempurnaan UX Lapangan (Prioritas Rilis)

Tujuan utama Fase 1 adalah menghilangkan seluruh risiko keamanan konfigurasi dan melengkapi kebutuhan operasional harian yang ditemukan pada audit menyeluruh.

### 1.1 Keamanan & Konfigurasi Produksi (`SEC`)

* **[SEC-01] Isolasi Akun Demo pada Halaman Login:**
  * **Masalah:** Tombol *autofill* akun uji (`hr_admin`, `manajer_prod`, `operator_11`) beserta informasi kata sandi tampil langsung di `resources/views/auth/login.blade.php`.
  * **Perbaikan:** Bungkus seluruh blok pengisian akun uji dengan direktif `@if (app()->environment(['local', 'testing'])) ... @endif` sehingga otomatis hilang saat `APP_ENV=production`.
* **[SEC-02] Pemindahan Konfigurasi `KIOSK_PIN` ke `config/services.php`:**
  * **Masalah:** Pemanggilan `env('KIOSK_PIN', '123456')` langsung di `AbsensiController` akan mengembalikan `null` (lalu jatuh ke default `'123456'`) ketika `php artisan config:cache` dijalankan di server produksi.
  * **Perbaikan:** Daftarkan `'kiosk' => ['pin' => env('KIOSK_PIN')]` di `config/services.php`, panggil melalui `config('services.kiosk.pin')`, dan tolak akses Kiosk jika konfigurasi PIN belum diatur di `.env` produksi.
* **[SEC-03] Penutupan *Bypass* Input NIK/ID Polos pada Kiosk:**
  * **Masalah:** `QrBadgeService::verify()` masih menerima angka `karyawan_id` atau NIK polos tanpa tanda tangan kriptografi **HMAC-SHA256**, sehingga membuka celah titip absen manual.
  * **Perbaikan:** Pada `APP_ENV=production`, wajibkan token bertanda tangan HMAC-SHA256 (`HRISQR|...`). Jika input manual darurat dibutuhkan (misalnya kamera rusak), wajibkan verifikasi 6 digit PIN pribadi karyawan.
* **[SEC-04] Perlindungan Brute-Force Login & Kebijakan Kata Sandi:**
  * **Perbaikan:** Tambahkan `RateLimiter` pada rute `POST /login` (maksimal 5 percobaan per menit per kombinasi `username + IP`) dan perketat aturan kata sandi menjadi minimal 8 karakter kombinasi huruf dan angka (`Password::min(8)->letters()->numbers()`).
* **[SEC-05] Bundling Aset Lokal (Offline / Intranet Factory Ready):**
  * **Masalah:** Alpine.js dan font masih dimuat dari CDN eksternal, sementara `public/sw.js` belum men-cache skrip lokal pemindai QR.
  * **Perbaikan:** Instal `alpinejs` dan paket font via NPM, kompilasi melalui Vite (`npm run build`), serta masukkan `/vendor/html5-qrcode/html5-qrcode.min.js` ke dalam daftar *precache* Service Worker agar aplikasi berjalan penuh di jaringan lokal pabrik tanpa internet.
* **[SEC-06] Kebersihan Repositori & Hak Akses Server:**
  * **Perbaikan:** Hapus artefak sementara (`hadirinv2.zip`, `vendor.dat`, `database/database.sqlite`), hapus baris `USE 2455201035_db_hris_manufaktur;` yang ter-*hardcode* di file SQL, dan pastikan HTTPS aktif di server produksi agar API kamera browser (`getUserMedia`) berfungsi di tablet/HP Kiosk.

### 1.2 Perbaikan Database & Kalkulasi Operasional (`DB` & `BIZ`)

* **[DB-01] Proteksi Hierarki Unit saat `UPDATE`:**
  * Tambahkan trigger `trg_unit_organisasi_hierarki_upd` (`BEFORE UPDATE ON unit_organisasi`) untuk mencegah *circular parent* (`NEW.parent_id = NEW.unit_id`) dan menjaga konsistensi 4 tingkat (`DIREKTORAT` $\rightarrow$ `DIVISI` $\rightarrow$ `DEPARTEMEN` $\rightarrow$ `SEKSI`).
* **[DB-02] Pemisahan Komponen `TUNJ_SHIFT` & Potongan Pulang Cepat pada Payroll:**
  * Tambahkan kode komponen `TUNJ_SHIFT` pada `komponen_gaji` agar `sp_proses_penggajian_core` mencatat `tunjangan_jabatan` (`TUNJ_JAB`) dan akumulasi `total_tunj_shift` (`TUNJ_SHIFT`) secara terpisah di `slip_gaji_detail`.
  * Perbarui rumus `potongan_absensi` di `sp_proses_penggajian_core` agar turut memperhitungkan akumulasi `menit_pulang_cepat`:
    $$\text{Potongan Absensi} = \left(\text{Hari Alpha} \times \frac{\text{Gaji Pokok}}{22}\right) + \left((\text{Menit Terlambat} + \text{Menit Pulang Cepat}) \times \frac{\text{Gaji Pokok}}{10.380}\right)$$
* **[DB-03] Scheduler Fallback Laravel (`routes/console.php`):**
  * Daftarkan jadwal Artisan setiap 15 menit untuk menandai jadwal terlewat tanpa scan sebagai `ALPHA` sebagai cadangan apabila `event_scheduler` MariaDB tidak aktif di server produksi.
* **[BIZ-01] Unggah Surat Keterangan Dokter untuk Cuti Sakit:**
  * Tambahkan kolom `lampiran_surat_sakit VARCHAR(255) NULL` pada tabel `pengajuan_cuti`.
  * Wajibkan unggah file (`pdf/jpg/png`, maks. 2 MB) apabila jenis cuti adalah **Sakit** dengan durasi $> 1$ hari. Simpan file di disk privat (`storage/app/private/surat-sakit`) dan sediakan endpoint unduh terotorisasi (`GET /cuti/{cuti}/lampiran`).
* **[BIZ-02] Penyempurnaan Dashboard HR Admin & Masa Kerja Karyawan:**
  * Tambahkan ringkasan status kehadiran hari ini secara lengkap (**Hadir, Terlambat, Sakit, Cuti/Izin, Alpha, Belum Scan**) beserta matriks kehadiran per **Shift (Pagi, Siang, Malam)**.
  * Tambahkan atribut kalkulasi otomatis **Masa Kerja (*Tenure*)** berdasarkan selisih `tanggal_masuk` dengan tanggal saat ini (mis. `3 thn 4 bln`) pada daftar dan profil karyawan.

### 1.3 Standarisasi UI/UX Kiosk Pemindai QR (`UX`)

* **[UX-01] Responsivitas Kontainer Kamera (PC – Tablet – HP):**
  * Kunci rasio aspek kontainer `#qr-reader` menggunakan `aspect-ratio: 4 / 3; max-height: 360px;` dengan aturan `video { width: 100% !important; height: 100% !important; object-fit: cover !important; }` dan ukuran `qrbox` proporsional ($65\%$ dari lebar viewport) agar tampilan kamera tidak meluap atau terpotong di berbagai ukuran layar.
* **[UX-02] Umpan Balik Audio ("Tiit") & Getar Instan:**
  * Implementasikan sintesis suara menggunakan *Web Audio API* (`AudioContext`) tanpa ketergantungan file MP3 eksternal: nada tinggi jernih ($1200\text{ Hz}$, $180\text{ ms}$) saat scan berhasil dan nada ganda rendah ($260\text{ Hz} \rightarrow 190\text{ Hz}$) saat scan ditolak, disertai `navigator.vibrate()` pada perangkat mobile/tablet.

---

## FASE 2: Pengembangan Skala Pabrik Menengah (250–1.000+ Karyawan)

Setelah aplikasi stabil di produksi, Fase 2 berfokus pada pendelegasian operasional ke pimpinan unit kerja dan fleksibilitas penanganan kasus nyata di lapangan pabrik.

### 2.1 Otonomi Manajer Unit (`MANAJER_UNIT`)

* **Isolasi Data Berbasis Hierarki Unit:**
  * Gunakan *Recursive CTE* dari `unit_id` milik `MANAJER_UNIT` untuk membatasi seluruh tampilan laporan dan daftar karyawan hanya pada unit yang dipimpin beserta sub-unit di bawahnya.
* **Delegasi Persetujuan Cuti Tingkat Pertama:**
  * Izinkan `MANAJER_UNIT` menyetujui atau menolak pengajuan cuti dari anggota unitnya sendiri, dengan validasi tegas bahwa manajer **tidak dapat menyetujui pengajuan cutinya sendiri** (cuti manajer wajib disetujui oleh `HR_ADMIN` atau atasan di atasnya).

### 2.2 Koreksi Absensi & Mekanisme Rapel / Penyesuaian Gaji (*Payroll Adjustment*)

* **Alur Koreksi / Berita Acara Absensi (`koreksi_absensi`):**
  * Sediakan fitur pengajuan koreksi absensi (misalnya kartu QR tertinggal, listrik padam, atau lupa scan pulang) yang melampirkan alasan dan bukti, lalu disetujui oleh Manajer Unit/HR sebelum memperbarui status `jadwal_shift` dan `absensi`.
* **Pembatalan Cuti Disetujui (*Cancel Approved Leave*):**
  * Buat prosedur `sp_pembatalan_cuti` untuk mengubah status pengajuan dari `DISETUJUI` menjadi `DIBATALKAN`, mengembalikan `sisa_kuota` pada `saldo_cuti`, dan memulihkan status `jadwal_shift` yang belum terlewati kembali menjadi `TERJADWAL`.
* **Tabel Penyesuaian & Rapel Gaji (`penyesuaian_gaji`):**
  * Pertahankan aturan bahwa slip gaji berstatus `FINAL` bersifat *immutable* (tidak boleh diubah demi integritas audit).
  * Tambahkan tabel `penyesuaian_gaji` untuk menampung koreksi bulan sebelumnya (misalnya surat sakit susulan atau lembur tertunda) dan bonus insidental (insentif target produksi, kasbon) yang otomatis ditarik masuk sebagai baris komponen pada `periode_gaji` bulan berikutnya.

### 2.3 Optimasi Performa & Skalabilitas Database

* **Pemrosesan Penggajian Bertahap (*Chunked / Batch Payroll Processing*):**
  * Untuk mencegah *lock wait timeout* saat jumlah karyawan mencapai ribuan orang, ubah eksekusi kalkulasi gaji agar diproses per **Unit Organisasi** atau per *batch* 100 karyawan menggunakan Laravel Queue Job dengan indikator *progress bar* pada UI HR.
* **Integrasi Mesin Fingerprint / Face Recognition Eksternal:**
  * Sediakan endpoint REST API terautentikasi (`POST /api/v1/attendance/webhook`) dengan skema payload yang sama dengan `sp_catat_absensi_masuk/pulang` sehingga gerbang pabrik dapat menggunakan perangkat biometrik terpasang selain tablet Kiosk QR.

---

## FASE 3: Tata Kelola Enterprise — Persetujuan Berjenjang Direktur & Keuangan

Pada tahap kematangan tertinggi, sistem menerapkan prinsip **Maker – Checker – Approver** (*Separation of Duties*) agar proses pengelolaan SDM dan pencairan dana penggajian memenuhi standar tata kelola perusahaan (*Corporate Governance*).

### 3.1 Penambahan Peran (*Role*) Baru pada `pengguna_sistem`

Perluas kolom `role` pada tabel `pengguna_sistem` dari 3 peran menjadi **5 peran terstruktur**:

| Role | Wewenang Utama | Batasan Akses (*Separation of Duties*) |
| :--- | :--- | :--- |
| `KARYAWAN` | Melihat jadwal, saldo cuti, mengajukan cuti/koreksi absensi, dan mengunduh slip gaji pribadi. | Hanya dapat mengakses data milik `karyawan_id` sendiri. |
| `MANAJER_UNIT` | Memantau kehadiran unitnya, menyetujui/menolak cuti & koreksi absensi anggota unit, serta melihat laporan unit. | Tidak dapat melihat data unit lain, tidak dapat menyetujui cuti sendiri, dan tidak mengakses nominal gaji detail. |
| `HR_ADMIN` *(Maker)* | Mengelola data master, jadwal shift, verifikasi akhir dokumen cuti, menyusun komponen gaji, dan menjalankan perhitungan draft payroll. | **Tidak dapat memfinalisasi pembayaran (`FINAL`)** dan tidak dapat mengunduh file transfer bank sebelum disetujui Keuangan & Direktur. |
| `FINANCE_MANAGER` *(Checker)* | Memeriksa kewajaran total biaya gaji, lembur, potongan BPJS, dan PPh 21; menyetujui anggaran payroll; serta mengunduh berkas transfer bank & jurnal akuntansi. | Tidak dapat mengubah data master karyawan, jam absensi, maupun mengedit angka slip secara manual. |
| `DIREKTUR` *(Approver)* | Melihat *Executive Dashboard* lintas seluruh direktorat/divisi, menyetujui cuti level Manajer/Kepala Divisi, dan memberikan **otorisasi akhir (`APPROVED / FINAL`)** periode penggajian. | Bersifat *read-only* terhadap data operasional harian; hanya melakukan tindakan persetujuan strategis (*sign-off*). |

### 3.2 Alur Status Baru Siklus Penggajian (*Multi-Stage Payroll Workflow*)

Ubah siklus status pada tabel `periode_gaji` dari 3 tahap (`DRAFT` $\rightarrow$ `PROSES` $\rightarrow$ `FINAL`) menjadi **6 tahap terkendali**:

```text
[1. DRAFT] 
   │  HR_ADMIN membuat periode & menginput penyesuaian/bonus insidental
   ▼
[2. TERHITUNG] 
   │  Sistem menghitung gaji, lembur, BPJS, & PPh 21; HR memeriksa rekap
   ▼
[3. MENUNGGU_KEUANGAN] ──(Ditolak Finance + Catatan)──► Kembali ke [2. TERHITUNG]
   │  FINANCE_MANAGER memverifikasi total beban gaji, pajak, & kas perusahaan
   ▼
[4. MENUNGGU_DIREKTUR] ──(Ditolak Direktur + Catatan)─► Kembali ke [2. TERHITUNG]
   │  DIREKTUR memberikan otorisasi akhir pencairan gaji bulanan
   ▼
[5. FINAL_DISETUJUI] 
   │  Trigger mengunci seluruh slip_gaji (Immutable); Finance mengunduh CSV Bank
   ▼
[6. DIBAYARKAN] 
      Finance mencatat bukti transfer massal; sistem mengirim slip PDF ke email karyawan
```

### 3.3 Perubahan Skema Database untuk Audit Persetujuan

Tambahkan tabel jejak persetujuan universal (`riwayat_persetujuan`) serta kolom pelacakan pada `periode_gaji` dan `pengajuan_cuti`:

```sql
-- 1. Penambahan kolom status & jejak otorisasi pada periode_gaji
ALTER TABLE periode_gaji
    MODIFY COLUMN status_periode ENUM(
        'DRAFT',
        'TERHITUNG',
        'MENUNGGU_KEUANGAN',
        'MENUNGGU_DIREKTUR',
        'FINAL_DISETUJUI',
        'DIBAYARKAN'
    ) NOT NULL DEFAULT 'DRAFT',
    ADD COLUMN diajukan_oleh BIGINT UNSIGNED NULL AFTER diproses_oleh,
    ADD COLUMN diajukan_pada DATETIME NULL AFTER diajukan_oleh,
    ADD COLUMN disetujui_finance_oleh BIGINT UNSIGNED NULL AFTER diajukan_pada,
    ADD COLUMN disetujui_finance_pada DATETIME NULL AFTER disetujui_finance_oleh,
    ADD COLUMN disetujui_direktur_oleh BIGINT UNSIGNED NULL AFTER disetujui_finance_pada,
    ADD COLUMN disetujui_direktur_pada DATETIME NULL AFTER disetujui_direktur_oleh,
    ADD COLUMN catatan_penolakan TEXT NULL AFTER disetujui_direktur_pada;

-- 2. Tabel audit persetujuan berjenjang untuk Cuti, Koreksi Absensi, dan Payroll
CREATE TABLE riwayat_persetujuan (
    persetujuan_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    modul ENUM('CUTI', 'KOREKSI_ABSENSI', 'PAYROLL') NOT NULL,
    referensi_id BIGINT UNSIGNED NOT NULL,
    tahap_ke TINYINT UNSIGNED NOT NULL,
    peran_penyetuju VARCHAR(30) NOT NULL,
    pengguna_id BIGINT UNSIGNED NOT NULL,
    keputusan ENUM('DIAJUKAN', 'DISETUJUI', 'DITOLAK', 'REVISI') NOT NULL,
    catatan TEXT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_persetujuan_ref (modul, referensi_id, tahap_ke),
    CONSTRAINT fk_persetujuan_pengguna FOREIGN KEY (pengguna_id)
        REFERENCES pengguna_sistem (pengguna_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
```

### 3.4 Fitur Khusus Modul Keuangan & Executive Dashboard Direktur

* **Modul Keuangan (`FINANCE_MANAGER`):**
  * **Rekonsiliasi Pajak & BPJS:** Rekapitulasi otomatis total setoran PPh 21 masa berjalan (format siap impor e-Bupot/Coretax) serta rincian iuran BPJS Kesehatan dan BPJS Ketenagakerjaan (porsi perusahaan vs potongan karyawan).
  * **Ekspor Berkas Payroll Bank (*Direct Debit / Mass Transfer*):** Generator format CSV/XLSX standar perbankan nasional (BCA KlikBISNIS, Mandiri MCM, BNI Direct) yang hanya aktif ketika `status_periode = 'FINAL_DISETUJUI'`.
  * **Ringkasan Jurnal Akuntansi (*GL Mapping*):** Pemetaan otomatis total beban gaji pokok, tunjangan, lembur, dan kewajiban pajak per `unit_organisasi` (Cost Center) untuk diimpor ke sistem akuntansi perusahaan.
* **Executive Dashboard (`DIREKTUR`):**
  * **KPI Eksekutif Lintas Divisi:** Grafik tren biaya SDM bulanan (*Total Payroll Cost*), rasio biaya lembur terhadap gaji pokok per divisi, tingkat *turnover* (karyawan masuk vs keluar), serta indeks kedisiplinan antar direktorat/divisi.
  * **One-Click Executive Approval:** Kotak masuk khusus (*Action Center*) berisi daftar persetujuan strategis yang menunggu tanda tangan Direktur (finalisasi penggajian bulanan dan permohonan cuti jajaran Manajer/Kepala Divisi).

---

## Checklist Urutan Eksekusi Implementasi

1. **Minggu 1 (Rilis Produksi Aman):** Selesaikan seluruh item `SEC-01` s.d. `SEC-06` dan `UX-01` s.d. `UX-02` (isolasi akun demo, `config('services.kiosk.pin')`, kamera Kiosk responsif + suara *"tiit"*, serta bundling aset lokal).
2. **Minggu 2 (Kelengkapan Operasional HR):** Implementasikan `DB-01` s.d. `DB-03` dan `BIZ-01` s.d. `BIZ-02` (unggah surat sakit $>1$ hari, pemisahan komponen `TUNJ_SHIFT`, potongan pulang cepat, dan rincian status/shift di Dashboard HR).
3. **Minggu 3–4 (Skala Menengah):** Terapkan filter hierarki `MANAJER_UNIT`, persetujuan cuti tingkat unit, koreksi absensi, dan tabel `penyesuaian_gaji` untuk rapel lintas periode.
4. **Minggu 5–6 (Enterprise Governance):** Tambahkan peran `FINANCE_MANAGER` dan `DIREKTUR`, aktifkan alur persetujuan 6 tahap pada `periode_gaji`, tabel `riwayat_persetujuan`, ekspor berkas transfer bank, dan *Executive Dashboard*.