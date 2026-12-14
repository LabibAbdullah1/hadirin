-- ============================================================================
-- PROYEK 7 (VERSI HYBRID TERBAIK): HRIS - ABSENSI SHIFT, CUTI & PENGGAJIAN
-- File: 02_ddl.sql (ddl_hybrid.sql)
-- RDBMS: MariaDB 10.6+ / 11.x (InnoDB, utf8mb4_unicode_ci)
-- Normalisasi: 3NF Penuh (15 Tabel Inti + 1 Tabel Log Audit Berpartisi = 16 Tabel)
-- ============================================================================

-- DROP DATABASE IF EXISTS 2455201035_db_hris_manufaktur;
-- CREATE DATABASE db_hris_manufaktur
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_unicode_ci;

USE 2455201035_db_hris_manufaktur;

SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ============================================================================
-- 1. MASTER STRUKTUR ORGANISASI BERTINGKAT (ATURAN BISNIS 1)
-- Hierarki: Direktorat -> Divisi -> Departemen -> Seksi (Adjacency List)
-- ============================================================================
CREATE TABLE unit_organisasi (
    unit_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED NULL,
    kode_unit VARCHAR(20) NOT NULL,
    nama_unit VARCHAR(100) NOT NULL,
    tingkat ENUM('DIREKTORAT', 'DIVISI', 'DEPARTEMEN', 'SEKSI') NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_unit_kode UNIQUE (kode_unit),
    CONSTRAINT fk_unit_parent FOREIGN KEY (parent_id)
        REFERENCES unit_organisasi(unit_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 2. MASTER JABATAN & RENTANG GAJI (ATURAN BISNIS 5)
-- ============================================================================
CREATE TABLE jabatan (
    jabatan_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unit_id INT UNSIGNED NULL,
    kode_jabatan VARCHAR(20) NOT NULL,
    nama_jabatan VARCHAR(100) NOT NULL,
    level_jabatan TINYINT UNSIGNED NOT NULL DEFAULT 1,
    gaji_min DECIMAL(15,2) NOT NULL,
    gaji_max DECIMAL(15,2) NOT NULL,
    tunjangan_jabatan DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_jabatan_kode UNIQUE (kode_jabatan),
    CONSTRAINT uq_jabatan_nama UNIQUE (nama_jabatan),
    CONSTRAINT chk_jabatan_rentang_gaji CHECK (gaji_min > 0 AND gaji_max >= gaji_min),
    CONSTRAINT chk_jabatan_tunjangan CHECK (tunjangan_jabatan >= 0),
    CONSTRAINT fk_jabatan_unit FOREIGN KEY (unit_id)
        REFERENCES unit_organisasi(unit_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 3. MASTER REFERENSI PTKP (ADOPSI DATA-DRIVEN - 3NF)
-- ============================================================================
CREATE TABLE master_ptkp (
    kode_ptkp VARCHAR(10) NOT NULL COMMENT 'TK/0, K/0, K/1, K/2, K/3',
    deskripsi VARCHAR(100) NOT NULL,
    nilai_tahunan DECIMAL(15,2) NOT NULL,
    kategori_ter ENUM('A', 'B', 'C') NOT NULL DEFAULT 'A',
    PRIMARY KEY (kode_ptkp),
    CONSTRAINT chk_ptkp_nilai CHECK (nilai_tahunan > 0)
) ENGINE=InnoDB;

-- ============================================================================
-- 4. MASTER LAPISAN TARIF PROGRESIF PPH 21 & TER PP 58/2023
-- ============================================================================
CREATE TABLE tarif_pph21 (
    lapisan_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batas_bawah DECIMAL(15,2) NOT NULL,
    batas_atas DECIMAL(15,2) NULL COMMENT 'NULL = tanpa batas atas',
    tarif_persen DECIMAL(5,2) NOT NULL,
    CONSTRAINT uq_tarif_batas_bawah UNIQUE (batas_bawah),
    CONSTRAINT chk_tarif_persen CHECK (tarif_persen BETWEEN 0 AND 100),
    CONSTRAINT chk_tarif_batas CHECK (batas_atas IS NULL OR batas_atas > batas_bawah)
) ENGINE=InnoDB;

CREATE TABLE master_ter_pph21 (
    ter_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kategori_ter ENUM('A', 'B', 'C') NOT NULL,
    batas_bawah DECIMAL(15,2) NOT NULL,
    batas_atas DECIMAL(15,2) NULL,
    tarif_persen DECIMAL(5,2) NOT NULL,
    KEY idx_ter_kategori_batas (kategori_ter, batas_bawah)
) ENGINE=InnoDB;

-- ============================================================================
-- 5. MASTER KARYAWAN (ATURAN BISNIS 5 & 8)
-- ============================================================================
CREATE TABLE karyawan (
    karyawan_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nik_karyawan VARCHAR(20) NOT NULL,
    no_ktp CHAR(16) NOT NULL,
    npwp VARCHAR(20) NULL,
    no_rekening VARCHAR(30) NOT NULL,
    nama_lengkap VARCHAR(120) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    email_kantor VARCHAR(120) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    unit_id INT UNSIGNED NOT NULL,
    jabatan_id INT UNSIGNED NOT NULL,
    kode_ptkp VARCHAR(10) NOT NULL DEFAULT 'TK/0',
    tanggal_masuk DATE NOT NULL,
    tanggal_keluar DATE NULL,
    status_karyawan ENUM('AKTIF', 'CUTI_PANJANG', 'NONAKTIF') NOT NULL DEFAULT 'AKTIF',
    gaji_pokok DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_karyawan_nik UNIQUE (nik_karyawan),
    CONSTRAINT uq_karyawan_ktp UNIQUE (no_ktp),
    CONSTRAINT uq_karyawan_email UNIQUE (email_kantor),
    CONSTRAINT chk_karyawan_gaji_positif CHECK (gaji_pokok > 0),
    CONSTRAINT chk_karyawan_tanggal CHECK (tanggal_keluar IS NULL OR tanggal_keluar >= tanggal_masuk),
    CONSTRAINT fk_karyawan_unit FOREIGN KEY (unit_id)
        REFERENCES unit_organisasi(unit_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_karyawan_jabatan FOREIGN KEY (jabatan_id)
        REFERENCES jabatan(jabatan_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_karyawan_ptkp FOREIGN KEY (kode_ptkp)
        REFERENCES master_ptkp(kode_ptkp)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 6. AKUN PENGGUNA APLIKASI (LOGIN LARAVEL: HR_ADMIN, MANAJER_UNIT, KARYAWAN)
-- ============================================================================
CREATE TABLE pengguna_sistem (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    karyawan_id INT UNSIGNED NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    peran ENUM('HR_ADMIN', 'MANAJER_UNIT', 'KARYAWAN') NOT NULL DEFAULT 'KARYAWAN',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_pengguna_username UNIQUE (username),
    CONSTRAINT uq_pengguna_karyawan UNIQUE (karyawan_id),
    CONSTRAINT fk_pengguna_karyawan FOREIGN KEY (karyawan_id)
        REFERENCES karyawan(karyawan_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 7. MASTER SHIFT KERJA (ATURAN BISNIS 2 & 3)
-- Mendukung shift malam lintas hari (22:00 - 06:00, lintas_hari = 1)
-- ============================================================================
CREATE TABLE master_shift (
    shift_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_shift VARCHAR(15) NOT NULL,
    nama_shift VARCHAR(60) NOT NULL,
    jam_masuk TIME NOT NULL,
    jam_pulang TIME NOT NULL,
    lintas_hari TINYINT(1) NOT NULL DEFAULT 0,
    toleransi_masuk_sebelum_menit SMALLINT UNSIGNED NOT NULL DEFAULT 90,
    batas_scan_masuk_sesudah_menit SMALLINT UNSIGNED NOT NULL DEFAULT 180,
    toleransi_pulang_sebelum_menit SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    batas_scan_pulang_sesudah_menit SMALLINT UNSIGNED NOT NULL DEFAULT 240,
    tunjangan_shift DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_shift_kode UNIQUE (kode_shift),
    CONSTRAINT chk_shift_lintas_hari CHECK (
        (lintas_hari = 0 AND jam_pulang > jam_masuk) OR
        (lintas_hari = 1 AND jam_pulang < jam_masuk)
    )
) ENGINE=InnoDB;

-- ============================================================================
-- 8. JADWAL SHIFT KARYAWAN (ATURAN BISNIS 2 & 7)
-- ============================================================================
CREATE TABLE jadwal_shift (
    jadwal_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    karyawan_id INT UNSIGNED NOT NULL,
    shift_id INT UNSIGNED NOT NULL,
    tanggal_kerja DATE NOT NULL,
    waktu_mulai_rencana DATETIME NOT NULL,
    waktu_selesai_rencana DATETIME NOT NULL,
    status_kehadiran ENUM('TERJADWAL', 'HADIR', 'TERLAMBAT', 'CUTI', 'ALPHA', 'LIBUR') NOT NULL DEFAULT 'TERJADWAL',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_jadwal_karyawan_tanggal UNIQUE (karyawan_id, tanggal_kerja),
    CONSTRAINT chk_jadwal_rentang_waktu CHECK (waktu_selesai_rencana > waktu_mulai_rencana),
    CONSTRAINT fk_jadwal_karyawan FOREIGN KEY (karyawan_id)
        REFERENCES karyawan(karyawan_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_jadwal_shift FOREIGN KEY (shift_id)
        REFERENCES master_shift(shift_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 9. TRANSAKSI ABSENSI SHIFT (ATURAN BISNIS 2, 3, 7)
-- ============================================================================
CREATE TABLE absensi (
    absensi_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jadwal_id BIGINT UNSIGNED NOT NULL,
    karyawan_id INT UNSIGNED NOT NULL,
    waktu_scan_masuk DATETIME NOT NULL,
    waktu_scan_pulang DATETIME NULL,
    menit_terlambat INT UNSIGNED NOT NULL DEFAULT 0,
    menit_pulang_cepat INT UNSIGNED NOT NULL DEFAULT 0,
    menit_lembur INT UNSIGNED NOT NULL DEFAULT 0,
    metode_scan ENUM('MESIN_FINGERPRINT', 'FACE_RECOGNITION', 'KOREKSI_HR', 'QR_CODE') NOT NULL DEFAULT 'MESIN_FINGERPRINT',
    catatan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_absensi_jadwal UNIQUE (jadwal_id),
    CONSTRAINT chk_absensi_scan_pulang CHECK (waktu_scan_pulang IS NULL OR waktu_scan_pulang >= waktu_scan_masuk),
    CONSTRAINT fk_absensi_jadwal FOREIGN KEY (jadwal_id)
        REFERENCES jadwal_shift(jadwal_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_absensi_karyawan FOREIGN KEY (karyawan_id)
        REFERENCES karyawan(karyawan_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 10. MASTER JENIS CUTI
-- ============================================================================
CREATE TABLE jenis_cuti (
    jenis_cuti_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_cuti VARCHAR(15) NOT NULL,
    nama_cuti VARCHAR(80) NOT NULL,
    potong_saldo_tahunan TINYINT(1) NOT NULL DEFAULT 1,
    maks_hari_per_pengajuan TINYINT UNSIGNED NOT NULL DEFAULT 12,
    dibayar_penuh TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_jenis_cuti_kode UNIQUE (kode_cuti)
) ENGINE=InnoDB;

-- ============================================================================
-- 11. SALDO CUTI TAHUNAN KARYAWAN (ATURAN BISNIS 4)
-- ============================================================================
CREATE TABLE saldo_cuti (
    saldo_cuti_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    karyawan_id INT UNSIGNED NOT NULL,
    tahun YEAR NOT NULL,
    kuota_awal TINYINT UNSIGNED NOT NULL DEFAULT 12,
    kuota_terpakai TINYINT UNSIGNED NOT NULL DEFAULT 0,
    sisa_kuota TINYINT UNSIGNED NOT NULL DEFAULT 12,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_saldo_karyawan_tahun UNIQUE (karyawan_id, tahun),
    CONSTRAINT chk_saldo_cuti_non_negatif CHECK (sisa_kuota >= 0 AND kuota_terpakai <= kuota_awal),
    CONSTRAINT fk_saldo_karyawan FOREIGN KEY (karyawan_id)
        REFERENCES karyawan(karyawan_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 12. PENGAJUAN CUTI KARYAWAN (ATURAN BISNIS 4)
-- ============================================================================
CREATE TABLE pengajuan_cuti (
    cuti_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    karyawan_id INT UNSIGNED NOT NULL,
    jenis_cuti_id INT UNSIGNED NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    jumlah_hari TINYINT UNSIGNED NOT NULL,
    alasan TEXT NOT NULL,
    lampiran_surat_sakit VARCHAR(255) NULL,
    status_pengajuan ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK', 'DIBATALKAN') NOT NULL DEFAULT 'MENUNGGU',
    disetujui_oleh INT UNSIGNED NULL,
    waktu_persetujuan DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_cuti_tanggal CHECK (tanggal_selesai >= tanggal_mulai AND jumlah_hari >= 1),
    CONSTRAINT fk_cuti_karyawan FOREIGN KEY (karyawan_id)
        REFERENCES karyawan(karyawan_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_cuti_jenis FOREIGN KEY (jenis_cuti_id)
        REFERENCES jenis_cuti(jenis_cuti_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_cuti_approver FOREIGN KEY (disetujui_oleh)
        REFERENCES karyawan(karyawan_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 13. PERIODE PENGGAJIAN BULANAN (ATURAN BISNIS 6)
-- ============================================================================
CREATE TABLE periode_gaji (
    periode_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_periode CHAR(7) NOT NULL COMMENT 'Format YYYY-MM',
    tanggal_awal DATE NOT NULL,
    tanggal_akhir DATE NOT NULL,
    status_periode ENUM('DRAFT', 'PROSES', 'FINAL') NOT NULL DEFAULT 'DRAFT',
    diproses_oleh INT UNSIGNED NULL,
    waktu_finalisasi DATETIME NULL,
    total_karyawan INT UNSIGNED NOT NULL DEFAULT 0,
    total_gaji_bersih DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_periode_kode UNIQUE (kode_periode),
    CONSTRAINT chk_periode_tanggal CHECK (tanggal_akhir >= tanggal_awal),
    CONSTRAINT fk_periode_processor FOREIGN KEY (diproses_oleh)
        REFERENCES pengguna_sistem(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 14. MASTER KOMPONEN GAJI & SLIP GAJI (3NF DINAMIS)
-- ============================================================================
CREATE TABLE komponen_gaji (
    komponen_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_komponen VARCHAR(20) NOT NULL,
    nama_komponen VARCHAR(100) NOT NULL,
    jenis ENUM('PENDAPATAN', 'POTONGAN') NOT NULL,
    sifat ENUM('TETAP', 'VARIABEL_OTOMATIS') NOT NULL DEFAULT 'TETAP',
    kena_pph21 TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_komponen_kode UNIQUE (kode_komponen)
) ENGINE=InnoDB;

CREATE TABLE slip_gaji (
    slip_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    periode_id INT UNSIGNED NOT NULL,
    karyawan_id INT UNSIGNED NOT NULL,
    gaji_pokok_snapshot DECIMAL(15,2) NOT NULL,
    total_tunjangan DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_lembur DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    penghasilan_bruto DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    potongan_absensi DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    potongan_lain DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    pph21_bulanan DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    gaji_bersih DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    hari_hadir TINYINT UNSIGNED NOT NULL DEFAULT 0,
    hari_terlambat TINYINT UNSIGNED NOT NULL DEFAULT 0,
    hari_cuti TINYINT UNSIGNED NOT NULL DEFAULT 0,
    hari_alpha TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_slip_periode_karyawan UNIQUE (periode_id, karyawan_id),
    CONSTRAINT chk_slip_nominal CHECK (gaji_pokok_snapshot >= 0 AND pph21_bulanan >= 0),
    CONSTRAINT fk_slip_periode FOREIGN KEY (periode_id)
        REFERENCES periode_gaji(periode_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_slip_karyawan FOREIGN KEY (karyawan_id)
        REFERENCES karyawan(karyawan_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE slip_gaji_detail (
    detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slip_id BIGINT UNSIGNED NOT NULL,
    komponen_id INT UNSIGNED NOT NULL,
    nominal DECIMAL(15,2) NOT NULL,
    keterangan VARCHAR(150) NULL,
    CONSTRAINT uq_slip_komponen UNIQUE (slip_id, komponen_id),
    CONSTRAINT fk_detail_slip FOREIGN KEY (slip_id)
        REFERENCES slip_gaji(slip_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detail_komponen FOREIGN KEY (komponen_id)
        REFERENCES komponen_gaji(komponen_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 15. TABEL LOG AUDIT & RIWAYAT SISTEM (DESAIN FISIK: PARTITION BY RANGE)
-- ============================================================================
CREATE TABLE log_aktivitas_hris (
    log_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tahun_log INT NOT NULL,
    waktu_log DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nama_tabel VARCHAR(60) NOT NULL,
    aksi ENUM('INSERT', 'UPDATE', 'DELETE', 'PROSES_GAJI', 'EVENT_ALPHA', 'REJECT') NOT NULL,
    record_id VARCHAR(50) NOT NULL,
    user_db VARCHAR(80) NOT NULL,
    keterangan TEXT NOT NULL,
    PRIMARY KEY (log_id, tahun_log),
    KEY idx_log_waktu (waktu_log),
    KEY idx_log_tabel_aksi (nama_tabel, aksi)
) ENGINE=InnoDB
PARTITION BY RANGE (tahun_log) (
    PARTITION p2024 VALUES LESS THAN (2025),
    PARTITION p2025 VALUES LESS THAN (2026),
    PARTITION p2026 VALUES LESS THAN (2027),
    PARTITION p2027 VALUES LESS THAN (2028),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);

-- ============================================================================
-- INDEXING PERFORMA QUERY LAPORAN & OPERASIONAL (MATERI P9 & P10)
-- ============================================================================
CREATE INDEX idx_karyawan_unit_status ON karyawan (unit_id, status_karyawan);
CREATE INDEX idx_jadwal_tanggal_status ON jadwal_shift (tanggal_kerja, status_kehadiran);
CREATE INDEX idx_absensi_karyawan_masuk ON absensi (karyawan_id, waktu_scan_masuk);
CREATE INDEX idx_cuti_karyawan_rentang ON pengajuan_cuti (karyawan_id, status_pengajuan, tanggal_mulai, tanggal_selesai);
CREATE INDEX idx_slip_karyawan_periode ON slip_gaji (karyawan_id, periode_id);

-- ============================================================================
-- 16. POLA JADWAL MINGGUAN, HARI LIBUR NASIONAL & ANTRIAN QUEUE EMAIL
-- ============================================================================
CREATE TABLE pola_jadwal_karyawan (
    pola_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    karyawan_id INT UNSIGNED NOT NULL,
    hari_iso TINYINT UNSIGNED NOT NULL COMMENT '1=Senin .. 7=Minggu',
    shift_id INT UNSIGNED NULL COMMENT 'NULL = Libur / tidak dijadwalkan',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_pola_karyawan_hari UNIQUE (karyawan_id, hari_iso),
    CONSTRAINT chk_pola_hari_iso CHECK (hari_iso BETWEEN 1 AND 7),
    CONSTRAINT fk_pola_karyawan FOREIGN KEY (karyawan_id)
        REFERENCES karyawan(karyawan_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pola_shift FOREIGN KEY (shift_id)
        REFERENCES master_shift(shift_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE master_hari_libur (
    libur_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    nama_libur VARCHAR(120) NOT NULL,
    is_cuti_bersama TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_hari_libur_tanggal UNIQUE (tanggal)
) ENGINE=InnoDB;

CREATE TABLE jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    KEY jobs_queue_index (queue)
) ENGINE=InnoDB;

CREATE TABLE failed_jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(255) NOT NULL,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_failed_jobs_uuid UNIQUE (uuid)
) ENGINE=InnoDB;