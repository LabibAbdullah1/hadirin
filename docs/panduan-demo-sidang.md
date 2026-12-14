# Panduan Alur Demo & Presentasi Sidang — Hadirin HRIS

Dokumen ini disusun sebagai **naskah pemandu langkah demi langkah** untuk presenter agar seluruh fitur Hadirin HRIS dapat didemokan secara runtut, jelas, dan mudah dipahami oleh dosen penguji dalam waktu **10–15 menit** tanpa bingung harus mulai dari mana.

---

## 0. Persiapan 2 Menit Sebelum Presentasi

1. **Pastikan layanan aktif:**
   - MySQL/MariaDB (Laragon/XAMPP) menyala dengan database `db_hris_manufaktur`.
   - Aplikasi berjalan (`php artisan serve`) dan dapat dibuka di `http://127.0.0.1:8000`.
   - Di `.env`, pastikan `APP_ENV=local` agar tombol isi otomatis akun uji dan **Mode Uji QR Lokal** di Kiosk tersedia.
2. **Siapkan 2 tab/jendela browser (disarankan):**
   - **Tab 1 (Browser Normal):** untuk login `hr_admin` (HR Admin).
   - **Tab 2 (Incognito / Private Window):** untuk login `operator_11` (Karyawan), `manajer_prod` (Manajer Unit), dan membuka `/kiosk`.
3. **Daftar Akun Uji (kata sandi semua akun: `password`) & PIN Kiosk:**
   - **HR Admin:** `hr_admin`
   - **Manajer Unit / Direktur Operasional:** `manajer_prod`
   - **Karyawan:** `operator_11`
   - **PIN Kiosk Pos Pabrik:** `123456`

---

## Alur Demo Utama (7 Babak Berurutan)

### Babak 1 — Pengenalan & Dashboard HR (`hr_admin`) — *± 1,5 menit*
> **Poin penjelasan ke dosen:** *"Sistem ini menggunakan arsitektur Database-First, di mana aturan bisnis inti seperti validasi gaji, pemotongan cuti, lembur, dan penguncian payroll dijaga langsung oleh database."*

1. Buka halaman `/login`, tunjukkan adanya proteksi percobaan login, lalu klik akun uji **`hr_admin`** dan masuk.
2. Pada **Dashboard HR**, tunjukkan secara singkat:
   - **4 Kartu KPI utama** (karyawan aktif, jadwal hari ini, cuti menunggu, periode gaji terbaru).
   - **Ringkasan 6 Status Kehadiran & Matriks per Shift** (Hadir, Telat, Sakit, Cuti, Alpha, Belum Scan).
   - **Kartu Akumulasi Gaji Realtime** (estimasi total beban gaji berjalan sebulan sebelum finalisasi).
   - **Lonceng Notifikasi** di kanan atas (klik untuk menunjukkan daftar info aktif + badge merah otomatis hilang setelah dibaca).
   - *(Opsional)* Klik **Panduan Sistem HR** di sidebar untuk menunjukkan bahwa tim HR non-teknis punya panduan lengkap alur sistem.

---

### Babak 2 — Fondasi Perusahaan: Master Data (`hr_admin`) — *± 2,5 menit*
> **Poin penjelasan ke dosen:** *"Sebelum absensi dan gaji berjalan, HR menyiapkan struktur organisasi, jabatan, data karyawan, serta shift dan hari libur."*

1. **Unit Organisasi (`/master/unit`):**
   - Tunjukkan struktur pohon 4 tingkat (**Direktorat → Divisi → Departemen → Seksi**, termasuk `DEP-HRD` Departemen SDM & HRD).
   - **Demo Validasi Database:** Coba tambahkan unit tingkat `SEKSI` yang induknya langsung `DIREKTORAT` → sistem otomatis **menolak** dengan pesan error asli dari trigger database.
2. **Jabatan & Pajak (`/master/jabatan`):**
   - Tunjukkan daftar jabatan yang sudah tertaut ke unit (`JAB-HRS`, `JAB-HRM`, `JAB-DIR`, dll.), rentang gaji min–maks, serta tabel referensi PTKP & lapisan tarif PPh 21.
3. **Data Karyawan, NIK Dinamis & Kartu ID QR (`/master/karyawan`):**
   - Klik **Tambah karyawan** untuk menunjukkan **NIK otomatis dinamis** dan **sinkronisasi Unit → Jabatan → Rentang Gaji Pokok**. (Tutup kembali form tanpa perlu menyimpan jika hanya demo).
   - Klik nama salah satu karyawan (atau tombol **Profil**) untuk membuka **Halaman Profil Karyawan** (menampilkan biodata, **Masa Kerja**, sisa kuota cuti, pola shift, dan riwayat slip gaji).
   - Klik **Cetak Kartu QR** → tunjukkan tampilan kartu portrait standar **CR80 (`54mm × 85.6mm`)** dan tombol **Unduh Kartu ID (.png)** resolusi tinggi.
4. **Hari Libur & Shift / Jadwal (`/master/hari-libur` & `/master/shift`):**
   - Tunjukkan **Master Shift** (termasuk `SHIFT-MALAM` lintas hari `22:00–06:00` dan `SHIFT-EKSEKUTIF` `08:00–17:00` untuk HR/Manajemen) serta generator pola jadwal mingguan otomatis yang melewati hari libur nasional.

---

### Babak 3 — Operasional Lapangan: Kiosk QR Pos Pabrik (`/kiosk`) — *± 2 menit*
> **Poin penjelasan ke dosen:** *"Untuk operator pabrik yang tidak memakai HP/akun login, absensi dilakukan di terminal Kiosk terisolasi yang hanya bisa dibuka dengan PIN Pos."*

1. Di Tab 2, buka `/kiosk` dan masukkan PIN **`123456`**. Tekankan bahwa layar Kiosk tidak punya akses ke menu HR atau gaji, dan jam absen mengikuti **jam server** agar tidak bisa dimanipulasi.
2. **Demo Scan Berhasil (Suara Chime):**
   - Centang **Mode Uji QR Lokal (tanpa wajib jadwal shift)**.
   - Arahkan Kartu ID QR ke kamera (atau ketik NIK seperti `EMP20260011` di kolom input) → **suara chime berhasil berbunyi**, kartu status hijau muncul, dan masuk ke *Log scan sesi ini*.
3. **Demo Scan Gagal (Suara Error):**
   - Lepas centang **Mode Uji QR Lokal**, lalu scan kartu yang tidak punya jadwal saat ini (atau masukkan kode acak) → **suara error berbunyi** dan sistem menampilkan alasan penolakan dari database.

---

### Babak 4 — Pengalaman Karyawan (`operator_11`) — *± 2 menit*
> **Poin penjelasan ke dosen:** *"Karyawan yang memiliki akun dapat memantau jadwal, progres gaji berjalan, dan mengajukan cuti secara mandiri."*

1. Di Tab 2, buka `/login` dan masuk sebagai **`operator_11`**.
2. Pada **Dashboard Karyawan**, tunjukkan:
   - **Tabung Loading Progres Gaji Bulan Ini:** jelaskan konsep target gaji penuh 100% dibanding potongan absensi (alpha/telat/pulang cepat), BPJS, PPh 21, serta tambahan lembur & tunjangan shift.
   - **Jadwal Shift Pekan Ini** (Senin–Minggu) dan tautan **Profil Saya** / **Kartu ID QR**.
3. **Demo Pengajuan Cuti (`/cuti`):**
   - **Uji Penolakan Saldo:** Coba ajukan Cuti Tahunan selama 15 hari (melebihi sisa kuota 12 hari) → trigger database otomatis menolak.
   - **Uji Wajib Surat Dokter:** Pilih **Cuti Sakit** dengan rentang $> 1$ hari → tampil indikator wajib unggah **Surat Keterangan Dokter** (PDF/JPG/PNG).
   - Ajukan cuti yang valid (mis. 1–2 hari Cuti Tahunan di tanggal mendatang) agar muncul status `MENUNGGU`.

---

### Babak 5 — Persetujuan Cuti & Payroll Bulanan (`hr_admin`) — *± 2,5 menit*
> **Poin penjelasan ke dosen:** *"Saat HR menyetujui cuti, kuota dan jadwal kerja karyawan otomatis terupdate dalam satu transaksi atomik. Di akhir bulan, seluruh gaji dihitung dan dikunci oleh database."*

1. Kembali ke Tab 1 (**`hr_admin`**):
   - Di **Dashboard** (atau menu **Pengajuan Cuti**), klik **Setujui** pada pengajuan cuti `operator_11` → jelaskan bahwa sisa kuota cuti berkurang otomatis dan jadwal pada tanggal tersebut berubah menjadi status `CUTI`.
2. Buka menu **Payroll & Slip Gaji (`/payroll`):**
   - Tunjukkan **Akumulasi Gaji Realtime** di bagian atas.
   - Tunjukkan pengelolaan **Periode Gaji** (membuat/mengedit/menghapus periode yang masih `DRAFT`, sedangkan periode `FINAL` terkunci permanen).
   - Pilih periode `2026-10` (**`FINAL`**):
     - Tunjukkan tombol finalisasi terkunci (`Periode sudah FINAL`).
     - Klik **Lihat slip** pada salah satu karyawan → tunjukkan rincian pendapatan (gaji pokok, tunjangan jabatan, tunjangan shift, **upah lembur otomatis 1,5× / 2×**), potongan absensi, BPJS terpisah (JHT, JP, Kes), dan **PPh 21 TER**.
     - Tunjukkan tombol **PDF**, **CSV Transfer Bank**, dan **Kirim semua slip (Queue)** (jelaskan singkat bahwa tombol kirim email sudah dilengkapi anti-duplikat & cooldown 5 menit).
   - *(Opsional jika ditanya dosen soal konkurensi)*: Jelaskan kolom **Jeda simulasi lock (detik)** yang memakai `FOR UPDATE` + `DO SLEEP` untuk menguji dua sesi HR yang memproses periode sama secara bersamaan.

---

### Babak 6 — Pemantauan Pimpinan (`manajer_prod`) — *± 1,5 menit*
> **Poin penjelasan ke dosen:** *"Pimpinan unit atau direktur operasional dapat memantau rekap biaya dan kedisiplinan tanpa mengekspos data pribadi sensitif atau slip gaji individu karyawan lain."*

1. Di Tab 2, logout dari `operator_11` lalu login sebagai **`manajer_prod`**.
2. Tunjukkan bahwa menu Manajer fokus pada:
   - **Dashboard Ringkasan Unit**
   - **4 Halaman Laporan + Ekspor Excel (`.xlsx`):**
     1. Rekap Gaji Unit
     2. Peringkat Disiplin
     3. Persentase Kehadiran
     4. Tren Gaji Bersih
   - **Hak Pribadi Manajer:** tetap bisa melihat **Terminal Absensi**, **Pengajuan Cuti**, dan **Slip Gaji pribadinya sendiri**, namun tetap tidak bisa melihat slip gaji karyawan lain maupun membuka menu Master Data / Payroll.

---

### Babak 7 — Audit Log & Penutup (`hr_admin`) — *± 1 menit*
1. Kembali ke Tab 1 (**`hr_admin`**) → buka **Audit Log (`/audit-log`)**.
2. Tunjukkan catatan aktivitas otomatis: perubahan gaji karyawan, penolakan PIN Kiosk, dan penandaan **`ALPHA` otomatis** setiap jam oleh Event Scheduler database (beserta cadangan scheduler Laravel tiap 15 menit).
3. **Kalimat Penutup Presentasi:**
   - Sampaikan bahwa seluruh aturan bisnis telah terverifikasi dengan **32 automated feature tests** yang lulus seluruhnya.
   - Jika dosen menanyakan pengembangan skala perusahaan lebih besar (seperti pemisahan wewenang *Maker–Checker–Approver* dengan peran Keuangan & Direktur agar HR tidak mengesahkan gajinya sendiri), tunjukkan bahwa rancangannya sudah disiapkan pada **Fase 2 & Fase 3** di dokumen `koreksi/roadmap_pengembangan_lanjutan_hadirin_hris.md`.

---

## Ringkasan Cepat Jawaban Jika Ditanya Dosen

| Pertanyaan Umum Dosen | Jawaban Singkat & Tegas |
| :--- | :--- |
| **"Kenapa tidak pakai migrasi Laravel biasa?"** | Sistem ini menerapkan arsitektur *Database-First*: aturan kritis dijaga oleh Trigger, Function, Stored Procedure, dan Event langsung di MariaDB/MySQL sehingga data tetap aman meski diakses dari luar Laravel. |
| **"Bagaimana kalau 2 HR menekan proses gaji bersamaan?"** | Prosedur penggajian mengunci baris periode dengan `FOR UPDATE` (*row-level locking*); sesi kedua akan menunggu lalu otomatis ditolak karena status sudah menjadi `FINAL`. |
| **"Bagaimana perhitungan lembur dan pajak?"** | Lembur tercatat otomatis jika scan pulang $>30$ menit melewati jam selesai shift (dihitung `1,5×` jam pertama dan `2×` jam berikutnya dari `gaji pokok ÷ 173`). PPh 21 memakai tarif efektif TER PP 58/2023 untuk Jan–Nov dan progresif di Des. |
| **"Apakah operator pabrik harus punya akun login?"** | Tidak wajib. Operator cukup membawa Kartu ID QR (atau input di pos) untuk scan masuk/pulang di `/kiosk` yang terisolasi dengan PIN Pos. |
| **"Bagaimana menjaga kerahasiaan data gaji di laporan?"** | Halaman laporan menggunakan koneksi database terpisah (`mysql_laporan`) yang hanya diberi hak `SELECT` pada 4 `VIEW` tersamarkan (KTP, rekening, HP disamarkan; gaji individu tidak diekspos). |
